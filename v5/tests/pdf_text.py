from pathlib import Path
text = Path('/tmp/simplepdf-v5-test.txt').read_text()
for marker in ['CUSTOMER_UNIQUE', 'DEMO-01', 'NOTE_FIRST', 'NOTE_SECOND'] + [f'CHECK_{i:03d}' for i in range(1, 101)]:
    assert text.count(marker) == 1, (marker, text.count(marker))
assert text.count('\f') > 1, 'Expected a multipage checklist'
assert 'Page 1 of' in text, 'Missing footer'
print('All vehicle fields, notes and 100 checklist rows appear exactly once across PDF pages')
