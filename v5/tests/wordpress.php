<?php
// Run through wp eval-file against a disposable WordPress site with both plugins active.
use CodePug\SimplePDF\PreviewRequest;
use CodePug\SimplePDF\ChecklistDocument;
use CodePug\SimplePDF\DompdfEngine;
function cp_assert($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}
$admin = get_user_by('login', 'testadmin');
wp_set_current_user($admin->ID);
$payload = ['_wpnonce'=>wp_create_nonce('codepug_simplepdf_preview'), 'document'=>['title'=>'WordPress integration', 'customer'=>"O'Reilly & Zoë", 'checklist'=>"First check\nLast check"]];
$document = PreviewRequest::document(wp_unslash(wp_slash($payload)));
cp_assert($document['fields']->get('customer') === "O'Reilly & Zoë", 'WordPress slash roundtrip failed');
$engine = new DompdfEngine(WP_PLUGIN_DIR . '/codepug-simplepdf-v5/vendor/autoload.php', get_temp_dir());
cp_assert(substr($engine->render(ChecklistDocument::html($document), $document['title']),0,5) === '%PDF-', 'WordPress PDF export failed');
cp_assert(has_action('admin_post_codepug_simplepdf_preview') === false, 'Retired example handler must not exist');
cp_assert(has_action('admin_post_codepug_simplepdf_template') === false, 'Retired field handler must not exist');
cp_assert(has_action('admin_post_nopriv_codepug_simplepdf_preview') === false, 'Anonymous handler must not exist');
$subscriber = wp_create_user('v5subscriber', wp_generate_password(), 'subscriber@example.invalid');
wp_set_current_user($subscriber);
$payload['_wpnonce'] = wp_create_nonce('codepug_simplepdf_preview');
$denied = false;
try { PreviewRequest::document($payload); } catch (RuntimeException $e) { $denied = true; }
cp_assert($denied, 'Subscriber must not export administrator previews');
wp_set_current_user($admin->ID);
$payload['_wpnonce'] = 'invalid';
$denied = false;
try { PreviewRequest::document($payload); } catch (RuntimeException $e) { $denied = true; }
cp_assert($denied, 'Invalid nonce accepted');
echo "WordPress integration, real nonces, roles and PDF export passed\n";

// Real persistent generic template lifecycle and PDF output.
$before = get_option('smppb_pdf_output');
$template = \CodePug\SimplePDF\DocumentTemplate::parse('Generic test', 'subject | Subject | text', 'Report: {{form.subject}}');
$id = \CodePug\SimplePDF\TemplateStore::save('', $template);
$loaded = \CodePug\SimplePDF\TemplateStore::get($id);
cp_assert($loaded['title'] === 'Generic test', 'Template did not persist');
$generic = $engine->render(\CodePug\SimplePDF\DocumentTemplate::html($loaded, ['subject'=>'A freely chosen subject']), $loaded['title']);
cp_assert(substr($generic,0,5) === '%PDF-', 'Generic PDF render failed');
$template['title'] = 'Edited title';
\CodePug\SimplePDF\TemplateStore::save($id, $template);
cp_assert(\CodePug\SimplePDF\TemplateStore::get($id)['title'] === 'Edited title', 'Template edit failed');
$copy = \CodePug\SimplePDF\TemplateStore::save('', $template);
cp_assert($copy !== $id, 'Copy must have independent identity');
\CodePug\SimplePDF\TemplateStore::delete($id);
cp_assert(\CodePug\SimplePDF\TemplateStore::get($copy)['title'] === 'Edited title', 'Deleting original affected copy');
\CodePug\SimplePDF\TemplateStore::delete($copy);
cp_assert(get_option('smppb_pdf_output') === $before, 'Legacy settings changed');
echo "Generic template create, update, copy, delete and PDF lifecycle passed\n";

// v5 administration: category lifecycle, settings and editor output.
$category = \CodePug\SimplePDF\AdminConfig::saveCategory('', 'General documents');
$template['category'] = $category;
$template['description'] = 'Reusable example';
$id = \CodePug\SimplePDF\TemplateStore::save('', $template);
cp_assert(\CodePug\SimplePDF\TemplateStore::get($id)['category'] === $category, 'Template category missing');
\CodePug\SimplePDF\AdminConfig::saveCategory($category, 'Renamed category');
cp_assert(\CodePug\SimplePDF\AdminConfig::categories()[$category] === 'Renamed category', 'Category rename failed');
$_GET['template_id'] = $id;
ob_start();
\CodePug\SimplePDF\TemplateAdmin::page();
$screen = ob_get_clean();
cp_assert(strpos($screen, 'Renamed category') !== false && strpos($screen, 'Reusable example') !== false, 'Template metadata missing from screen');
cp_assert(strpos($screen, 'admin.php?page=codepug-simplepdf-v5') !== false, 'Template links must use standalone menu');
\CodePug\SimplePDF\AdminConfig::deleteCategory($category);
cp_assert(\CodePug\SimplePDF\TemplateStore::get($id)['category'] === '', 'Category delete must uncategorise, not delete template');
\CodePug\SimplePDF\TemplateStore::delete($id);
$settingsBefore = \CodePug\SimplePDF\AdminConfig::settings();
\CodePug\SimplePDF\AdminConfig::saveSettings(['format'=>'A5','orientation'=>'L','output'=>'inline']);
cp_assert(\CodePug\SimplePDF\AdminConfig::settings()['orientation'] === 'L', 'Settings not retained');
$configured = new DompdfEngine(WP_PLUGIN_DIR . '/codepug-simplepdf-v5/vendor/autoload.php', get_temp_dir(), \CodePug\SimplePDF\AdminConfig::settings());
$configuredBytes = $configured->render('<p>A5 landscape</p>', 'Configured PDF');
preg_match('/\/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([0-9.]+)\s+([0-9.]+)\s*\]/', $configuredBytes, $box);
cp_assert(isset($box[2]) && abs((float)$box[1] - 595.28) < 1 && abs((float)$box[2] - 419.53) < 1, 'PDF must use A5 landscape dimensions: ' . json_encode($box));
$rejected = false;
try { \CodePug\SimplePDF\AdminConfig::saveSettings(['format'=>'bad','orientation'=>'L','output'=>'inline']); } catch (InvalidArgumentException $e) { $rejected = true; }
cp_assert($rejected, 'Invalid page format accepted');
\CodePug\SimplePDF\AdminConfig::saveSettings($settingsBefore);
ob_start();
\CodePug\SimplePDF\AdminConfig::categoriesPage();
\CodePug\SimplePDF\AdminConfig::settingsPage();
$screen = ob_get_clean();
cp_assert(strpos($screen, 'Save settings') !== false && strpos($screen, 'Add category') !== false, 'Administration forms missing');
unset($_GET['template_id']);
echo "Categories, settings, administration views and A5 landscape PDF checks passed\n";

// Lists must never contain the editor; new/edit are independent screens.
$ids = [];
for ($i=1; $i<=25; $i++) {
    $sample = \CodePug\SimplePDF\DocumentTemplate::parse(sprintf('Navigation %02d', $i), '', 'Static document');
    $ids[] = \CodePug\SimplePDF\TemplateStore::save('', $sample);
}
$_GET = ['s'=>'Navigation'];
ob_start(); \CodePug\SimplePDF\TemplateAdmin::page(); $list = ob_get_clean();
cp_assert(strpos($list,'id="cp-body"') === false && strpos($list,'name="title"') === false, 'List must not contain editor inputs');
cp_assert(strpos($list,'Navigation 20') !== false && strpos($list,'Navigation 21') === false, 'List must paginate at 20');
$_GET = ['s'=>'Navigation','paged'=>2];
ob_start(); \CodePug\SimplePDF\TemplateAdmin::page(); $list = ob_get_clean();
cp_assert(strpos($list,'Navigation 21') !== false && strpos($list,'Navigation 01') === false, 'Second page incorrect');
$_GET = ['view'=>'edit','template_id'=>$ids[0]];
ob_start(); \CodePug\SimplePDF\TemplateAdmin::page(); $editor = ob_get_clean();
cp_assert(strpos($editor,'id="cp-body"') !== false && strpos($editor,'cp-template-list') === false, 'Editor must be separate from list');
$_GET = ['view'=>'new'];
ob_start(); \CodePug\SimplePDF\TemplateAdmin::page(); $editor = ob_get_clean();
cp_assert(strpos($editor,'id="cp-body"') !== false && strpos($editor,'Navigation 01') === false, 'New screen must be empty');
$_GET = [];
ob_start(); \CodePug\SimplePDF\AdminConfig::categoriesPage(); $list = ob_get_clean();
cp_assert(strpos($list,'name="category_name"') === false, 'Category list contains editing form');
$_GET = ['view'=>'new'];
ob_start(); \CodePug\SimplePDF\AdminConfig::categoriesPage(); $editor = ob_get_clean();
cp_assert(strpos($editor,'name="category_name"') !== false, 'Separate category form missing');
$_GET = [];
foreach ($ids as $key) { \CodePug\SimplePDF\TemplateStore::delete($key); }
echo "Separate list/new/edit pages, category screens and pagination checks passed\n";
