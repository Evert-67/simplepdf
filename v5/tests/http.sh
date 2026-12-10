#!/usr/bin/env bash
set -euo pipefail
site=/tmp/simplepdf-wp
base=http://127.0.0.1:8080
wp option update home "$base" --path="$site"
wp option update siteurl "$base" --path="$site"
php -S 127.0.0.1:8080 -t "$site" >/tmp/simplepdf-http.log 2>&1 &
simplepdf_http_pid=$!
trap 'kill "$simplepdf_http_pid" 2>/dev/null || true' EXIT
for attempt in {1..20}; do
  if curl -s "$base/wp-login.php" -o /dev/null; then break; fi
  sleep 0.2
done
url=$(wp eval '$f=get_option("codepug_v5_upgrade_fixture"); echo smppb_pdf_url($f["post"],$f["template"]);' --path="$site")
source=$(wp eval '$f=get_option("codepug_v5_upgrade_fixture"); echo $f["post"];' --path="$site")
template=$(wp eval '$f=get_option("codepug_v5_upgrade_fixture"); echo $f["template"];' --path="$site")
curl -fsS -D /tmp/simplepdf-headers.txt "$url" -o /tmp/simplepdf-http.pdf
python3 - <<'PY'
from pathlib import Path
assert Path('/tmp/simplepdf-http.pdf').read_bytes().startswith(b'%PDF-')
headers=Path('/tmp/simplepdf-headers.txt').read_text().lower()
assert 'content-type: application/pdf' in headers
assert 'content-disposition:' in headers
PY
wp post update "$source" --post_status=private --path="$site"
status=$(curl -s -o /tmp/simplepdf-denied.html -w '%{http_code}' "$url")
test "$status" = 403
wp post update "$source" --post_status=publish --path="$site"
curl -fsS -c /tmp/simplepdf-cookies.txt "$base/wp-login.php" -o /dev/null
curl -fsS -b /tmp/simplepdf-cookies.txt -c /tmp/simplepdf-cookies.txt --data-urlencode 'log=testadmin' --data-urlencode 'pwd=local-ci-only' --data 'wp-submit=Log+In&testcookie=1' "$base/wp-login.php" -o /dev/null
curl -fsS -b /tmp/simplepdf-cookies.txt "$base/wp-admin/admin.php?page=smppb_settings&section=style" -o /tmp/simplepdf-style.html
curl -fsS -b /tmp/simplepdf-cookies.txt "$base/wp-admin/post.php?post=$template&action=edit" -o /tmp/simplepdf-editor.html
python3 - <<'PY'
from pathlib import Path
style=Path('/tmp/simplepdf-style.html').read_text()
assert style.count('id="sp-global-css"')==1, 'Shared style form missing or duplicated'
assert 'PDF house style' in style and 'code-editors.js' in style
editor=Path('/tmp/simplepdf-editor.html').read_text()
assert 'id="sp-html-code"' in editor and 'id="sp-css-code"' in editor
assert 'code-editors.js' in editor and 'simplepdfCodeEditors' in editor and 'code-editor' in editor
assert 'grapes.min' not in editor and 'assets/studio.js' not in editor and 'id="sp-project"' not in editor
assert 'id="template_content"' not in editor, 'Old editor must be replaced'
assert 'Field templates (5.0)' not in editor and 'Checklist example' not in editor
PY
echo 'Actual HTTP PDF route, private-content denial and authenticated editor/settings pages passed'

python3 - <<'PYHTTP'
import json,urllib.parse,urllib.request,urllib.error
fixture=json.load(open('/tmp/simplepdf-browser.json'))
request=dict(fixture['request'],action='simplepdf_form_pdf')
url='http://127.0.0.1:8080/wp-admin/admin-post.php'
with urllib.request.urlopen(url,urllib.parse.urlencode(request).encode()) as response:
    data=response.read()
    assert response.headers['Content-Type'].startswith('application/pdf') and data.startswith(b'%PDF-')
    open('/tmp/simplepdf-form-http.pdf','wb').write(data)
for changes,expected in [({'nonce':'bad'},403),({'fields':'{"unknown":"value"}'},400)]:
    try:
        urllib.request.urlopen(url,urllib.parse.urlencode(dict(request,**changes)).encode())
        raise AssertionError('Invalid form request accepted')
    except urllib.error.HTTPError as error:
        assert error.code==expected,(error.code,expected)
print('Public form HTTP PDF, nonce and unknown-field rejection passed')
PYHTTP
if [ "${SIMPLEPDF_BROWSER_TESTS:-0}" = 1 ]; then
  (cd "$GITHUB_WORKSPACE/v5/browser-tests" && npm test)
fi
