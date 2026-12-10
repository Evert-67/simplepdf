# CodePug SimplePDF 5.0.0-dev.11

GrapesJS and its bundled icon library have been removed at the user's request. The native template editing page now contains two straightforward fields: HTML/WordPress shortcodes and additional template CSS. No visual builder or conversion prompts are loaded. WordPress CodeMirror provides syntax colours, line numbers and indentation for HTML, template CSS and the shared PDF style. Plain textareas remain available when syntax highlighting is disabled in the user profile.

Dompdf remains the local PDF engine. One global house style remains under Settings → Shared house style. Template CSS follows the shared CSS. Save & Test PDF, template categories, duplication, import/export and revisions remain available.

Existing HTML and CSS are not converted or deleted. Old GrapesJS project metadata is retained internally and in template exports/revisions for preservation; it is no longer shown or executed. Saving uses code mode and preserves that archived metadata. The rendered PDF uses the saved HTML and CSS.

## Installation

Download the codepug-simplepdf-5.0.0-dev.11 artifact from the successful SimplePDF tests workflow. Extract the outer GitHub archive once and install the enclosed plugin ZIP on a test copy. This updates the previous codepug-simplepdf-v5 package. Deactivate the older 4.4 plugin without deleting it so v5 can own the runtime.

Requires PHP 8.0+, DOM and mbstring. GD supports additional raster image handling. No Node.js, Composer, browser service or remote PDF service is required on the host. Large documents remain subject to hosting resource limits.

Review old mPDF-specific layouts with Save & Test: basic headers, footers and page breaks are adapted, but named/first-page variants can differ. Supported layout uses blocks and tables, not flex/grid. Remote stylesheets/fonts are not loaded. PNG/JPEG/GIF uploads and bounded safe remote image requests are supported. Template PHP/JavaScript is not executed.

## Build and verification

Run composer install --working-dir=v5/simplepdf --no-dev, then python3 v5/scripts/build.py /tmp/new-build-directory. There is no npm editor build.

CI checks PHP 8.0/8.3/8.4, real Dompdf output and multipage text, WordPress installation, metadata retention through simple-editor saves, duplicate/import/revisions, access checks, actual HTTP PDF downloads and authenticated editor/settings pages. Packaging and HTTP checks verify that GrapesJS is absent.

This is a development preview. Generic public form capture is available for explicitly configured HTML form fields. The base editor, shared style and per-template CSS remain Free. Multiple brands, reusable components and automation remain proposed Pro work. The separate CodePug sales/licensing module is deferred.


## Dev.10 changes

New templates are seeded with the approved A4 letterhead: repeated logo/address header, a single document title, body content and repeated author/copyright footer. Body text is 10pt, title 14pt, margins 50mm/20mm/30mm. HTML and CSS are stored separately. New templates use central company details and a PDF-specific logo, with WordPress site name/URL/logo as fallbacks. Existing templates and supplied metadata are never overwritten. Legacy JSON imports do not inherit starter CSS.

Settings distinguish Buttons & PDF output from PDF house style. Shared styles affect PDF documents, not website controls. Template rules follow shared CSS; ordinary specificity and inline styles still apply. The starter contains explicit typography, so remove or adjust those rules to inherit shared fonts/colours. No site-wide CSS is seeded automatically.

Next priority: visual acceptance of the actual existing 4.4 templates on the target website. Pro features and the separate CodePug payment/licensing service remain deferred.

## Dev.11 changes

* Corrected the house-style preview CSS that unintentionally added padding to CodeMirror code lines. Explicit line-height keeps the gutter aligned. Fragment linting is disabled because WordPress shortcodes are valid template content.
* Settings tabs: Buttons & PDF output, PDF house style, Company details, Page numbers, Template check. Company details are shared; a PNG/JPEG/GIF logo can be selected from Media Library. Shortcodes: `[pdf_company_details]`, `[pdf_company_logo width="180" height="100"]`, `[pdf_company field="phone"]`.
* Page numbers: automatic via `[page_number]`, always on, or off; top/bottom; left/centre/right; text with `{page}` and `{pages}`; edge offset and font size. Keep the chosen position inside the template margins. This setting draws numbers on the PDF canvas, independent of the placeholder's HTML position.
* Each template has optional form-field definitions: `customer | Customer | text`, one per line. Types: text, textarea, number, date, checkbox, list. Enable form export and place `[form_field name="customer"]` in template text, or `[form_fields]` for a table. Place `[simplepdf_form_button template="123" form="your-form-id"]` next to an existing HTML form. The input `name` must match the configured field. Lists also accept `name[]`. Numeric fields use a dot decimal separator; dates use YYYY-MM-DD. Checkboxes render Yes/No.
* The form button downloads a PDF of current entered values without submitting the original form or storing an entry. It validates the HTML form first. File/password fields, nested/repeated records and third-party form-plugin adapters are not included. Configured field names must begin with a letter and contain only letters, digits or underscores. Use form placeholders in text content, not attributes/styles. PDF source/login/password permissions still apply. The POST endpoint enforces a nonce, enabled published template, field allowlist, type/size limits and text escaping. Exclude pages with form PDF buttons from long-lived full-page caches so nonces remain fresh.
* Form definitions travel with template revisions, duplication and JSON exports. Site-wide company/style/numbering options are intentionally not included in template exports.
* Template check is read-only and paginated. It identifies known legacy mPDF/CSS issues and links to the separate editor with Save & Test PDF. A clean static check is not visual certification. The bundled 4.4 template and multipage starter are rendered in CI; the site's private saved templates still need individual visual review.

All dev.11 additions belong to Free. They do not require a separate PDF server or visual editor. CI includes browser checks of CodeMirror gutter positions, HTML/CSS persistence, and current form values in a real downloaded PDF, alongside PHP 8.0/8.3/8.4 regression tests.
