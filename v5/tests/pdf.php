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
    $starter = file_get_contents(__DIR__ . '/../simplepdf/includes/templates/default-template.txt');
    $css = file_get_contents(__DIR__ . '/../simplepdf/includes/templates/default-template.css');
    $content = implode('', array_map(fn($i)=>'<p>STARTER_' . sprintf('%03d', $i) . ' Document body line.</p>', range(1,100)));
    $starter = str_replace(['[site_logo width="180" height="100"]','[site_name]','[site_url]','[post_title]','[post_content]','[copyright_year]','[post_author]','[page_number]'], ['LOGO_MARKER','BRAND_MARKER','example.test','TITLE_MARKER',$content,'2026','AUTHOR_MARKER','{PAGENO} of {nbpg}'], $starter);
    file_put_contents('/tmp/simplepdf-v5-starter.pdf', $engine->render('<html><head><style>'.$css.'</style></head><body>'.$starter.'</body></html>', 'Starter layout'));
    echo "Real Dompdf export and cleanup passed\n";
} finally { rmdir($root); }
