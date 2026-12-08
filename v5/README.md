# SimplePDF 5 development preview

This is the first development foundation, not a production replacement for 4.4.

See [product and architecture plan](../docs/v5/PLAN.md).

## Try the foundation

Run `php v5/tests/core.php` from the repository root (PHP 8.0+).

For the administrator overview on a disposable WordPress site, copy `v5/simplepdf` to `wp-content/plugins/simplepdf`, activate **SimplePDF 5 Development Preview**, and open **Tools → SimplePDF 5 Preview**. It shows a named-field example and the proposed Free/Pro boundary. It has no export endpoint and performs no database migration. Do not install this on production.

Version 4.4 remains in its existing directory. The v5 plugin uses its own namespace, menu and bootstrap. Existing PDF/button shortcodes remain owned by 4.4.

## Free and Pro

All 4.4 features stay Free. Basic integrated forms and individual fields are planned for Free. Pro will be a separate extension for advanced workflows; no payment or licence system has been implemented. Product metadata is not an entitlement check.

## First code slice

`FieldValues` validates bounded named values. `TextBinding` substitutes plain-text blocks in a single pass and offers escaped HTML output. It does not evaluate HTML templates, PHP or WordPress shortcodes. The new syntax is only usable through this development API until the editor and export pipeline are implemented.
