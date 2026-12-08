# CodePug SimplePDF 5 — generic development preview

Version 5.0.0-dev.4 restores a standalone **SimplePDF 5** menu with **Templates**, **Categories** and **Settings**. Open **SimplePDF 5 → Templates** to create, edit, copy or delete templates. Define any fields using one line per field: `name | Label | type`. Supported types are text, textarea, date and number. Insert values in the template with `{{ form.name }}`. Templates without fields work too. Save, fill in the generated form, then download a PDF.

This is a basic plain-text editor, not the finished visual/HTML editor. It supports paragraphs and multiline fields; it does not yet support HTML, legacy shortcodes, public page forms, page-content sources or migration. The vehicle checklist is a separate **SimplePDF 5 → Checklist example** page, not the generic document model.

Templates persist in a separate v5 WordPress option. Submitted field values are not stored. Only administrators can manage or export preview templates. Deactivation retains templates. Deletion in the template editor permanently removes the selected v5 template. Existing 4.4 data remains untouched.

## Familiar administration

Templates have a table overview, category assignment and description. Categories can be created, renamed and deleted; deleting a category keeps its templates as uncategorised. Settings control A4/A5/Letter, portrait/landscape and inline/download output for generic template exports. The separate checklist example retains its fixed demonstration layout.

Updating from dev.3 retains templates and defaults missing category/description metadata to empty. Legacy 4.4 runtime and settings are untouched. Full legacy button/source settings and template migration are still pending; the settings screen explicitly identifies that gap.

## Try it

Download the development ZIP artifact from the successful **SimplePDF 5 foundation** GitHub Actions run. Install it on a disposable WordPress site and activate **CodePug SimplePDF 5 Development Preview**. Open **SimplePDF 5 → Checklist example** for the earlier checklist demo. Use **SimplePDF 5 → Templates** for the generic editor. Checklist text accepts one item per line, up to 100. The boxes are printable blank boxes; interactive completion status is not implemented.

The package uses a separate `codepug-simplepdf-v5` directory. Do not overwrite the existing 4.4 directory. This preview saves v5 templates, but does not migrate legacy data or store submissions. Deactivate/delete it to remove the preview; 4.4 settings and templates remain untouched. This is not a production replacement.

For source installation, run `composer install --working-dir=v5/simplepdf --no-dev`, then copy that directory to `wp-content/plugins/codepug-simplepdf-v5`. PHP 8.0+, mbstring, gd and a writable private system temporary directory are required. The locked mPDF dependencies match the existing plugin. Temporary render files are isolated per request and removed afterwards.

## Verification

Run `php v5/tests/checklist.php`, then `php v5/tests/pdf.php`. The first includes the foundation tests and checks validation, escaping, nonce and capability rejection. The second renders an actual 100-row document and verifies temporary cleanup. Run `pdftotext -layout /tmp/simplepdf-v5-test.pdf /tmp/simplepdf-v5-test.txt` and `python3 v5/tests/pdf_text.py` to verify every value appears once across multiple pages. CI runs PHP 8.0, 8.3 and 8.4 and creates a test ZIP only after successful checks.

## Remaining work

Public page forms, visual layout editor, legacy compatibility/migration and Pro are not implemented. All 4.4 capabilities remain Free; advanced layouts and automation are planned for a separate Pro extension. No billing or licensing system is implemented. See [the plan](../docs/v5/PLAN.md).

## Dev.5 navigation correction

Templates opens only an overview (20 rows per page, title search and category filter). Add new template and clicking a title open separate new/edit screens. Template metadata and save actions sit beside the editor. Categories likewise use separate overview/new/edit screens. Existing stored templates are preserved. These screens still use the basic plain-text v5 engine; the 4.4 HTML/CSS editor and full legacy workflows are not yet ported.
