from pathlib import Path
text = Path('/tmp/simplepdf-v5-test.txt').read_text()
for marker in ['CUSTOMER_UNIQUE', 'DEMO-01', 'NOTE_FIRST', 'NOTE_SECOND'] + [f'CHECK_{i:03d}' for i in range(1, 101)]:
    assert text.count(marker) == 1, (marker, text.count(marker))
assert text.count('\f') > 1, 'Expected a multipage checklist'
assert 'Page 1 of' in text, 'Missing footer'
print('All vehicle fields, notes and 100 checklist rows appear exactly once across PDF pages')

generic = Path('/tmp/simplepdf-v5-generic.txt').read_text()
for i in range(1, 101):
    assert generic.count(f'GENERIC_{i:03d}') == 1, i
assert generic.count('\f') > 1
print('Generic multiline document preserves all 100 lines across pages')

text = Path('/tmp/simplepdf-v5-starter.txt').read_text()
pages = [p for p in text.split('\f') if p.strip()]
assert len(pages)>1
for page in pages:
    assert page.count('LOGO_MARKER')==1, 'Header must repeat once per page'
    assert page.count('AUTHOR_MARKER')==1, 'Footer must repeat once per page'
assert text.count('TITLE_MARKER')==1
for i in range(1,101):
    assert text.count(f'STARTER_{i:03d}')==1
print('Approved starter: repeated header/footer, single title and all 100 content rows preserved')

on=Path('/tmp/simplepdf-number-on.txt').read_text()
off=Path('/tmp/simplepdf-number-off.txt').read_text()
assert 'Sheet 1 / 2' in on and 'Sheet 2 / 2' in on
assert 'Sheet' not in off
legacy=Path('/tmp/simplepdf-legacy.txt').read_text()
assert 'LEGACY_TITLE' in legacy and 'LEGACY_CONTENT' in legacy
print('Configurable numbering on/off and bundled legacy template render passed')
