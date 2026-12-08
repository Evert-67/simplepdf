<?php
// Run through wp eval-file against a disposable WordPress site with both plugins active.
use CodePug\SimplePDF\PreviewRequest;
use CodePug\SimplePDF\ChecklistDocument;
use CodePug\SimplePDF\MpdfEngine;
function cp_assert($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}
$admin = get_user_by('login', 'testadmin');
wp_set_current_user($admin->ID);
$payload = ['_wpnonce'=>wp_create_nonce('codepug_simplepdf_preview'), 'document'=>['title'=>'WordPress integration', 'customer'=>"O'Reilly & Zoë", 'checklist'=>"First check\nLast check"]];
$document = PreviewRequest::document(wp_unslash(wp_slash($payload)));
cp_assert($document['fields']->get('customer') === "O'Reilly & Zoë", 'WordPress slash roundtrip failed');
$engine = new MpdfEngine(WP_PLUGIN_DIR . '/codepug-simplepdf-v5/mpdf/autoload.php', get_temp_dir());
cp_assert(substr($engine->render(ChecklistDocument::html($document), $document['title']),0,5) === '%PDF-', 'WordPress PDF export failed');
cp_assert(has_action('admin_post_codepug_simplepdf_preview') !== false, 'Export handler missing');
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
