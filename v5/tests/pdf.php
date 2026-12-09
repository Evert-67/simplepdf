<?php
foreach (['FieldValues','TextBinding','DocumentTemplate','ChecklistDocument','PdfEngine','DompdfEngine'] as $class) {
    require __DIR__ . '/../simplepdf/src/' . $class . '.php';
}
use CodePug\SimplePDF\ChecklistDocument;
use CodePug\SimplePDF\DompdfEngine;
$root = sys_get_temp_dir() . '/simplepdf-test-' . bin2hex(random_bytes(8));
mkdir($root, 0700);
try {
    $doc = ChecklistDocument::fromInput(['title'=>'Delivery verification', 'customer'=>'CUSTOMER_UNIQUE', 'registration'=>'DEMO-01', 'notes'=>"NOTE_FIRST\nNOTE_SECOND", 'checklist'=>implode("\n", array_map(fn($i)=>sprintf('CHECK_%03d Inspect vehicle condition and record findings.', $i), range(1,100)))]);
    $engine = new DompdfEngine(__DIR__ . '/../simplepdf/vendor/autoload.php', $root);
    $pdf = $engine->render(ChecklistDocument::html($doc), $doc['title']);
    if (substr($pdf,0,5) !== '%PDF-') { throw new RuntimeException('Invalid PDF'); }
    file_put_contents('/tmp/simplepdf-v5-test.pdf', $pdf);
    if (count(scandir($root)) !== 2) { throw new RuntimeException('Temporary files leaked'); }
    $template = \CodePug\SimplePDF\DocumentTemplate::parse('Generic long report', 'notes | Notes | textarea', '{{form.notes}}');
    $notes = implode("\n", array_map(fn($i)=>sprintf('GENERIC_%03d Long paragraph of arbitrary document content.', $i), range(1,100)));
    file_put_contents('/tmp/simplepdf-v5-generic.pdf', $engine->render(\CodePug\SimplePDF\DocumentTemplate::html($template, ['notes'=>$notes]), $template['title']));
    echo "Real Dompdf export and cleanup passed\n";
} finally { rmdir($root); }
