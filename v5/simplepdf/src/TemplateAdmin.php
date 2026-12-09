<?php
namespace CodePug\SimplePDF;
final class TemplateAdmin
{
    public static function register(): void
    {
        add_action('admin_menu', static function (): void {
            $parent = defined('SMPPB_PATH') ? 'smppb_templates' : 'codepug-simplepdf-v5';
            if (!defined('SMPPB_PATH')) {
                add_menu_page('CodePug SimplePDF', 'SimplePDF 5', 'manage_options', $parent, [self::class,'page'], 'dashicons-pdf', 80);
            }
            add_submenu_page($parent, 'Field templates', 'Field templates (5.0)', 'manage_options', 'codepug-simplepdf-v5', [self::class,'page']);
            add_submenu_page($parent, 'Field categories', 'Field categories', 'manage_options', 'codepug-simplepdf-categories', [AdminConfig::class,'categoriesPage']);
            add_submenu_page($parent, 'Field PDF settings', 'Field PDF settings', 'manage_options', 'codepug-simplepdf-settings', [AdminConfig::class,'settingsPage']);
        }, 20);
        add_action('admin_post_codepug_simplepdf_template', [self::class,'handle']);
    }
    private static function string(array $input, string $name): string
    {
        $value = $input[$name] ?? '';
        if (!is_string($value)) { throw new \InvalidArgumentException('Invalid ' . $name); }
        return $value;
    }
    public static function handle(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { wp_die('Use the form.', '', ['response'=>405]); }
        if (!current_user_can('manage_options')) { wp_die('Access denied.', '', ['response'=>403]); }
        check_admin_referer('codepug_simplepdf_template');
        $input = wp_unslash($_POST);
        try {
            $id = self::string($input, 'template_id');
            $operation = self::string($input, 'operation');
            $destination = 'codepug-simplepdf-v5';
            if ($operation === 'category_save') {
                AdminConfig::saveCategory(self::string($input,'category_id'), self::string($input,'category_name'));
                $destination = 'codepug-simplepdf-categories';
            } elseif ($operation === 'category_delete') {
                AdminConfig::deleteCategory(self::string($input,'category_id'));
                $destination = 'codepug-simplepdf-categories';
            } elseif ($operation === 'settings_save') {
                if (!isset($input['settings']) || !is_array($input['settings'])) { throw new \InvalidArgumentException('Invalid settings.'); }
                AdminConfig::saveSettings($input['settings']);
                $destination = 'codepug-simplepdf-settings';
            } elseif ($operation === 'save' || $operation === 'copy') {
                $template = DocumentTemplate::parse(self::string($input,'title'), self::string($input,'definitions'), self::string($input,'body'));
                $template['category'] = self::string($input,'category');
                $template['description'] = self::string($input,'description');
                $id = TemplateStore::save($operation === 'copy' ? '' : $id, $template);
            } elseif ($operation === 'delete') {
                TemplateStore::delete($id);
                $id = '';
            } elseif ($operation === 'export') {
                $template = TemplateStore::get($id);
                $values = $input['values'] ?? [];
                if (!is_array($values)) { throw new \InvalidArgumentException('Invalid field values.'); }
                $html = DocumentTemplate::html($template, $values);
                $settings = AdminConfig::settings();
                $engine = new MpdfEngine(dirname(__DIR__) . '/mpdf/autoload.php', get_temp_dir(), $settings);
                $pdf = $engine->render($html, $template['title']);
                if (headers_sent()) { throw new \RuntimeException('Headers already sent.'); }
                nocache_headers();
                header('Content-Type: application/pdf');
                header('X-Content-Type-Options: nosniff');
                header('Content-Disposition: ' . ($settings['output'] === 'inline' ? 'inline' : 'attachment') . '; filename="simplepdf-document.pdf"');
                echo $pdf;
                exit;
            } else { throw new \InvalidArgumentException('Unknown operation.'); }
        } catch (\InvalidArgumentException $error) {
            wp_die(esc_html($error->getMessage()) . ' Use Back to keep your input.', '', ['response'=>400, 'back_link'=>true]);
        } catch (\Throwable $error) {
            wp_die('Unable to complete the request. Check PDF dependencies and temporary storage.', '', ['response'=>500]);
        }
        wp_safe_redirect(add_query_arg(['page'=>$destination,'template_id'=>$id, 'view'=>$id !== '' ? 'edit' : 'list'], admin_url('admin.php')));
        exit;
    }
    private static function hidden(string $id): void
    {
        echo '<input type="hidden" name="action" value="codepug_simplepdf_template"><input type="hidden" name="template_id" value="' . esc_attr($id) . '">';
        wp_nonce_field('codepug_simplepdf_template');
    }
    private static function listing(): void
    {
        $search = isset($_GET['s']) && is_string($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $category = isset($_GET['category']) && is_string($_GET['category']) ? wp_unslash($_GET['category']) : '';
        $items = array_filter(TemplateStore::all(), static function ($item) use ($search, $category): bool {
            return ($search === '' || stripos($item['title'], $search) !== false) && ($category === '' || ($item['category'] ?? '') === $category);
        });
        uasort($items, static fn($a,$b)=>strnatcasecmp($a['title'],$b['title']));
        $pages = max(1, (int)ceil(count($items)/20));
        $page = min($pages, max(1, isset($_GET['paged']) && is_scalar($_GET['paged']) ? (int)$_GET['paged'] : 1));
        $categories = AdminConfig::categories();
        echo '<div class="wrap codepug-simplepdf"><h1>All templates <a class="page-title-action" href="' . esc_url(admin_url('admin.php?page=codepug-simplepdf-v5&view=new')) . '">Add new template</a></h1>';
        echo '<form method="get"><input type="hidden" name="page" value="codepug-simplepdf-v5"><p><label class="screen-reader-text" for="cp-search">Search templates</label><input id="cp-search" name="s" value="' . esc_attr($search) . '"> <select aria-label="Category filter" name="category"><option value="">All categories</option>';
        foreach ($categories as $key=>$name) { echo '<option value="' . esc_attr($key) . '" ' . selected($category,$key,false) . '>' . esc_html($name) . '</option>'; }
        echo '</select> <button class="button">Search / filter</button></p></form><table class="widefat striped cp-template-list"><thead><tr><th>Title</th><th>Category</th><th>Description</th></tr></thead><tbody>';
        foreach (array_slice($items, ($page-1)*20, 20, true) as $key=>$item) {
            echo '<tr><td><strong><a href="' . esc_url(add_query_arg(['page'=>'codepug-simplepdf-v5','view'=>'edit','template_id'=>$key], admin_url('admin.php'))) . '">' . esc_html($item['title']) . '</a></strong></td><td>' . esc_html($categories[$item['category'] ?? ''] ?? '—') . '</td><td>' . esc_html(wp_trim_words($item['description'] ?? '', 20)) . '</td></tr>';
        }
        if (!$items) { echo '<tr><td colspan="3">No templates found.</td></tr>'; }
        echo '</tbody></table><p>' . count($items) . ' templates — Page ' . $page . ' / ' . $pages . '</p>';
        for ($i=1; $i<=$pages; $i++) {
            echo '<a class="button" ' . ($i === $page ? 'aria-current="page"' : '') . ' href="' . esc_url(add_query_arg(['page'=>'codepug-simplepdf-v5','paged'=>$i,'s'=>$search,'category'=>$category], admin_url('admin.php'))) . '">' . $i . '</a> ';
        }
        echo '</div>';
    }
    public static function page(): void
    {
        if (!current_user_can('manage_options')) { return; }
        $id = isset($_GET['template_id']) && is_string($_GET['template_id']) ? wp_unslash($_GET['template_id']) : '';
        $view = isset($_GET['view']) && is_string($_GET['view']) ? $_GET['view'] : ($id !== '' ? 'edit' : 'list');
        if ($view === 'list') { self::listing(); return; }
        if (!in_array($view, ['new','edit'], true) || ($view === 'edit' && $id === '')) { wp_die('Invalid template page.', '', ['response'=>400]); }
        if ($view === 'new') { $id = ''; }
        $template = ['title'=>'', 'definitions'=>'', 'body'=>'', 'fields'=>[], 'category'=>'', 'description'=>''];
        if ($id !== '') {
            try { $template = TemplateStore::get($id); }
            catch (\InvalidArgumentException $error) { wp_die(esc_html($error->getMessage()), '', ['response'=>404]); }
        }
        echo '<div class="wrap codepug-simplepdf"><h1>' . ($id === '' ? 'Add new template' : 'Edit template') . '</h1><p><a href="' . esc_url(admin_url('admin.php?page=codepug-simplepdf-v5')) . '">← All templates</a></p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        self::hidden($id);
        echo '<p><label for="cp-title">Document title</label><br><input class="large-text" id="cp-title" name="title" maxlength="200" required value="' . esc_attr($template['title']) . '"></p>';
        echo '<div class="cp-editor-grid"><aside class="cp-editor-sidebar"><h2>Template details</h2><p><label for="cp-category">Category</label><br><select name="category" id="cp-category"><option value="">Uncategorised</option>';
        foreach (AdminConfig::categories() as $key=>$label) { echo '<option value="' . esc_attr($key) . '" ' . selected($template['category'],$key,false) . '>' . esc_html($label) . '</option>'; }
        echo '</select></p><p><label for="cp-description">Description</label><br><input class="large-text" id="cp-description" name="description" maxlength="20000" value="' . esc_attr($template['description']) . '"></p>';
        echo '<p><button class="button button-primary" name="operation" value="save">Save template</button></p><button class="button" name="operation" value="copy">Save as new template</button></aside><div class="cp-editor-main">';
        echo '<p><label for="cp-definitions">Fields: name | label | type (one per line)</label><br><textarea class="large-text code" id="cp-definitions" name="definitions" rows="6" maxlength="20000">' . esc_textarea($template['definitions']) . '</textarea><br>Types: text, textarea, date, number. Example: contact | Contact name | text. Leave empty for a document without fields.</p>';
        echo '<p><label for="cp-body">Template text</label><br><textarea class="large-text" id="cp-body" name="body" rows="12" maxlength="20000" required>' . esc_textarea($template['body']) . '</textarea><br>Insert fields using {{ form.contact }}. Plain text and line breaks are supported.</p>';
        echo '</div></div></form>';
        if ($id !== '') {
            echo '<hr><h2>Fill fields and download PDF</h2><p>Uses the saved template. Save your edits above before exporting. Entered values are not stored.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            self::hidden($id);
            foreach ($template['fields'] as $name=>$field) {
                echo '<p><label for="cp-field-' . esc_attr($name) . '">' . esc_html($field['label']) . '</label><br>';
                if ($field['type'] === 'textarea') {
                    echo '<textarea class="large-text" rows="5" maxlength="20000" id="cp-field-' . esc_attr($name) . '" name="values[' . esc_attr($name) . ']"></textarea>';
                } else {
                    echo '<input class="regular-text" maxlength="20000" step="any" type="' . esc_attr($field['type']) . '" id="cp-field-' . esc_attr($name) . '" name="values[' . esc_attr($name) . ']">';
                }
                echo '</p>';
            }
            echo '<button class="button button-primary" name="operation" value="export">Download PDF</button></form><hr><details><summary>Delete this template</summary><p>This removes the template permanently.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            self::hidden($id);
            echo '<button class="button" name="operation" value="delete">Delete template</button></form></details>';
        }
        echo '<hr><p><a href="' . esc_url(admin_url('admin.php?page=simplepdf-v5-preview')) . '">Open the separate checklist example</a></p></div>';
    }
}
