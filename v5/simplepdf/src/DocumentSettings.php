<?php
namespace CodePug\SimplePDF;

final class DocumentSettings
{
    const COMPANY = 'simplepdf_company';
    const NUMBERING = 'simplepdf_numbering';
    public static function register(): void
    {
        add_action('admin_post_simplepdf_document_settings', [self::class,'save']);
        add_shortcode('pdf_company', [self::class,'field']);
        add_shortcode('pdf_company_details', [self::class,'details']);
        add_shortcode('pdf_company_logo', [self::class,'logo']);
        add_action('admin_enqueue_scripts', static function (): void {
            if (($_GET['page']??'')!=='smppb_settings' || ($_GET['section']??'')!=='company' || !current_user_can('manage_options')) return;
            wp_enqueue_media();
            wp_enqueue_script('simplepdf-company', SMPPB_URL.'assets/company.js', ['media-editor'], '5.0.0-dev.11', true);
        });
    }
    public static function labels(): array
    {
        return ['name'=>'Company name','address'=>'Address','postcode'=>'Postal code','city'=>'Town / city','phone'=>'Telephone','email'=>'Email','website'=>'Website'];
    }
    public static function company(): array
    {
        $data = array_merge(array_fill_keys(array_keys(self::labels()),''), ['logo_id'=>0], (array)get_option(self::COMPANY,[]));
        if ($data['name']==='') $data['name']=get_bloginfo('name');
        if ($data['website']==='') $data['website']=home_url('/');
        return $data;
    }
    public static function validateCompany(array $input): array
    {
        $data=[];
        foreach (self::labels() as $key=>$label) {
            $value=$input[$key]??'';
            if (!is_string($value) || strlen($value)>500) throw new \InvalidArgumentException('Invalid ' . $label . '.');
            $data[$key]=sanitize_text_field($value);
        }
        if ($data['email']!=='' && !is_email($data['email'])) throw new \InvalidArgumentException('Enter a valid email address.');
        if ($data['website']!=='' && !preg_match('~^https?://~i',$data['website'])) throw new \InvalidArgumentException('Website must start with https:// or http://.');
        $data['website']=esc_url_raw($data['website'],['http','https']);
        $logo=$input['logo_id']??0;
        if (!is_scalar($logo) || !ctype_digit((string)$logo)) throw new \InvalidArgumentException('Invalid logo.');
        $data['logo_id']=(int)$logo;
        if ($data['logo_id'] && !in_array(get_post_mime_type($data['logo_id']),['image/png','image/jpeg','image/gif'],true)) throw new \InvalidArgumentException('Choose a PNG, JPEG or GIF logo from the Media Library.');
        return $data;
    }
    public static function field($atts): string
    {
        $atts=shortcode_atts(['field'=>'name'], $atts);
        return esc_html((string)(self::company()[$atts['field']]??''));
    }
    public static function details(): string
    {
        $data=self::company();
        $lines=[ '<strong>'.esc_html($data['name']).'</strong>' ];
        foreach ([$data['address'],trim($data['postcode'].' '.$data['city']),$data['phone'],$data['email'],$data['website']] as $line) if ($line!=='') $lines[]=esc_html($line);
        return implode('<br>', $lines);
    }
    public static function logo($atts): string
    {
        $data=self::company();
        $id=$data['logo_id'] ?: (int)get_theme_mod('custom_logo');
        $url=$id ? wp_get_attachment_image_url($id,'full') : false;
        if (!$url) return '';
        $atts=shortcode_atts(['width'=>180,'height'=>100],$atts);
        return '<img src="'.esc_url($url).'" width="'.max(1,min(1000,absint($atts['width']))).'" height="'.max(1,min(1000,absint($atts['height']))).'" alt="'.esc_attr($data['name']).'">';
    }
    public static function page(string $section): void
    {
        if (!current_user_can('manage_options')) return;
        $company=$section==='company';
        echo '<div class="wrap"><h2>'.($company?'Company details':'PDF page numbers').'</h2>';
        if (isset($_GET['saved'])) echo '<div class="notice notice-success inline"><p>Settings saved.</p></div>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="simplepdf_document_settings"><input type="hidden" name="section" value="'.esc_attr($section).'">';
        wp_nonce_field('simplepdf_document_'.$section);
        if ($company) {
            echo '<p>Used by new letterhead templates. Existing templates can use <code>[pdf_company_details]</code>, <code>[pdf_company_logo]</code> or <code>[pdf_company field="phone"]</code>. Empty address/contact fields are omitted. Empty name/website use the WordPress site values.</p><table class="form-table">';
            $data=array_merge(array_fill_keys(array_keys(self::labels()),''), ['logo_id'=>0], (array)get_option(self::COMPANY,[]));
            foreach (self::labels() as $key=>$label) echo '<tr><th><label for="company-'.$key.'">'.esc_html($label).'</label></th><td><input class="regular-text" id="company-'.$key.'" name="values['.$key.']" value="'.esc_attr($data[$key]).'"></td></tr>';
            echo '<tr><th>PDF logo</th><td><input type="hidden" id="sp-logo-id" name="values[logo_id]" value="'.esc_attr($data['logo_id']).'"><button class="button" type="button" id="sp-choose-logo">Choose logo</button> <button class="button" type="button" id="sp-remove-logo">Use website logo</button><p id="sp-logo-preview">'.self::logo([]).'</p></td></tr></table>';
        } else {
            $data=PageNumbers::validate((array)get_option(self::NUMBERING,[]));
            echo '<p>Auto numbers documents containing <code>[page_number]</code>. Always on numbers every PDF; Off removes automatic numbering. Position is measured from the paper edge; keep it within your template margins.</p><table class="form-table">';
            foreach (['mode'=>['auto'=>'Auto (template shortcode)','on'=>'Always on','off'=>'Off'],'position'=>['bottom'=>'Bottom','top'=>'Top'],'align'=>['left'=>'Left','center'=>'Centre','right'=>'Right']] as $key=>$options) {
                echo '<tr><th><label for="number-'.$key.'">'.esc_html(ucfirst($key)).'</label></th><td><select id="number-'.$key.'" name="values['.$key.']">';
                foreach ($options as $value=>$label) echo '<option value="'.$value.'" '.selected($data[$key],$value,false).'>'.$label.'</option>';
                echo '</select></td></tr>';
            }
            foreach (['text'=>'Text — {page} and {pages}','offset'=>'Distance from edge (5–30 mm)','size'=>'Font size (6–14 pt)'] as $key=>$label) echo '<tr><th><label for="number-'.$key.'">'.esc_html($label).'</label></th><td><input class="regular-text" id="number-'.$key.'" name="values['.$key.']" value="'.esc_attr($data[$key]).'"></td></tr>';
            echo '</table>';
        }
        submit_button('Save settings');echo '</form></div>';
    }
    public static function save(): void
    {
        if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || !current_user_can('manage_options')) wp_die('Access denied.','',['response'=>403]);
        $section=$_POST['section']??'';
        if (!in_array($section,['company','numbering'],true)) wp_die('Invalid section.','',['response'=>400]);
        check_admin_referer('simplepdf_document_'.$section);
        if (!isset($_POST['values']) || !is_array($_POST['values'])) wp_die('Invalid settings.','',['response'=>400]);
        try { $input=wp_unslash($_POST['values']); $data=$section==='company'?self::validateCompany($input):PageNumbers::validate($input); }
        catch (\InvalidArgumentException $e) { wp_die(esc_html($e->getMessage()),'',['response'=>400]); }
        update_option($section==='company'?self::COMPANY:self::NUMBERING,$data,false);
        wp_safe_redirect(admin_url('admin.php?page=smppb_settings&section='.$section.'&saved=1'));exit;
    }
}
