# CodePug SimplePDF 5.0.0-dev.7

This package restores the working 4.4 administration and PDF runtime. It is assembled from the maintained `simple-mpdf-print-button` source and the v5 extension, rather than a second rewritten implementation.

## Install on a test site

Download the `codepug-simplepdf-5.0.0-dev.7` artifact from the successful **SimplePDF tests** workflow, unpack the outer artifact ZIP once, and upload the enclosed plugin ZIP. It upgrades the previous `codepug-simplepdf-v5` preview directory.

If 4.4 is active, it continues to own the shared runtime. Deactivate 4.4 (do not delete it) to test v5's bundled runtime. V5 then uses the same WordPress template IDs, HTML metadata, category taxonomy, settings and existing shortcodes. There is no destructive migration or automatic activation/deactivation of other plugins. Reactivating 4.4 and deactivating v5 rolls back the runtime without rewriting data. Do this on a test copy first.

## Main administration

The existing **Simple PDF Print** menu provides the native template list, separate post editor with HTML/CSS/shortcodes, categories, full legacy settings, Shortcode Reference and Read Me. Existing duplicate/import/export, Save & Test, page/post sources, automatic and shortcode controls, Gutenberg block, styling and access checks use the maintained 4.4 implementation.

Dev.7 removes **Checklist example**, **Field templates (5.0)**, **Field categories** and **Field PDF settings**, together with their experimental POST handlers. The plugin now exposes only the established native administration. Earlier experimental field data is retained without migration or deletion; the field classes remain development code covered by isolated tests. Field integration into native HTML templates and public form capture are not finished.

## Packaging and validation

Install locked dependencies in `v5/simplepdf`, then run `python3 v5/scripts/build.py /tmp/new-build-directory`. The script copies existing runtime assets, removes the legacy plugin entry header and overlays the v5 extension. The result has one plugin entry point and one dependency tree.

CI installs the actual ZIP in WordPress on PHP 8.0, 8.3 and 8.4; verifies coexistence, native data retention, bundled runtime takeover, actual HTML PDF rendering and rollback; runs the generic preview tests and existing legacy regressions. Visual browser acceptance and a broader production release review remain outstanding. This is a development package, not the final 5.0 release.
