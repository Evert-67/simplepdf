<?php
namespace CodePug\SimplePDF;

/** Read-only source checks. A clean report is not a visual PDF guarantee. */
final class Compatibility
{
    public static function inspect(string $html, string $css=''): array
    {
        $source=$html."\n".$css;$findings=[];
        foreach ([
            '~<htmlpage(?:header|footer)\b~i'=>'Legacy headers/footers are adapted to fixed blocks. Check their offsets and page margins in a PDF preview.',
            '~<sethtmlpage(?:header|footer)\b|@page\s+[^\s:{][^{]*\{|(?:header|footer)\s*:\s*html_|@page\s*:first~i'=>'Named or first-page header rules need manual review. Dompdf does not reproduce mPDF named header switching.',
            '~display\s*:\s*(?:inline-)?(?:flex|grid)\b~i'=>'Flex/grid layouts need a PDF-friendly table or block layout.',
            '~linear-gradient\s*\(|radial-gradient\s*\(~i'=>'CSS gradients are not reliable in this renderer. Use a solid colour or raster image.',
            '~@font-face\b|@import\b~i'=>'External fonts/styles are not loaded. Use bundled fonts and inline/template CSS.',
            '~<script\b|<\?php~i'=>'Template scripts/PHP are not executed.',
            '~\b(?:src|href)\s*=\s*["\']file:~i'=>'Local file URLs are blocked. Use WordPress Media Library images.',
            '~<form\b|<input\b|<textarea\b|<select\b~i'=>'HTML controls do not capture entered values. Configure form fields and use the form PDF button.',
        ] as $pattern=>$message) if (preg_match($pattern,$source)) $findings[]=$message;
        return $findings;
    }
    public static function page(): void
    {
        if (!current_user_can('manage_options')) return;
        $page=max(1,absint($_GET['paged']??1));
        $query=new \WP_Query(['post_type'=>'pdf_template','post_status'=>['publish','draft','private','pending','future'],'posts_per_page'=>20,'paged'=>$page,'orderby'=>'title','order'=>'ASC']);
        echo '<div class="wrap"><h2>Template compatibility check</h2><p>Read-only checks of saved HTML, template CSS and the shared house style. Nothing is rewritten. Preview every migrated template with representative content, including long documents: a source check cannot detect visual overlap.</p><table class="widefat striped"><thead><tr><th>Template</th><th>Findings</th><th>Action</th></tr></thead><tbody>';
        foreach ($query->posts as $post) {
            $findings=self::inspect((string)get_post_meta($post->ID,'_smppb_template_code',true),(string)get_option(Studio::GLOBAL_CSS,'')."\n".(string)get_post_meta($post->ID,Studio::CSS,true));
            echo '<tr><td>'.esc_html($post->post_title).'</td><td>';
            if (!$findings) echo 'No known source incompatibilities detected. Check the PDF layout.';
            else { echo '<ul>';foreach ($findings as $finding) echo '<li>'.esc_html($finding).'</li>';echo '</ul>'; }
            echo '</td><td><a href="'.esc_url(get_edit_post_link($post->ID)).'">Edit / Save &amp; Test PDF</a></td></tr>';
        }
        if (!$query->posts) echo '<tr><td colspan="3">No templates found.</td></tr>';
        echo '</tbody></table>';
        echo wp_kses_post(paginate_links(['base'=>add_query_arg('paged','%#%',admin_url('admin.php?page=smppb_settings&section=check')),'format'=>'','current'=>$page,'total'=>(int)$query->max_num_pages]));
        echo '</div>';
    }
}
