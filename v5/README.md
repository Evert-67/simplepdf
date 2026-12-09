# CodePug SimplePDF 5.0.0-dev.9

GrapesJS and its bundled icon library have been removed at the user's request. The native template editing page now contains two straightforward fields: HTML/WordPress shortcodes and additional template CSS. No visual builder, conversion prompts or editor JavaScript is loaded.

Dompdf remains the local PDF engine. One global house style remains under Settings → Shared house style. Template CSS follows the shared CSS. Save & Test PDF, template categories, duplication, import/export and revisions remain available.

Existing HTML and CSS are not converted or deleted. Old GrapesJS project metadata is retained internally and in template exports/revisions for preservation; it is no longer shown or executed. Saving uses code mode and preserves that archived metadata. The rendered PDF uses the saved HTML and CSS.

## Installation

Download the codepug-simplepdf-5.0.0-dev.9 artifact from the successful SimplePDF tests workflow. Extract the outer GitHub archive once and install the enclosed plugin ZIP on a test copy. This updates the previous codepug-simplepdf-v5 package. Deactivate the older 4.4 plugin without deleting it so v5 can own the runtime.

Requires PHP 8.0+, DOM and mbstring. GD supports additional raster image handling. No Node.js, Composer, browser service or remote PDF service is required on the host. Large documents remain subject to hosting resource limits.

Review old mPDF-specific layouts with Save & Test: basic headers, footers and page breaks are adapted, but named/first-page variants can differ. Supported layout uses blocks and tables, not flex/grid. Remote stylesheets/fonts are not loaded. PNG/JPEG/GIF uploads and bounded safe remote image requests are supported. Template PHP/JavaScript is not executed.

## Build and verification

Run composer install --working-dir=v5/simplepdf --no-dev, then python3 v5/scripts/build.py /tmp/new-build-directory. There is no npm editor build.

CI checks PHP 8.0/8.3/8.4, real Dompdf output and multipage text, WordPress installation, metadata retention through simple-editor saves, duplicate/import/revisions, access checks, actual HTTP PDF downloads and authenticated editor/settings pages. Packaging and HTTP checks verify that GrapesJS is absent.

This is a development preview. Public form integration remains unfinished. The base editor, shared style and per-template CSS remain Free. Multiple brands, reusable components and automation remain proposed Pro work. The separate CodePug sales/licensing module is deferred.
