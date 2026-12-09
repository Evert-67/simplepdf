> **Current dev.9 decision:** GrapesJS removed at the user's request. Use a simple HTML/CSS editor with Dompdf and one shared house style. Prior visual project metadata is retained, not executed. Earlier visual-editor descriptions below are historical. See [current guide](../../v5/README.md).

# SimplePDF 4.4.0 feature baseline and v5 parity

Verified against repository tag `v4.4.0`, not the later 4.4.2 directory. V5 status refers to dev.5. Existing 4.4 features remain Free. This is a release acceptance checklist, not a claim that the v5 preview replaces 4.4.

Sources at that tag: `includes/post-types.php`, `includes/template-manager.php`, `includes/placement.php`, `includes/presentation.php`, `includes/pdf-handler.php`, `includes/shortcodes.php`, `includes/views/settings.php`, `includes/views/readme.php`, `includes/views/code-reference.php`.

| Feature active in 4.4.0 | V5 dev.5 status / acceptance gap |
| --- | --- |
| Dedicated plugin menu; template overview and independent create/edit screens | Basic navigation present; native WordPress list/editor parity missing |
| Native template title, excerpt, author, publication/draft, trash, bulk actions and revision support | Title/description present; remaining native lifecycle missing. Registered revision support does not establish that custom HTML metadata is revisioned |
| CodeMirror HTML/CSS/shortcode editor and starter template | Missing; v5 currently supports plain-text templates only |
| Category taxonomy with name, slug, description and parent hierarchy | Flat name-only categories present; hierarchy and taxonomy metadata missing |
| Duplicate template including code, description and categories into a new draft | Basic copy present; legacy format and draft lifecycle missing |
| JSON import/export, including category hierarchy; new drafts on import | Missing |
| Save & Test saves current editor then opens real PDF in a separate tab | Missing; v5 exports already-saved plain-text templates |
| Saved-template preview and searchable source page/post or sample content | Missing |
| PDF generation from readable posts/pages/custom post types through mPDF | Engine present; WordPress content source pipeline missing |
| Automatic placement before/after/both/none and floating left/right | Missing |
| Post-type selection, hide on homepage, page-specific position/template overrides | Missing |
| Template resolution: page override, post type, global fallback | Missing |
| Manual `[print_pdf_button]`, explicit source ID, fixed template or selector | Missing |
| Gutenberg PDF button with template, label, alignment, width, icon, size and output | Missing |
| Multiple independent PDF controls, category grouping and optional descriptions | Missing |
| Button text, alignment, width and custom button/dropdown/description CSS classes | Missing |
| Theme-framework classes: Bootstrap, Tailwind, Bulma, Materialize, Foundation, UIkit | Missing; frameworks are not bundled in 4.4 |
| Optional button colours, hover colours, border, radius, sizes and bundled icons | Missing |
| Live button appearance/contrast preview | Missing |
| Open inline or download, global and per-shortcode/block override | Global v5 template-export setting present; legacy overrides missing |
| Filename patterns: `{title}`, `{id}`, `{date}`, `{site}`, `{template}` | Missing; v5 uses a fixed generic filename |
| Content/site/page-number/copyright/page-break template shortcodes | Missing from v5 plain-text template pipeline |
| Ignore selected shortcodes and suppress PDF controls during rendering | Missing from v5 source pipeline |
| Require login; check private/draft/password source access; membership hook | V5 is administrator-only; public source/access parity missing |
| Protected previews and administrator-only template code/import/export | Administrator v5 access present; legacy preview/import flows missing |
| Shortcode Reference and Read Me pages | Missing from v5 menu |
| Persist templates and settings across updates | V5 data persists independently; 4.4 migration/rollback not implemented |

## Exact template shortcode inventory in 4.4.0

`post_content`, `post_title`, `post_author`, `post_author_id`, `post_date`, `post_date_time`, `post_modified`, `post_permalink`, `post_excerpt`, `post_categories`, `post_tags`, `post_custom_field`, `post_id`, `post_status`, `post_type`, `page_number`, `copyright_year`, `pagebreak`, `site_name`, `site_url`, `site_logo`.

The website control shortcode is `print_pdf_button`. Filename tokens are a separate syntax.

## Separate add-on, not 4.4.0 core

The Form PDF Button integration visible on the user's site comes from a separately installed add-on. Do not mark browser form capture or individual named-field binding as built-in 4.4.0 features. Integrated generic forms/named fields are new v5 Free work.

## Implementation order

1. Reuse the established 4.4 template lifecycle/editor, shortcode and content-rendering paths instead of recreating an incompatible simplified backend. Preserve separate overview/new/edit pages.
2. Restore the complete settings, automatic/manual controls, block, preview and template import/export flows.
3. Integrate generic named fields/forms without restricting the core to the checklist example.
4. Test data migration/rollback, exact source permissions, legacy template output, admin UX and clean/upgraded installation before release.

Keep the original runtime usable. A navigation fix or successful isolated render test does not constitute 4.4 feature parity.

## Dev.6 implementation update

The earlier table describes dev.5 only. Dev.6 packages the existing maintained 4.4 runtime unchanged alongside the v5 extension. Native template editor/lifecycle/taxonomy, settings, preview, import/export, content sources, controls, block, shortcodes and reference pages are consequently available through that runtime. Shared template IDs and options are reused, with no format migration. CI verifies takeover and rollback using persisted fixtures. This is code reuse, not a claim that every individual feature has a new exhaustive end-to-end test. Generic v5 field templates remain an experimental separate submenu; integration with native HTML templates and public form capture is pending.

## Dev.7 administration update

Removed the checklist example and the three experimental field submenus and their POST handlers. Only the established native administration is exposed. Previously stored experimental data is retained; named-field/public-form integration remains pending. The existing WordPress integration checks now verify that retired handlers are absent.


## Dev.8 renderer and editor update

The shared runtime now delegates v5 PDF generation to bundled Dompdf, with no mPDF dependency in the v5 package. GrapesJS replaces the code-only editor; existing templates remain in code mode until explicitly converted. One global house style, per-template CSS, project JSON, duplicate/import/export and metadata revisions are implemented as Free functionality. Native administration, content controls and access checks are reused. Basic legacy layout tags are adapted at render time; complex mPDF layouts and pixel parity are not guaranteed. Public form capture remains pending. See the [dev.8 guide](../../v5/README.md).
