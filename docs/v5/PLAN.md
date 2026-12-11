> **Dev.10:** Approved letterhead is the default for new templates; WordPress CodeMirror is restored for HTML/CSS. Shared PDF styles remain separate from website controls. Next: generic form capture/named fields, central company details, configurable page numbers, and real-template visual acceptance.

> **Current dev.9 decision:** GrapesJS removed at the user's request. Use a simple HTML/CSS editor with Dompdf and one shared house style. Prior visual project metadata is retained, not executed. Earlier visual-editor descriptions below are historical. See [current guide](../../v5/README.md).

# Current decision — dev.8

Dompdf + GrapesJS, one global house style, additional CSS per template and independent project JSON are implemented in the dev.8 branch. The native WordPress list/editor/category/settings structure remains. Basic visual editing and one shared house style belong to Free; multiple named styles, reusable components and automation are proposed Pro work. See [current build and limits](../../v5/README.md).

The sections below record earlier milestones and outstanding form work; their dev.2/dev.5 descriptions are historical, not the current editor or renderer.

# SimplePDF 5 — product and architecture foundation

Status: development proposal with an executable field-binding foundation. Not a release or a completed rewrite.

## Administration structure

Dev.4 follows the 4.4 navigation: standalone SimplePDF menu, Templates, Categories, Settings. Category assignment, descriptions and page/output settings are functional. This does not yet claim parity with all legacy settings or rich HTML editing.

## Generic core requirement

The plugin remains general-purpose like 4.4.0. No vehicle fields or checklist are required by the core. The dev.3 generic template editor supports independent field schemas, plain-text binding, persistent templates and generated input forms. The old checklist remains a separate example. Public page integration, rich layout and migration remain outstanding.

## Product promise

All existing 4.4 capabilities remain available in Free. No watermark, page quota or new paywall for existing features. The initial customer-facing acceptance case is a complete delivery checklist: current vehicle values once, notes beside them, and all checklist tables below.

Free includes integrated form capture, individual named-field binding, basic template blocks and previews. The separate Form Button installation requirement remains true for 4.x; 5.x aims to absorb it. Do not activate competing legacy/new form handlers during migration.

Pro is a separate add-on extending the free core through versioned interfaces. Proposed paid value: conditional sections, repeating rows, calculations, advanced visual layouts, reusable components, premium templates, batch export, delivery integrations, updates and priority support. These are proposals, not implemented features. Pricing, billing provider, licence duration and site limits are deliberately undecided.

## Implemented in this first increment

- Namespaced PHP foundation under v5/simplepdf; no changes to 4.4 runtime files.
- Strict, bounded named-field values and one-pass plain-text placeholder binding.
- HTML-escaped text-block output: user values cannot introduce markup, shortcodes or new expressions.
- Administrator-only form under Tools with current submitted values and real PDF export.
- Standalone foundation tests and a PHP 8.0/8.3/8.4 GitHub Actions matrix.

The dev.2 increment adds an mPDF adapter, bounded checklist renderer, capability/nonce-protected POST endpoint, CodePug branding and a CI-built development ZIP. There is no public form endpoint, migration, production ZIP, visual editor, Pro implementation or licence server yet. Existing 4.4 regression checks continue independently.

## Architecture direction

1. Source adapters produce a document data object: saved WordPress content, current submitted field values, or both. Preserve their identity; never replace page content implicitly with form content.
2. A versioned block schema describes text, columns, tables, headers, footers and page breaks. New text blocks bind named values. Legacy HTML templates use a separate compatibility path.
3. Layout produces engine-specific HTML. Dompdf is the selected local PHP engine for shared hosting. GrapesJS supplies the browser editor, with HTML, template CSS and project JSON saved separately. No Chromium service is required.
4. Access checks cover source page, template and submitted configuration on every request. Nonces, signed configuration, bounds, escaping and safe asset resolution precede rendering. No arbitrary PHP, eval or unsanitized remote resources.
5. Pro registers additional blocks/integrations through narrow APIs. Feature labels in the preview are planning metadata, never authorization or licence enforcement.

Pro licence expiry should not destroy templates, hide existing data or prevent basic Free exports. Commercial entitlement should control updates/support and newly enabled premium workflows, with explicit behavior before purchase. No remote kill switch or unsolicited telemetry. Final commercial policy remains to be chosen.

## Named fields

Proposed text-block syntax: `Customer: {{ form.customer }}`. HTML input `name` identifies a field; labels do not. This increment supports strings, integers, booleans and null. Missing fields are errors; empty fields remain empty. Arrays, date formatting, checkbox labels and repeating data need explicit typed schemas in later increments.

`TextBinding::html()` escapes a complete **plain-text block**. It is not an HTML template renderer: do not feed a legacy HTML document into it. No WordPress shortcode execution may run over its output. New binding syntax is not registered with 4.4.

## Migration and compatibility gates

Before a release, run explicit migration on a copy: retain original template IDs or maintain an ID map, preserve settings, categories and page overrides, provide an export/rollback path, and never delete 4.4 data automatically. Preview and compare existing templates before switching.

Compatibility checklist (all must remain Free):

- Before/after/both/none and floating placement; selected post types; per-page overrides.
- Manual shortcode and Gutenberg PDF button; fixed template and selector; source post ID.
- Template resolution: page override, post type, global fallback.
- Labels, classes, supported widths, alignment, framework classes, colours, hover, radius, icons and sizes.
- Inline/download output, filenames and existing filename tokens.
- Templates, categories, descriptions, duplicate, validated JSON import/export and draft behavior.
- Save & Test and saved preview, real-content source selection and sample content.
- Existing content/site/page-number shortcodes and suppression of PDF controls inside PDFs.
- Read permissions, passwords, Require login, membership filter, protected previews and legacy links.
- Settings/templates retained across updates; no forced migration or data deletion on activation.

The original implementation and tests are the baseline; this checklist is not a claim that migration is implemented.

## Milestones and acceptance

1. Foundation (this increment): validation, escaping, explicit Free/Pro boundary and development overview.
2. Vertical slice: real browser fields + full checklist → one PDF; missing/empty values, multiline notes and long tables; automated tests and visual inspection. All data appears once; 40/60 layout is deliberate PDF layout, not copied Bootstrap.
3. 4.4 parity and migration: every checklist item tested; unchanged originals and a demonstrated rollback.
4. Basic editor: native blocks, test-data preview, accessible field picker and clear validation messages.
5. Pro proof: one useful paid feature through the add-on API before adding billing infrastructure.
6. Release: installable Free/Pro packages, dependency/license review, upgrade tests, English docs and examples on codepug.nl.

Website information remains ordinary editable website content. No marketing-page shortcode in the plugin.

## Historical dev.5 backend requirements

The supplied 4.4 screenshots are the UX baseline. Overview pages must not contain editing forms underneath their lists. New and edit actions navigate to independent screens. Dev.5 separates template and category screens, adds template title/category filters and 20-row pagination, and places template metadata/save controls in a sidebar. Existing template IDs and storage are retained.

This is not yet a recreation of the native 4.4 post editor: publication/trash/revisions, rich HTML/CSS editor, full shortcode reference and full legacy settings remain required before release. Do not describe the current plain-text preview as full 4.4 parity.
