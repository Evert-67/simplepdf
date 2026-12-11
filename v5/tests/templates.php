<?php
require __DIR__ . '/core.php';
require __DIR__ . '/../simplepdf/src/DocumentTemplate.php';
use CodePug\SimplePDF\DocumentTemplate as T;
$t = T::parse('Generic report', "contact | Contact | text\nnotes | Notes | textarea\ndate | Date | date\namount | Amount | number", "Hello {{form.contact}}\n{{form.notes}}\n{{form.date}}: {{form.amount}}");
$html = T::html($t, ['contact'=>'Zoë & Jan','notes'=>"First\nLast",'date'=>'2028-02-29','amount'=>'0']);
same(true, strpos($html,'Zoë &amp; Jan') !== false);
same(true, strpos($html,'First<br>') !== false);
same(true, strpos($html,'2028-02-29: 0') !== false);
same('', T::values($t,[])->get('contact'));
same(true, strpos(T::html(T::parse('Static','','No fields required'),[]),'No fields required') !== false);
same(false, strpos(T::html($t,['contact'=>'<img src="https://example.com">']),'<img') !== false);
same(true, strpos(T::html($t,['contact'=>'{{form.notes}}']), '{{form.notes}}') !== false);
foreach ([['date'=>'2026-02-30'], ['amount'=>'1e3'], ['contact'=>[]], ['unknown'=>'value']] as $bad) { rejects(fn()=>T::html($t,$bad)); }
foreach ([['','', 'Body'], ['x','',''], ['x','a | A | script','Body'], ['x',"a | A | text\na | Again | text",'Body'], ['x','a.b | A | text','Body'], ['x','','{{form.missing}}'], ['x','invalid','Body']] as $bad) { rejects(fn()=>T::parse(...$bad)); }
echo "$count total foundation and generic template checks passed\n";
