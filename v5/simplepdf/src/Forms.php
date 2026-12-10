<?php
namespace CodePug\SimplePDF;

/** Explicit per-template schemas; submitted values are text, never template code. */
final class Forms
{
    const FIELDS='_simplepdf_form_fields';
    const ENABLED='_simplepdf_form_enabled';
    private static ?array $values=null;
    private static array $fields=[];
    public static function register(): void
    {
        add_shortcode('simplepdf_form_button',[self::class,'button']);
        add_shortcode('form_field',[self::class,'field']);
        add_shortcode('form_fields',[self::class,'table']);
        add_action('admin_post_simplepdf_form_pdf',[self::class,'endpoint']);
        add_action('admin_post_nopriv_simplepdf_form_pdf',[self::class,'endpoint']);
    }
    public static function schema(string $definitions): array
    {
        if (strlen($definitions)>20000) throw new \InvalidArgumentException('Field definitions are too large.');
        $fields=[];
        foreach (preg_split('/\r\n|\r|\n/',$definitions) as $line) {
            if (trim($line)==='') continue;
            $parts=array_map('trim',explode('|',$line));
            if (count($parts)!==3) throw new \InvalidArgumentException('Use name | label | type for every form field.');
            [$name,$label,$type]=$parts;
            if (!preg_match('/\A[a-zA-Z][a-zA-Z0-9_]{0,63}\z/',$name) || isset($fields[$name]) || $label==='' || strlen($label)>200 || !in_array($type,['text','textarea','date','number','checkbox','list'],true)) throw new \InvalidArgumentException('Invalid form field name, label or type.');
            $fields[$name]=['label'=>$label,'type'=>$type];
        }
        if (count($fields)>100) throw new \InvalidArgumentException('Use up to 100 form fields.');
        return $fields;
    }
    public static function validateValues(array $fields, array $input): array
    {
        if (array_diff(array_keys($input),array_keys($fields))) throw new \InvalidArgumentException('Unknown form field.');
        $values=[];
        foreach ($fields as $name=>$field) {
            $value=$input[$name]??($field['type']==='list'?[]:'');
            if ($field['type']==='list') {
                if (!is_array($value) || count($value)>100) throw new \InvalidArgumentException('Invalid list field: '.$name);
                foreach ($value as $item) if (!is_string($item)) throw new \InvalidArgumentException('List values must be text.');
                $value=implode(', ',$value);
            } else {
                if (!is_string($value)) throw new \InvalidArgumentException('Field values must be text: '.$name);
                if ($field['type']==='checkbox') {
                    if (!in_array($value,['','0','1'],true)) throw new \InvalidArgumentException('Checkbox values must be 0 or 1.');
                    $value=$value==='1'?'Yes':'No';
                }
                if ($field['type']==='number' && $value!=='' && !preg_match('/\A-?[0-9]+(?:\.[0-9]+)?\z/',$value)) throw new \InvalidArgumentException('Invalid number: '.$name);
                if ($field['type']==='date' && $value!=='') {
                    $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$value);
                    if (!$date || $date->format('Y-m-d')!==$value) throw new \InvalidArgumentException('Invalid date: '.$name);
                }
            }
            $values[$name]=$value;
        }
        new FieldValues($values); // UTF-8, control characters, per-field and total size bounds.
        return $values;
    }
    public static function authorize(array $request): array
    {
        foreach (['template','source'] as $key) if (!isset($request[$key]) || !is_scalar($request[$key]) || !ctype_digit((string)$request[$key]) || (int)$request[$key]<1) throw new \RuntimeException('Invalid PDF source.');
        $id=(int)$request['template'];$source=(int)$request['source'];
        if (!isset($request['nonce']) || !is_string($request['nonce']) || !wp_verify_nonce($request['nonce'],'simplepdf_form_'.$id.'_'.$source)) throw new \RuntimeException('The PDF button has expired. Reload the page and try again.');
        $post=get_post($id);
        if (!$post || $post->post_type!=='pdf_template' || $post->post_status!=='publish' || get_post_meta($id,self::ENABLED,true)!=='1' || !smppb_can_read(get_post($source))) throw new \RuntimeException('This form PDF is not available.');
        $fields=self::schema((string)get_post_meta($id,self::FIELDS,true));
        if (!$fields) throw new \RuntimeException('No form fields configured.');
        $json=$request['fields']??null;
        if (!is_string($json) || strlen($json)>250000) throw new \InvalidArgumentException('Submitted fields are too large.');
        $values=json_decode($json,true,8);
        if (!is_array($values)) throw new \InvalidArgumentException('Invalid field data.');
        return ['template'=>$id,'source'=>$source,'schema'=>$fields,'values'=>self::validateValues($fields,$values)];
    }
    public static function endpoint(): void
    {
        if (($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_send_json_error(['message'=>'Use POST.'],405);
        try { $data=self::authorize(wp_unslash($_POST)); }
        catch (\InvalidArgumentException $e) { wp_send_json_error(['message'=>$e->getMessage()],400); }
        catch (\RuntimeException $e) { wp_send_json_error(['message'=>$e->getMessage()],403); }
        self::$values=$data['values'];self::$fields=$data['schema'];
        // Reuse every native content/password/login/template check and output header.
        $_GET=['post_id'=>$data['source'],'template'=>$data['template']];
        smppb_generate_pdf();
    }
    private static function escape(string $value): string
    {
        // Hex bracket entities survive WordPress unescape_invalid_shortcodes.
        // Prevent user text from being reinterpreted as shortcodes or PDF page tokens.
        return nl2br(strtr(esc_html($value),['['=>'&#x5B;',']'=>'&#x5D;','{'=>'&#123;','}'=>'&#125;']),false);
    }
    public static function field($atts): string
    {
        $atts=shortcode_atts(['name'=>''],$atts);
        return self::escape((string)(self::$values[$atts['name']]??''));
    }
    public static function table(): string
    {
        if (self::$values===null) return '';
        $html='<table class="simplepdf-form-values" style="width:100%;border-collapse:collapse">';
        foreach (self::$fields as $name=>$field) $html.='<tr><th style="text-align:left;vertical-align:top;padding:4px;width:35%">'.esc_html($field['label']).'</th><td style="padding:4px">'.self::escape(self::$values[$name]).'</td></tr>';
        return $html.'</table>';
    }
    /** For isolated PDF rendering/tests without persisting submission data. */
    public static function withValues(array $fields,array $values,callable $render)
    {
        $oldValues=self::$values;$oldFields=self::$fields;
        try { self::$fields=$fields;self::$values=self::validateValues($fields,$values);return $render(); }
        finally { self::$values=$oldValues;self::$fields=$oldFields; }
    }
    public static function button($atts): string
    {
        if (!empty($GLOBALS['smppb_is_pdf_rendering'])) return '';
        $atts=shortcode_atts(['template'=>0,'form'=>'','label'=>'Create PDF'],$atts);
        $id=absint($atts['template']);$source=get_the_ID();$template=get_post($id);
        if (!$template || $template->post_type!=='pdf_template' || $template->post_status!=='publish' || get_post_meta($id,self::ENABLED,true)!=='1' || !smppb_can_read(get_post($source)) || !is_string($atts['form']) || !preg_match('/\A[A-Za-z][A-Za-z0-9_:-]{0,99}\z/',$atts['form'])) return '';
        try { $fields=self::schema((string)get_post_meta($id,self::FIELDS,true)); } catch (\InvalidArgumentException $e) { return ''; }
        if (!$fields) return '';
        wp_enqueue_script('simplepdf-form-capture',SMPPB_URL.'assets/form-capture.js',[],'5.0.0-dev.11',true);
        $config=['url'=>admin_url('admin-post.php'),'template'=>$id,'source'=>$source,'form'=>$atts['form'],'fields'=>$fields,'nonce'=>wp_create_nonce('simplepdf_form_'.$id.'_'.$source)];
        return '<span class="simplepdf-form-control"><button type="button" class="simplepdf-form-button" data-simplepdf-form="'.esc_attr(wp_json_encode($config)).'">'.esc_html($atts['label']).'</button><span class="simplepdf-form-status" role="status" aria-live="polite"></span></span>';
    }
    public static function editor($post): void
    {
        $fields=(string)get_post_meta($post->ID,self::FIELDS,true);
        echo '<details class="simplepdf-form-settings"><summary>Form fields (optional)</summary><p><label><input type="checkbox" name="simplepdf_form_enabled" value="1" '.checked(get_post_meta($post->ID,self::ENABLED,true),'1',false).'> Allow PDF export of submitted form fields with this template</label></p>';
        echo '<p>One field per line: <code>name | Label | type</code>. Types: text, textarea, number, date, checkbox, list. Match the HTML input name. Use <code>[form_field name="customer"]</code> in text content, or <code>[form_fields]</code> for a complete table. Values are not stored.</p><textarea class="large-text code" rows="6" name="simplepdf_form_fields">'.esc_textarea($fields).'</textarea>';
        echo '<p>Place this shortcode beside your existing form, replacing <code>your-form-id</code>: <code>[simplepdf_form_button template="'.absint($post->ID).'" form="your-form-id"]</code>. The button reads current values without submitting your original form. File/password fields are not supported. Use form placeholders instead of post_content when printing entered values.</p></details>';
    }
}
