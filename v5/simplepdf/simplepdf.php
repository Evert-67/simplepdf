<?php
/**
 * Plugin Name: CodePug SimplePDF 5 Development Preview
 * Description: Development preview of integrated forms and PDF export. Not a production replacement for 4.4.
 * Version: 5.0.0-dev.6
 * Requires at least: 6.3
 * Requires PHP: 8.0
 * Author: CodePug
 * Author URI: https://codepug.nl
 * License: GPL-2.0-or-later
 * Text Domain: simplepdf
 */
if (!defined('ABSPATH')) { exit; }
// Defer until every active plugin has loaded: whichever order WordPress uses,
// an active 4.4 installation owns its runtime. Otherwise use the bundled runtime.
add_action('plugins_loaded', static function (): void {
    if (!defined('SMPPB_PATH')) {
        if (is_file(__DIR__ . '/legacy-bootstrap.php')) {
            require_once __DIR__ . '/legacy-bootstrap.php';
        } else {
            add_action('admin_notices', static function (): void {
                if (current_user_can('manage_options')) { echo '<div class="notice notice-error"><p>Install the complete CodePug SimplePDF development package to enable the template editor and legacy features.</p></div>'; }
            });
        }
    }
}, 5);
foreach (['FieldValues','TextBinding','Features','ChecklistDocument','PdfEngine','MpdfEngine','PreviewRequest','DocumentTemplate','TemplateStore','TemplateAdmin','AdminConfig'] as $class) {
    require_once __DIR__ . '/src/' . $class . '.php';
}
\CodePug\SimplePDF\TemplateAdmin::register();
add_action('admin_enqueue_scripts', static function ($hook): void {
    if (strpos($hook, 'codepug-simplepdf') !== false || strpos($hook, 'simplepdf-v5-preview') !== false) {
        wp_enqueue_style('codepug-simplepdf-admin', plugins_url('assets/admin.css', __FILE__), [], '5.0.0-dev.6');
    }
});
add_action('admin_post_codepug_simplepdf_preview', static function (): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_die('Use the PDF export form.', '', ['response'=>405]);
    }
    try {
        $document = \CodePug\SimplePDF\PreviewRequest::document(wp_unslash($_POST));
    } catch (\InvalidArgumentException $error) {
        wp_die(esc_html($error->getMessage()), '', ['response'=>400]);
    } catch (\RuntimeException $error) {
        wp_die(esc_html($error->getMessage()), '', ['response'=>403]);
    }
    try {
        $engine = new \CodePug\SimplePDF\MpdfEngine(__DIR__ . '/mpdf/autoload.php', get_temp_dir());
        $pdf = $engine->render(\CodePug\SimplePDF\ChecklistDocument::html($document), $document['title']);
    } catch (\Throwable $error) {
        wp_die('PDF export failed. Check the bundled dependencies, PHP extensions and temporary directory.', '', ['response'=>500]);
    }
    if (headers_sent()) { wp_die('PDF headers could not be sent.', '', ['response'=>500]); }
    nocache_headers();
    header('Content-Type: application/pdf');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="simplepdf-preview.pdf"');
    echo $pdf;
    exit;
});
add_action('admin_menu', static function (): void {
    add_submenu_page(defined('SMPPB_PATH') ? 'smppb_templates' : 'codepug-simplepdf-v5', 'SimplePDF checklist example', 'Checklist example', 'manage_options', 'simplepdf-v5-preview', static function (): void {
        if (!current_user_can('manage_options')) { return; }
        ?>
        <div class="wrap codepug-simplepdf">
            <div class="codepug-heading"><img class="codepug-logo" src="<?php echo esc_url(plugins_url('assets/codepug-logo.png', __FILE__)); ?>" alt="CodePug"><h1>CodePug SimplePDF <small>5.0 Development Preview</small></h1></div>
            <p class="codepug-accent">Try a PDF containing individual field values and a complete checklist. This test form does not save submissions or change your existing templates.</p>
            <?php if (!is_file(__DIR__ . '/mpdf/autoload.php')): ?>
                <div class="notice notice-warning inline"><p>Install the development ZIP including mPDF to enable PDF export.</p></div>
            <?php endif; ?>
            <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                <input type="hidden" name="action" value="codepug_simplepdf_preview">
                <?php wp_nonce_field('codepug_simplepdf_preview'); ?>
                <p><label for="cp-title"><strong>Document title</strong></label><br><input id="cp-title" class="regular-text" name="document[title]" value="Delivery checklist" maxlength="200" required></p>
                <div class="codepug-columns">
                    <div><h2>Vehicle details</h2>
                        <?php foreach (['customer'=>'Customer', 'registration'=>'Registration', 'vehicle_number'=>'Vehicle number', 'delivery_date'=>'Delivery date'] as $name=>$label): ?>
                        <p><label for="cp-<?php echo esc_attr($name); ?>"><?php echo esc_html($label); ?></label><input id="cp-<?php echo esc_attr($name); ?>" name="document[<?php echo esc_attr($name); ?>]" type="<?php echo $name === 'delivery_date' ? 'date' : 'text'; ?>" maxlength="200"></p>
                        <?php endforeach; ?>
                    </div>
                    <div><h2>Notes</h2><label class="screen-reader-text" for="cp-notes">Notes</label><textarea id="cp-notes" name="document[notes]" rows="12" maxlength="20000"></textarea></div>
                </div>
                <div class="codepug-checklist"><h2>Checklist</h2><label for="cp-checklist">One item per line (up to 100). Replace these sample items with your checklist.</label>
                <textarea id="cp-checklist" name="document[checklist]" rows="8" maxlength="20000">Inspect the vehicle condition.
Check the lights.
Check the supplied documents.
Record outstanding work.</textarea></div>
                <?php submit_button('Download test PDF'); ?>
            </form>
            <details><summary>Free and Pro development plan</summary><table class="widefat striped"><thead><tr><th>Feature</th><th>Edition</th><th>Status</th></tr></thead><tbody>
            <?php foreach (\CodePug\SimplePDF\Features::all() as $feature): ?>
                <tr><td><?php echo esc_html($feature['label']); ?></td><td><?php echo esc_html($feature['edition']); ?></td><td><?php echo esc_html($feature['status']); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></details>
            <p>This administrator preview is not the final page editor or migration tool. Existing 4.4 features remain in the original plugin until migration is implemented.</p>
        </div>
        <?php
    });
});
