# CodePug SimplePDF 5 development preview

Version 5.0.0-dev.2 adds an administrator form that downloads a real PDF: vehicle details on the left (40%), multiline notes on the right (60%), then the complete checklist, with repeating table headings and page numbers.

## Try it

Download the development ZIP artifact from the successful **SimplePDF 5 foundation** GitHub Actions run. Install it on a disposable WordPress site and activate **CodePug SimplePDF 5 Development Preview**. Open **Tools → CodePug SimplePDF 5**, enter current values, and download the test PDF. Checklist text accepts one item per line, up to 100. The boxes are printable blank boxes; interactive completion status is not implemented.

The package uses a separate `codepug-simplepdf-v5` directory. Do not overwrite the existing 4.4 directory. This preview does not migrate or save data. Deactivate/delete it to remove the preview; 4.4 settings and templates remain untouched. This is not a production replacement.

For source installation, run `composer install --working-dir=v5/simplepdf --no-dev`, then copy that directory to `wp-content/plugins/codepug-simplepdf-v5`. PHP 8.0+, mbstring, gd and a writable private system temporary directory are required. The locked mPDF dependencies match the existing plugin. Temporary render files are isolated per request and removed afterwards.

## Verification

Run `php v5/tests/checklist.php`, then `php v5/tests/pdf.php`. The first includes the foundation tests and checks validation, escaping, nonce and capability rejection. The second renders an actual 100-row document and verifies temporary cleanup. Run `pdftotext -layout /tmp/simplepdf-v5-test.pdf /tmp/simplepdf-v5-test.txt` and `python3 v5/tests/pdf_text.py` to verify every value appears once across multiple pages. CI runs PHP 8.0, 8.3 and 8.4 and creates a test ZIP only after successful checks.

## Remaining work

Public page forms, saved templates/editor, legacy compatibility/migration and Pro are not implemented. All 4.4 capabilities remain Free; advanced layouts and automation are planned for a separate Pro extension. No billing or licensing system is implemented. See [the plan](../docs/v5/PLAN.md).
