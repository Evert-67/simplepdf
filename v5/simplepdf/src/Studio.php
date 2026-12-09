<?php
namespace CodePug\SimplePDF;

final class Studio
{
    const CSS = '_simplepdf_css';
    const PROJECT = '_simplepdf_project';
    const MODE = '_simplepdf_editor_mode';
    const GLOBAL_CSS = 'simplepdf_global_css';
    const LIMIT = 2097152;

    public static function register(): void
    {
        remove_action('save_post_pdf_template', 'smppb_save_codemirror_code');
        remove_action('admin_enqueue_scripts', 'smppb_enqueue_codemirror_assets');
        add_action('save_post_pdf_template', [self::class, 'save']);
        add_action('add_meta_boxes', static function (): void {
            remove_meta_box('smppb_template_code', 'pdf_template', 'normal');
            add_meta_box('simplepdf-studio', 'Template editor', [self::class, 'editor'], 'pdf_template', 'normal', 'high');
        }, 20);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
        // A subsection of the existing settings page; no second settings menu.
        add_action('admin_menu', static function (): void {
            $hook = get_plugin_page_hookname('smppb_settings', 'smppb_templates');
            remove_action($hook, 'smppb_settings_page');
            add_action($hook, [self::class, 'settings']);
        }, 30);
        add_action('admin_post_simplepdf_save_style', [self::class, 'saveGlobalStyle']);
        add_filter('smppb_template_document', [self::class, 'compose'], 10, 2);
        add_filter('smppb_pdf_engine_available', static fn($available) => is_file(SMPPB_PATH . 'vendor/autoload.php') && extension_loaded('dom') && extension_loaded('mbstring'));
        add_filter('smppb_render_pdf_document', static function ($unused, $html, $title): string {
            $engine = new DompdfEngine(SMPPB_PATH . 'vendor/autoload.php', get_temp_dir());
            return $engine->render(Assets::embed($html), $title);
        }, 10, 3);
        add_filter('smppb_export_template', [self::class, 'export'], 10, 2);
        add_filter('smppb_validate_template_bundle', [self::class, 'validateBundle'], 10, 2);
        add_action('smppb_import_template', [self::class, 'import'], 10, 2);
        add_filter('wp_save_post_revision_post_has_changed', [self::class, 'revisionChanged'], 10, 3);
        add_action('_wp_put_post_revision', [self::class, 'revision']);
        add_action('wp_restore_post_revision', [self::class, 'restoreRevision'], 10, 2);
    }
    public static function validate(array $data): array
    {
        foreach (['html','css','project','mode'] as $key) {
            if (!isset($data[$key]) || !is_string($data[$key]) || strlen($data[$key]) > self::LIMIT) throw new \InvalidArgumentException('Invalid or oversized template ' . $key . '.');
        }
        if (!in_array($data['mode'], ['code','visual'], true)) throw new \InvalidArgumentException('Invalid editor mode.');
        if (stripos($data['css'], '</style') !== false) throw new \InvalidArgumentException('CSS must not contain HTML style tags.');
        if ($data['project'] !== '') {
            $project = json_decode($data['project'], true, 64);
            if (!is_array($project) || !isset($project['pages']) || !is_array($project['pages']) || count($project['pages']) !== 1) throw new \InvalidArgumentException('Invalid visual project. Return to the editor and save again.');
        }
        return $data;
    }
    public static function save($id): void
    {
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($id) || !current_user_can('manage_options') || !current_user_can('edit_post', $id)) return;
        if (!isset($_POST['smppb_template_nonce']) || !is_string($_POST['smppb_template_nonce']) || !wp_verify_nonce(wp_unslash($_POST['smppb_template_nonce']), 'smppb_template')) return;
        if (!isset($_POST['smppb_template_code'], $_POST['simplepdf_css'], $_POST['simplepdf_project'], $_POST['simplepdf_mode'])) return;
        try {
            $data = self::validate(wp_unslash(['html'=>$_POST['smppb_template_code'], 'css'=>$_POST['simplepdf_css'], 'project'=>$_POST['simplepdf_project'], 'mode'=>$_POST['simplepdf_mode']]));
        } catch (\InvalidArgumentException $e) { wp_die(esc_html($e->getMessage()), '', ['response'=>400]); }
        if (!metadata_exists('post', $id, '_simplepdf_original_code')) add_post_meta($id, '_simplepdf_original_code', wp_slash((string)get_post_meta($id, '_smppb_template_code', true)), true);
        self::write($id, $data);
    }
    private static function write($id, array $data): void
    {
        update_post_meta($id, '_smppb_template_code', wp_slash($data['html']));
        update_post_meta($id, self::CSS, wp_slash($data['css']));
        update_post_meta($id, self::PROJECT, wp_slash($data['project']));
        update_post_meta($id, self::MODE, $data['mode']);
    }
    private static function data($id): array
    {
        return ['html'=>(string)get_post_meta($id, '_smppb_template_code', true), 'css'=>(string)get_post_meta($id, self::CSS, true), 'project'=>(string)get_post_meta($id, self::PROJECT, true), 'mode'=>get_post_meta($id, self::MODE, true) === 'visual' ? 'visual' : 'code'];
    }
    public static function compose($html, $id): string
    {
        $global = (string)get_option(self::GLOBAL_CSS, '');
        $css = (string)get_post_meta($id, self::CSS, true);
        // Put shared styles first and template overrides last in the head cascade.
        $before = '<style>body{font-family:"DejaVu Sans",sans-serif;}' . $global . '</style>';
        $after = '<style>' . $css . '</style>';
        if (preg_match('~<head\b[^>]*>~i', $html)) {
            $html = preg_replace_callback('~<head\b[^>]*>~i', static fn($m) => $m[0] . $before, $html, 1);
            return preg_replace_callback('~</head\s*>~i', static fn() => $after . '</head>', $html, 1);
        }
        return '<!doctype html><html><head><meta charset="utf-8">' . $before . '</head><body>' . $html . $after . '</body></html>';
    }
    public static function assets(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'pdf_template' || $screen->base !== 'post' || !current_user_can('manage_options')) return;
        wp_enqueue_media();
        wp_enqueue_style('simplepdf-icons', SMPPB_URL . 'assets/font-awesome/css/font-awesome.min.css', [], '4.7.0');
        wp_enqueue_style('simplepdf-grapes', SMPPB_URL . 'assets/grapesjs/grapes.min.css', [], '0.23.9');
        wp_enqueue_style('simplepdf-studio', SMPPB_URL . 'assets/studio.css', [], '5.0.0-dev.8');
        wp_enqueue_script('simplepdf-grapes', SMPPB_URL . 'assets/grapesjs/grapes.min.js', [], '0.23.9', true);
        wp_enqueue_script('simplepdf-studio', SMPPB_URL . 'assets/studio.js', ['simplepdf-grapes'], '5.0.0-dev.8', true);
    }
    public static function editor($post): void
    {
        if (!current_user_can('manage_options')) { echo '<p>Only administrators can edit PDF templates.</p>'; return; }
        wp_nonce_field('smppb_template', 'smppb_template_nonce');
        $data = self::data($post->ID);
        if ($post->post_status === 'auto-draft') $data['mode'] = 'visual';
        echo '<div id="simplepdf-studio"><p>Design your document visually, or edit HTML and template CSS. Use Save &amp; Test PDF to check the actual page breaks.</p>';
        if (preg_match('~htmlpage(?:header|footer)|\{PAGENO\}|resetpagenum\s*:|footer\s*:\s*html_|header\s*:\s*html_~i', $data['html'])) echo '<div class="notice notice-warning inline"><p>This template contains mPDF layout instructions. Dompdf adapts basic headers, footers and page breaks at export; named/first-page variants need review. Page numbering is placed at the bottom of every page. Your original source is retained.</p></div>';
        echo '<div class="sp-tabs" role="tablist" aria-label="Template editor"><button type="button" class="button" role="tab" data-sp-tab="visual">Visual</button> <button type="button" class="button" role="tab" data-sp-tab="html">HTML</button> <button type="button" class="button" role="tab" data-sp-tab="css">Template CSS</button></div>';
        echo '<p id="sp-status" role="status" aria-live="polite"></p><section id="sp-visual" role="tabpanel" hidden><div class="sp-toolbar"><button type="button" class="button" id="sp-media">Insert image from Media Library</button> <span>Drag a block into the document, then select it to edit its style.</span></div><div id="sp-canvas"></div><p>Document layout uses blocks and tables supported by Dompdf. The canvas is a design preview; Save &amp; Test produces the final PDF.</p></section>';
        echo '<section id="sp-html" role="tabpanel"><label for="sp-html-code">HTML and WordPress shortcodes</label><textarea class="large-text code" id="sp-html-code" name="smppb_template_code" rows="22">' . esc_textarea($data['html']) . '</textarea><p>Existing templates stay in code mode until you choose Visual. Switching imports the HTML/CSS and may normalise its markup.</p></section>';
        echo '<section id="sp-css" role="tabpanel" hidden><label for="sp-css-code">Additional CSS for this template</label><textarea class="large-text code" id="sp-css-code" name="simplepdf_css" rows="18">' . esc_textarea($data['css']) . '</textarea><details><summary>Shared house style (read only here)</summary><pre>' . esc_html((string)get_option(self::GLOBAL_CSS, '')) . '</pre><p>Edit the shared house style in Simple PDF Print → Settings.</p></details></section>';
        echo '<input id="sp-mode" type="hidden" name="simplepdf_mode" value="' . esc_attr($data['mode']) . '"><textarea id="sp-project" name="simplepdf_project" hidden>' . esc_textarea($data['project']) . '</textarea>';
        echo '<script type="application/json" id="sp-config">' . wp_json_encode(['globalCss'=>(string)get_option(self::GLOBAL_CSS, '')], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) . '</script></div>';
    }
    public static function settings(): void
    {
        if (!current_user_can('manage_options')) return;
        $style = isset($_GET['section']) && $_GET['section'] === 'style';
        echo '<div class="wrap"><nav class="nav-tab-wrapper"><a class="nav-tab" href="' . esc_url(admin_url('admin.php?page=smppb_settings')) . '">General settings</a><a class="nav-tab" href="' . esc_url(admin_url('admin.php?page=smppb_settings&section=style')) . '">Shared house style</a></nav></div>';
        if ($style) self::globalStyle(); else smppb_settings_page();
    }
    public static function globalStyle(): void
    {
        if (!current_user_can('manage_options')) return;
        echo '<div class="wrap"><h2>Shared PDF house style — Free</h2><p>Applied to all PDF templates. Additional template CSS can override this style. This does not change your website theme.</p>';
        if (isset($_GET['simplepdf_style_saved'])) echo '<div class="notice notice-success inline"><p>Shared PDF style saved.</p></div>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="simplepdf_save_style">';
        wp_nonce_field('simplepdf_save_style');
        echo '<label for="sp-global-css">Global CSS</label><textarea id="sp-global-css" class="large-text code" name="css" rows="15">' . esc_textarea((string)get_option(self::GLOBAL_CSS, '')) . '</textarea>';
        submit_button('Save shared house style');
        echo '</form></div>';
    }
    public static function saveGlobalStyle(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !current_user_can('manage_options')) wp_die('Access denied.', '', ['response'=>403]);
        check_admin_referer('simplepdf_save_style');
        $css = isset($_POST['css']) && is_string($_POST['css']) ? wp_unslash($_POST['css']) : null;
        if ($css === null || strlen($css) > self::LIMIT || stripos($css, '</style') !== false) wp_die('Enter CSS without HTML tags, up to 2 MB.', '', ['response'=>400]);
        update_option(self::GLOBAL_CSS, $css, false);
        wp_safe_redirect(admin_url('admin.php?page=smppb_settings&section=style&simplepdf_style_saved=1'));
        exit;
    }
    public static function export($item, $id): array
    {
        $data = self::data($id);
        $item['simplepdf5'] = ['css'=>$data['css'], 'project'=>$data['project'], 'mode'=>$data['mode']];
        return $item;
    }
    public static function validateBundle($result, $bundle)
    {
        if (is_wp_error($result)) return $result;
        try {
            foreach ($bundle['templates'] as $item) {
                if (!isset($item['simplepdf5'])) continue;
                if (!is_array($item['simplepdf5'])) throw new \InvalidArgumentException('Invalid visual template metadata.');
                self::validate(['html'=>$item['code']] + $item['simplepdf5']);
            }
        } catch (\InvalidArgumentException $e) { return new \WP_Error('simplepdf_studio', $e->getMessage()); }
        return $result;
    }
    public static function import($id, $item): void
    {
        if (isset($item['simplepdf5'])) self::write($id, self::validate(['html'=>$item['code']] + $item['simplepdf5']));
    }
    public static function revisionChanged($changed, $lastRevision, $post): bool
    {
        if ($changed || $post->post_type !== 'pdf_template') return (bool)$changed;
        return self::data($lastRevision->ID) !== self::data($post->ID);
    }
    public static function revision($revisionId): void
    {
        $revision = get_post($revisionId);
        if (!$revision || get_post_type($revision->post_parent) !== 'pdf_template') return;
        // During a normal update the revision may be created before save_post metadata.
        $data = self::data($revision->post_parent);
        if (isset($_POST['smppb_template_nonce']) && is_string($_POST['smppb_template_nonce']) && wp_verify_nonce(wp_unslash($_POST['smppb_template_nonce']), 'smppb_template') && current_user_can('manage_options')) {
            try { $data = self::validate(wp_unslash(['html'=>$_POST['smppb_template_code'] ?? null,'css'=>$_POST['simplepdf_css'] ?? null,'project'=>$_POST['simplepdf_project'] ?? null,'mode'=>$_POST['simplepdf_mode'] ?? null])); }
            catch (\InvalidArgumentException $e) { return; }
        }
        // update_post_meta redirects revision IDs to their parent: use metadata directly.
        foreach (['_smppb_template_code'=>'html',self::CSS=>'css',self::PROJECT=>'project',self::MODE=>'mode'] as $key=>$field) update_metadata('post', $revisionId, $key, wp_slash($data[$field]));
    }
    public static function restoreRevision($id, $revisionId): void
    {
        if (get_post_type($id) !== 'pdf_template' || !metadata_exists('post', $revisionId, '_smppb_template_code') || !current_user_can('manage_options')) return;
        self::write($id, self::data($revisionId));
    }
}
