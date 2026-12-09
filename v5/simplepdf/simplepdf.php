<?php
/**
 * Plugin Name: CodePug SimplePDF 5 Development Preview
 * Description: Development preview of integrated forms and PDF export. Not a production replacement for 4.4.
 * Version: 5.0.0-dev.7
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
// Experimental field classes remain available for development tests only.
// The packaged plugin exposes the native administration and PDF routes above.
