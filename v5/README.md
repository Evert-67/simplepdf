# CodePug SimplePDF 5.0.0-dev.8

Dompdf 3.1.6 and GrapesJS 0.23.9 now power the development preview. Both ship inside the installable ZIP. No Node.js, Composer, Chromium, command-line access, remote PDF service or CDN is needed on the WordPress host. PHP 8.0+ with DOM and mbstring is required; GD supports additional raster image handling. Hosting memory/time limits still apply to large documents.

## Install on a test site

Download the `codepug-simplepdf-5.0.0-dev.8` artifact from the successful **SimplePDF tests** workflow, unpack the outer artifact ZIP once, and upload the enclosed plugin ZIP. It upgrades the previous `codepug-simplepdf-v5` preview directory.

Deactivate 4.4 without deleting it to enable the new renderer and editor. If both plugins are active, 4.4 still owns the runtime and a notice explains this. V5 ships no mPDF library. Existing template IDs, source, categories, shortcodes and settings are reused, without rewriting stored templates on activation.

Switching back to 4.4 retains the original data. New visual project data and separate CSS remain stored, but 4.4 does not understand these new fields; rollback is not an equivalent rendering of newly edited v5 designs.

## Editor and administration

The existing **Simple PDF Print** menu contains the native template list, separate template editor, categories, settings, Shortcode Reference and Read Me. No checklist or field experiment menus return.

New templates open in Visual. Existing templates open in HTML and are converted only when the administrator chooses Visual. The editor supports text, headings, raster images through the Media Library, table-based columns, tables, page breaks and WordPress content shortcodes. Template CSS is separate from HTML; GrapesJS project JSON is saved independently for reopening the design. Editing HTML/CSS directly switches to code mode and discards stale project JSON; opening Visual rebuilds it after confirmation. The first edited source is retained in `_simplepdf_original_code`.

One shared house style lives under **Settings → Shared house style**. It applies before template CSS. It is not baked into each visual project, so changing it updates all templates. Normal CSS specificity still applies: an inline style or a more specific selector can override a general rule.

Save & Test uses the actual PDF renderer. The editor canvas is not a paginated PDF preview. Browser layout and PDF pagination can differ. Supported document layouts use blocks and tables, not flex/grid. Keep individual table rows small enough to fit on a page.

Template duplication, JSON import/export and revisions include the new HTML/CSS/project/mode fields. Metadata-only saves also create revisions. The shared house style is a site setting and is not included in template bundles. Existing controls, access checks, source selection, button styling and filename settings remain available.

## Compatibility limits in this preview

- Basic mPDF headers/footers and page-break tags are adapted at render time. Named/first-page variants require review; page numbers use the bottom of every page. Original template source remains unchanged. This is not a claim of pixel-identical migration.
- PNG/JPEG/GIF images are embedded through WordPress, including local uploads on private intranets. Remote images use safe HTTP requests with size/time limits. Remote stylesheets/fonts and arbitrary file paths are not loaded by Dompdf. Use bundled fonts and inline/template CSS. Missing or unsupported images do not block text export.
- Template PHP and JavaScript are not executed. The visual editor does not preview live WordPress shortcode values; Save & Test does.
- The earlier field classes remain isolated development code. Native form capture and advanced data binding are not completed by this change.

## Free and Pro direction

| Feature | Edition | Status |
| --- | --- | --- |
| Dompdf output and existing buttons/shortcodes | Free | Implemented in dev.8 |
| Basic GrapesJS visual editor, HTML and CSS modes | Free | Implemented in dev.8 |
| One shared house style + template CSS | Free | Implemented in dev.8 |
| Saved visual designs, template copy/import/export and revisions | Free | Implemented in dev.8 |
| Multiple named house styles/brands | Pro | Proposed |
| Reusable component library and premium template packs | Pro | Proposed |
| Conditions, repeated data and calculations | Pro | Proposed |
| Batch exports and delivery automation | Pro | Proposed |

Pro entries are product planning, not hidden implemented functionality or licence enforcement.

## Build and verification

Run `composer install --working-dir=v5/simplepdf --no-dev` and `npm ci --prefix v5/editor --ignore-scripts`, then `python3 v5/scripts/build.py /tmp/new-build-directory`. These are developer build steps, not hosting requirements.

CI installs the actual ZIP into WordPress and exercises PHP 8.0, 8.3 and 8.4: retained data and rollback, Dompdf output, metadata persistence/revisions, import/copy, access checks, local image embedding, and PDF text across pages. Chromium tests exercise the real GrapesJS editor save/reopen, shared/local CSS and code fallback. This remains a development build; verify real templates on a staging copy before production use.
