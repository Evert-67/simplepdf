<?php
require __DIR__ . '/core.php';
require __DIR__ . '/../simplepdf/src/ChecklistDocument.php';
require __DIR__ . '/../simplepdf/src/PreviewRequest.php';
use CodePug\SimplePDF\ChecklistDocument as Document;
use CodePug\SimplePDF\PreviewRequest as Request;
$allowed = true;
function current_user_can($cap) { global $allowed; return $allowed && $cap === 'manage_options'; }
function wp_verify_nonce($nonce, $action) { return $nonce === 'valid' && $action === 'codepug_simplepdf_preview'; }
function denied(callable $fn): void {
    global $count;
    try { $fn(); } catch (RuntimeException $e) { $count++; return; }
    throw new RuntimeException('Expected access rejection');
}
$input = ['title'=>'Delivery', 'customer'=>'Unique customer', 'notes'=>"First line\nSecond line", 'checklist'=>"One\r\nTwo\rThree\n\n"];
$d = Document::fromInput($input);
same(['One','Two','Three'], $d['rows']);
$html = Document::html($d);
same(1, substr_count($html, 'Unique customer'));
same(true, strpos($html, 'First line<br>') !== false);
same(true, strpos($html, 'Second line') !== false);
same(1, substr_count($html, '<td>Three</td>'));
$evil = Document::html(Document::fromInput(['title'=>'<img src="https://example.com">', 'notes'=>'<script>bad</script>']));
same(false, strpos($evil, '<img') !== false);
same(false, strpos($evil, '<script>') !== false);
foreach ([[], ['title'=>' '], ['title'=>null], ['title'=>[]], ['title'=>'x','extra'=>'x'], ['title'=>'x','delivery_date'=>'2026-02-30'], ['title'=>'x','customer'=>str_repeat('x',201)], ['title'=>'x','checklist'=>str_repeat("row\n",101)], ['title'=>'x','checklist'=>str_repeat('x',1001)]] as $bad) {
    rejects(fn()=>Document::fromInput($bad));
}
same('2028-02-29', Document::fromInput(['title'=>'x','delivery_date'=>'2028-02-29'])['fields']->get('delivery_date'));
same(100, count(Document::fromInput(['title'=>'x','checklist'=>str_repeat("row\n",100)])['rows']));
same('Delivery', Request::document(['_wpnonce'=>'valid','document'=>$input])['title']);
foreach (['invalid', [], null] as $nonce) { denied(fn()=>Request::document(['_wpnonce'=>$nonce,'document'=>$input])); }
rejects(fn()=>Request::document(['_wpnonce'=>'valid']));
$allowed = false;
denied(fn()=>Request::document(['_wpnonce'=>'valid','document'=>$input]));
echo "$count total foundation and checklist checks passed\n";
