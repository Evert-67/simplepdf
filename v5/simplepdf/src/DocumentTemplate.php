<?php
namespace CodePug\SimplePDF;

/** Generic, plain-text templates. No HTML, PHP or shortcode execution. */
final class DocumentTemplate
{
    public static function parse(string $title, string $definitions, string $body): array
    {
        new FieldValues(['title'=>$title, 'definitions'=>$definitions, 'body'=>$body]);
        if (trim($title) === '' || strlen($title) > 200 || trim($body) === '') {
            throw new \InvalidArgumentException('Enter a title (up to 200 bytes) and template text.');
        }
        $fields = [];
        foreach (preg_split('/\r\n|\r|\n/', $definitions) as $line) {
            if (trim($line) === '') { continue; }
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) !== 3) { throw new \InvalidArgumentException('Use name | label | type for every field.'); }
            [$name, $label, $type] = $parts;
            if (!preg_match('/\A[a-zA-Z][a-zA-Z0-9_]{0,63}\z/', $name) || isset($fields[$name]) || $label === '' || strlen($label) > 200 || !in_array($type, ['text','textarea','date','number'], true)) {
                throw new \InvalidArgumentException('Invalid or duplicate field definition. Supported types: text, textarea, date, number.');
            }
            $fields[$name] = ['label'=>$label, 'type'=>$type];
        }
        if (count($fields) > 100) { throw new \InvalidArgumentException('Use up to 100 fields.'); }
        TextBinding::render($body, new FieldValues(array_fill_keys(array_keys($fields), '')));
        return ['title'=>trim($title), 'definitions'=>$definitions, 'body'=>$body, 'fields'=>$fields];
    }

    public static function values(array $template, array $input): FieldValues
    {
        if (array_diff(array_keys($input), array_keys($template['fields']))) { throw new \InvalidArgumentException('Unknown submitted field.'); }
        $values = [];
        foreach ($template['fields'] as $name=>$field) {
            $value = $input[$name] ?? '';
            if (!is_string($value)) { throw new \InvalidArgumentException('Field values must be text.'); }
            if ($value !== '' && $field['type'] === 'date') {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                if (!$date || $date->format('Y-m-d') !== $value) { throw new \InvalidArgumentException('Invalid date: ' . $field['label']); }
            }
            if ($value !== '' && $field['type'] === 'number' && !preg_match('/\A-?(?:[0-9]+)(?:\.[0-9]+)?\z/', $value)) {
                throw new \InvalidArgumentException('Invalid number: ' . $field['label']);
            }
            $values[$name] = $value;
        }
        return new FieldValues($values);
    }

    public static function html(array $template, array $input): string
    {
        $values = self::values($template, $input);
        $title = htmlspecialchars($template['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        // Paragraphs flow naturally over pages, including long multiline field values.
        $body = nl2br(TextBinding::html($template['body'], $values), false);
        return '<style>@page{margin:16mm 16mm 20mm;footer:html_genericfooter;}body{font-family:dejavusans;font-size:10pt;line-height:1.5;color:#293943;}h1{font-size:20pt;}</style>'
            . '<htmlpagefooter name="genericfooter"><div style="font-size:8pt;text-align:right">{PAGENO} / {nbpg}</div></htmlpagefooter>'
            . '<h1>' . $title . '</h1><div>' . $body . '</div>';
    }
}
