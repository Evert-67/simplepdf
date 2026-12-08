<?php
require __DIR__ . '/../simplepdf/src/FieldValues.php';
require __DIR__ . '/../simplepdf/src/TextBinding.php';
require __DIR__ . '/../simplepdf/src/Features.php';
use CodePug\SimplePDF\FieldValues;
use CodePug\SimplePDF\TextBinding;
$count = 0;
function same($expected, $actual): void {
    global $count;
    if ($expected !== $actual) { throw new RuntimeException('Unexpected result: ' . var_export($actual, true)); }
    $count++;
}
function rejects(callable $fn): void {
    global $count;
    try { $fn(); } catch (InvalidArgumentException $e) { $count++; return; }
    throw new RuntimeException('Expected validation failure.');
}
$f = new FieldValues(['name'=>'Zoë & Jan', 'notes'=>"Line one\nLine two", 'zero'=>0, 'empty'=>null, 'checked'=>false]);
same('Zoë & Jan / 0', TextBinding::render('{{ form.name }} / {{form.zero}}', $f));
same("Line one\nLine two", $f->get('notes'));
same('', $f->get('empty'));
same('No', $f->get('checked'));
same('Zoë &amp; Jan', TextBinding::html('{{form.name}}', $f));
same('&lt;script&gt;alert(1)&lt;/script&gt;', TextBinding::html('{{form.value}}', new FieldValues(['value'=>'<script>alert(1)</script>'])));
same('&lt;b&gt;Zoë &amp; Jan&lt;/b&gt;', TextBinding::html('<b>{{form.name}}</b>', $f));
same('{{ form.secret }} [post_content]', TextBinding::render('{{form.value}}', new FieldValues(['value'=>'{{ form.secret }} [post_content]'])));
rejects(fn()=>TextBinding::render('{{form.missing}}', $f));
rejects(fn()=>TextBinding::render('{{ post.content }}', $f));
rejects(fn()=>TextBinding::render('{{ form.name', $f));
rejects(fn()=>new FieldValues(['a'=>['nested']]));
rejects(fn()=>new FieldValues(['a.b'=>'invalid name']));
rejects(fn()=>new FieldValues(['value'=>"bad\xFF"]));
rejects(fn()=>new FieldValues(['value'=>"bad\0"]));
rejects(fn()=>new FieldValues(['value'=>str_repeat('x',20001)]));
rejects(fn()=>new FieldValues(array_fill_keys(array_map(fn($n)=>'field'.$n, range(1,201)),'')));
rejects(fn()=>new FieldValues(array_fill_keys(array_map(fn($n)=>'field'.$n, range(1,11)),str_repeat('x',20000))));
rejects(fn()=>TextBinding::render(str_repeat('x',100001), $f));
same('Free', \CodePug\SimplePDF\Features::all()['legacy']['edition']);
echo "$count foundation checks passed\n";
