<?php
/**
 * Plugin Name: SimplePDF 5 Development Preview
 * Description: Development foundation for SimplePDF 5. Not a production PDF exporter.
 * Version: 5.0.0-dev.1
 * Requires at least: 6.3
 * Requires PHP: 8.0
 * Author: CodePug
 * Author URI: https://codepug.nl
 * License: GPL-2.0-or-later
 * Text Domain: simplepdf
 */
if (!defined('ABSPATH')) {
    exit;
}
require_once __DIR__ . '/src/FieldValues.php';
require_once __DIR__ . '/src/TextBinding.php';
require_once __DIR__ . '/src/Features.php';

add_action('admin_menu', static function (): void {
    add_management_page('SimplePDF 5 Preview', 'SimplePDF 5 Preview', 'manage_options', 'simplepdf-v5-preview', static function (): void {
        if (!current_user_can('manage_options')) {
            return;
        }
        echo '<div class="wrap"><h1>SimplePDF 5 — Development Preview</h1>';
        echo '<p>This foundation does not generate PDFs or migrate existing data. Version 4.4 remains independent.</p>';
        echo '<h2>Named-field example</h2><p>Fixed sample data; no customer submissions are stored.</p>';
        $fields = new \CodePug\SimplePDF\FieldValues(['customer' => 'Example customer', 'registration' => 'DEMO-01', 'notes' => 'Check the vehicle before delivery.']);
        echo '<pre>' . \CodePug\SimplePDF\TextBinding::html("Customer: {{ form.customer }}\nRegistration: {{ form.registration }}\nNotes: {{ form.notes }}", $fields) . '</pre>';
        echo '<h2>Free and Pro direction</h2><table class="widefat striped"><thead><tr><th>Feature</th><th>Edition</th><th>Status</th></tr></thead><tbody>';
        foreach (\CodePug\SimplePDF\Features::all() as $feature) {
            echo '<tr><td>' . esc_html($feature['label']) . '</td><td>' . esc_html($feature['edition']) . '</td><td>' . esc_html($feature['status']) . '</td></tr>';
        }
        echo '</tbody></table><p>Pro is a proposed separate add-on. Pricing and licensing are not implemented.</p></div>';
    });
});
