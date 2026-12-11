<?php
namespace CodePug\SimplePDF;

/** A bounded demonstration document; incoming markup is always plain text. */
final class ChecklistDocument
{
    public static function fromInput(array $input): array
    {
        $allowed = ['title', 'customer', 'registration', 'vehicle_number', 'delivery_date', 'notes', 'checklist'];
        if (array_diff(array_keys($input), $allowed)) {
            throw new \InvalidArgumentException('Unknown document field.');
        }
        foreach ($allowed as $key) {
            if (array_key_exists($key, $input) && !is_string($input[$key])) {
                throw new \InvalidArgumentException('Document fields must be text.');
            }
        }
        $input = array_merge(array_fill_keys($allowed, ''), $input);
        $fields = new FieldValues($input);
        $title = trim($fields->get('title'));
        if ($title === '' || strlen($title) > 200) {
            throw new \InvalidArgumentException('Enter a document title of up to 200 bytes.');
        }
        foreach (['customer', 'registration', 'vehicle_number'] as $name) {
            if (strlen($fields->get($name)) > 200) {
                throw new \InvalidArgumentException('Vehicle fields may contain up to 200 bytes.');
            }
        }
        $date = $fields->get('delivery_date');
        if ($date !== '') {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date) {
                throw new \InvalidArgumentException('Enter a valid delivery date.');
            }
        }
        $rows = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $fields->get('checklist'))), static fn($s) => $s !== ''));
        if (count($rows) > 100) {
            throw new \InvalidArgumentException('A maximum of 100 checklist rows is supported.');
        }
        foreach ($rows as $row) {
            if (strlen($row) > 1000) {
                throw new \InvalidArgumentException('A checklist row may contain up to 1000 bytes.');
            }
        }
        return ['title' => $title, 'fields' => $fields, 'rows' => $rows];
    }

    public static function html(array $document): string
    {
        $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $fields = $document['fields'];
        $value = static function (string $key) use ($fields, $escape): string {
            $text = $fields->get($key);
            return nl2br($escape($text === '' ? '—' : $text), false);
        };
        $html = '<style>@page{margin:16mm 16mm 20mm 16mm;footer:html_documentfooter;}body{font-family:dejavusans;font-size:10pt;color:#293943;}h1{font-size:20pt;margin:0 0 7mm;}h2{font-size:12pt;margin:5mm 0 3mm;}table{width:100%;border-collapse:collapse;}td,th{vertical-align:top;padding:2mm;text-align:left;}th{background:#f0f0f1;} .checks td{border-bottom:0.2mm solid #dcdcde;} .fields td{padding:1.5mm 0;} .notes{line-height:1.5;}</style>';
        $html .= '<htmlpagefooter name="documentfooter"><div style="font-size:8pt;text-align:right;color:#646970;">Page {PAGENO} of {nbpg}</div></htmlpagefooter>';
        $html .= '<h1>' . $escape($document['title']) . '</h1><table><tr><td width="40%"><h2>Vehicle details</h2><table class="fields">';
        foreach (['customer'=>'Customer', 'registration'=>'Registration', 'vehicle_number'=>'Vehicle number', 'delivery_date'=>'Delivery date'] as $name=>$label) {
            $html .= '<tr><td><strong>' . $label . '</strong><br>' . $value($name) . '</td></tr>';
        }
        $html .= '</table></td><td width="60%"><h2>Notes</h2><div class="notes">' . $value('notes') . '</div></td></tr></table>';
        $html .= '<h2>Checklist</h2><table class="checks"><thead><tr><th width="8%">Done</th><th>Item</th></tr></thead><tbody>';
        foreach ($document['rows'] as $row) {
            $html .= '<tr><td>□</td><td>' . $escape($row) . '</td></tr>';
        }
        return $html . '</tbody></table>';
    }
}
