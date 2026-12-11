<?php
function upgrade_assert($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
$mode = $args[0] ?? '';
if ($mode === 'seed') {
    $post = wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Preserved source','post_content'=>'Preserved body']);
    $template = wp_insert_post(['post_type'=>'pdf_template','post_status'=>'publish','post_title'=>'Preserved HTML template','post_excerpt'=>'Preserved description']);
    $code = '<style>h1{color:#08436b}</style><h1>[post_title]</h1><p>[post_content]</p>';
    update_post_meta($template, '_smppb_template_code', wp_slash($code));
    $term = wp_insert_term('Preserved category','pdf_template_category');
    upgrade_assert(!is_wp_error($term), 'Seed category failed');
    wp_set_object_terms($template, [$term['term_id']], 'pdf_template_category');
    update_option('smppb_button_label','Preserved button');
    update_option('codepug_v5_upgrade_fixture', ['post'=>$post,'template'=>$template,'category'=>$term['term_id'],'code'=>$code]);
    echo "Legacy fixture saved\n";
    return;
}
$fixture = get_option('codepug_v5_upgrade_fixture');
upgrade_assert(is_array($fixture), 'Fixture missing');
upgrade_assert(get_post_meta($fixture['template'],'_smppb_template_code',true) === $fixture['code'], 'HTML changed');
upgrade_assert(get_post($fixture['template'])->post_status === 'publish', 'Published state changed');
upgrade_assert(get_post($fixture['template'])->post_excerpt === 'Preserved description', 'Description changed');
upgrade_assert(has_term($fixture['category'],'pdf_template_category',$fixture['template']), 'Category assignment changed');
upgrade_assert(get_option('smppb_button_label') === 'Preserved button', 'Setting changed');
upgrade_assert(shortcode_exists('print_pdf_button') && shortcode_exists('post_content'), 'Legacy shortcodes missing');
upgrade_assert(function_exists('smppb_codemirror_field_render') && function_exists('smppb_settings_page'), 'Editor/settings unavailable');
if ($mode === 'verify') {
    upgrade_assert(strpos(SMPPB_PATH,'codepug-simplepdf-v5') !== false, 'Bundled runtime did not take over');
    $GLOBALS['post'] = get_post($fixture['post']);
    setup_postdata($GLOBALS['post']);
    $html = do_shortcode($fixture['code']);
    upgrade_assert(strpos($html,'Preserved source') !== false && strpos($html,'Preserved body') !== false, 'HTML shortcode rendering failed');
    upgrade_assert(has_filter('smppb_render_pdf_document') !== false, 'Dompdf integration not active');
    $bytes = smppb_render_pdf_document($html, 'Upgrade test');
    upgrade_assert(substr($bytes,0,5) === '%PDF-' && class_exists('Dompdf\\Dompdf', false) && !class_exists('Mpdf\\Mpdf', false), 'Dompdf must render the retained template');
    upgrade_assert(!is_dir(SMPPB_PATH . 'mpdf'), 'mPDF must not be bundled in v5');
} elseif ($mode === 'rollback') {
    upgrade_assert(strpos(SMPPB_PATH,'simple-mpdf-print-button') !== false, 'Legacy rollback did not take over');
} else { throw new RuntimeException('Unknown test mode'); }
echo "Upgrade/rollback ($mode): template IDs, code, categories, settings and runtime verified\n";
