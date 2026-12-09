"""Assemble v5 from the maintained legacy runtime and the v5 extension, without forks."""
from pathlib import Path
import shutil, sys, zipfile
root = Path(__file__).resolve().parents[2]
out = Path(sys.argv[1]).resolve()
package = out / 'codepug-simplepdf-v5'
if package.exists():
    raise SystemExit('Build destination already exists; choose an empty directory.')
package.mkdir(parents=True)
legacy = root / 'simple-mpdf-print-button'
preview = root / 'v5/simplepdf'
for name in ['includes', 'assets', 'img']:
    shutil.copytree(legacy/name, package/name)
for name in ['generate-pdf.php','uninstall.php']:
    shutil.copy2(legacy/name, package/name)
bootstrap = (legacy/'simple-mpdf-print-button.php').read_text()
# This is an included runtime, not a second WordPress plugin entry point.
bootstrap = bootstrap[bootstrap.index("if ( ! defined( 'ABSPATH' )") :]
(package/'legacy-bootstrap.php').write_text('<?php\n' + bootstrap)
shutil.copytree(preview, package, dirs_exist_ok=True)
# Both source trees have admin.css; preserve the native editor styling.
(package/'assets/admin.css').write_text((legacy/'assets/admin.css').read_text() + '\n' + (preview/'assets/admin.css').read_text())
if not (package/'vendor/autoload.php').exists():
    raise SystemExit('Install locked dependencies in v5/simplepdf before packaging.')
editor = root/'v5/editor/node_modules/grapesjs'
if not (editor/'dist/grapes.min.js').exists():
    raise SystemExit('Run npm ci in v5/editor before packaging.')
(package/'assets/grapesjs').mkdir()
for src, dst in [('dist/grapes.min.js','grapes.min.js'),('dist/css/grapes.min.css','grapes.min.css'),('LICENSE','LICENSE')]:
    shutil.copy2(editor/src, package/'assets/grapesjs'/dst)
icons = root/'v5/editor/node_modules/font-awesome'
for name in ['css','fonts']:
    shutil.copytree(icons/name, package/'assets/font-awesome'/name)
shutil.copy2(icons/'README.md', package/'assets/font-awesome/README.md')
for name in ['composer.json','composer.lock']:
    (package/name).unlink(missing_ok=True)
assert not (package/'mpdf').exists()
assert not (package/'simple-mpdf-print-button.php').exists()
archive = out/'codepug-simplepdf-5.0.0-dev.8.zip'
with zipfile.ZipFile(archive,'w',zipfile.ZIP_DEFLATED) as z:
    for path in sorted(package.rglob('*')):
        if path.is_file(): z.write(path, path.relative_to(out))
print(archive)
