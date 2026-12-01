---
name: html-theme-assembly
description: Contract for assembling the final WordPress theme in the HTML→ACF pipeline — scaffold files, asset enqueues, wp-compat.css shim, native menus/walkers, and the machine-readable seed layer (pages-manifest.json + seed/content/*.json that html-deployer reads to deploy over the DEV Connect bridge). No zip, no self-installer — the bridge is the only install path. Used by the html-theme-assembler agent.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Theme Assembly Contract

The deliverable is a theme directory plus a machine-readable seed layer that `html-deployer`
deploys piece-by-piece over the DEV Connect bridge — either the whole site (new-theme mode)
or a SUBSET of pages imported into an existing theme. There is no zip and no self-installing
runner; the bridge is the only install path. "Valid PHP" is a precondition, not the
deliverable.

## Scaffold (all required)

`style.css` (theme header only — real CSS is the enqueued source stylesheet), `functions.php`,
`header.php`, `footer.php`, `index.php`, `404.php`, `search.php`, `page-flexible.php`
(`Template Name: Flexible Page`, the `have_rows('sections')` loop), `inc/post-types.php`,
`inc/template-helpers.php`, `acf-json/` (from html-acf-builder),
`template-parts/sections/` (from html-php-writer), `assets/` (source css/js/fonts copied
verbatim), `assets/css/wp-compat.css`, `seed/images/` + `seed/media-manifest.json`,
`seed/pages-manifest.json` + `seed/content/*.json` (the bridge-deploy seed layer, below).

- `header.php`: keep the source `<html class="no-js">`, skip link, and body classes;
  `wp_head()` before `</head>`.
- `functions.php`: `acf/settings/save_json` + `load_json` hooks; enqueue source CSS then
  `wp-compat.css` AFTER it; enqueue JS with the same load strategy as the source (`defer` etc.);
  font preconnects; register menu locations; require `inc/*.php`; dependency gates (below).
  **Enqueue versions MUST be `filemtime()`-based** (`wp_enqueue_style('x', $url, [],
  filemtime($path))`) — never a static string. Static versions let browsers serve stale CSS
  after a bridge push; in a real run this cost two full QA iterations chasing a phantom
  regression before the cause was found.
  **If the plan defines an options page, register it here**: `acf_add_options_page()` on
  `acf/init`, guarded with `function_exists`, `menu_slug` matching the location value in the
  built field group exactly — a group located on an unregistered options page silently shows
  nowhere in wp-admin ("global settings missing" symptom). The deployer also registers it via
  `dev/acf-manage-options-pages`; the theme-side registration is the belt-and-braces that
  survives plugin-side registry loss.
  **Structure rule for the existing-theme import path**: everything a page import needs
  (enqueues, menu locations, CPT registration, helper requires) must live in `inc/` modules
  that `functions.php` merely `require`s — so `html-deployer` can drop the modules into an
  existing theme and append ONE `require_once` line instead of overwriting `functions.php`.
- Full template hierarchy: if the plan includes public CPTs/taxonomies, also generate
  `archive-{cpt}.php`, `single-{cpt}.php`, `taxonomy-{tax}.php` — a missing archive falls back
  to bare `index.php` and looks broken.

## wp-compat.css — close the known WP-markup gaps

WordPress emits markup the source never had. Ship a small shim that normalizes, at minimum:
- **CF7**: `.wpcf7` wrapper div, `<input type="submit">` vs the source's `<button>` (inherit
  the source button styling), `.wpcf7-form-control-wrap` spans, response output area.
- **Menus**: `wp_nav_menu` `li` classes / `current-menu-item` → map to the source's active-link
  styling. If the source nav is flat `<a>` tags, prefer a custom Walker outputting the exact
  source shape and keep the shim minimal.
- **Images**: `wp_get_attachment_image` adds `attachment-*`/`size-*` classes and
  `max-width:100%` expectations — neutralize anything that shifts layout.
- WP admin bar offset (`html { margin-top }`) if the design uses `100vh` sections.

## Dependency gates (loud, never silent)

- ACF Pro: detect with `acf_get_setting('pro')` (truthy) or active plugin slug
  `advanced-custom-fields-pro` — `function_exists('acf_add_local_field_group')` is TRUE on the
  free plugin too. Missing → persistent admin notice in `functions.php` (the deployer also
  hard-gates on ACF Pro in its preflight — this notice is the on-site backstop).
- Forms plugin (if the design has forms): the deployer offers `dev/install-plugin`
  (contact-form-7) at deploy time; assembly just records the need in the pages-manifest.

## The bridge-deploy seed layer (pages-manifest + seed/content)

The seed layer is the **single seeding source**: everything the site needs (media, pages,
CPTs, options, flexible content, menus) is emitted machine-readable from the spec/plan data,
and `html-deployer` executes it over the bridge.

### `seed/pages-manifest.json`

```jsonc
{
  "project": "bloomandbath",
  "prefix": "bloom",
  "theme_dir": "bloomandbath",
  "field_group_files": ["acf-json/group_bloom_sections.json", "acf-json/group_bloom_site_settings.json"],
  "shared": {                          // required by EVERY page import, once
    "files": ["inc/template-helpers.php", "inc/menu-walkers.php", "inc/post-types.php",
               "page-flexible.php", "assets/css/wp-compat.css"],
    "assets": ["assets/css/styles.css", "assets/js/main.js"],
    "enqueue_module": "inc/import-enqueues.php",   // the module the deployer wires into an existing theme
    "menus": ["primary", "footer"],
    "options": true                    // does the site need the options-page values seeded?
  },
  "cpts": [{"slug": "practice", "files": ["archive-practice.php", "single-practice.php"],
             "content": "seed/content/cpt-practice.json"}],
  "pages": [
    {
      "slug": "home", "title": "Home", "template": "page-flexible.php", "is_front": true,
      "sections": ["hero", "stats", "cta_compact"],            // acf_fc_layout values, in order
      "partials": ["template-parts/sections/hero.php", "template-parts/sections/stats.php",
                    "template-parts/sections/cta_compact.php"],
      "field_groups": ["group_bloom_sections"],
      "media": ["seed/images/home-hero-main.jpg"],             // every image this page seeds
      "content": "seed/content/home.json",                     // the FC rows for this page
      "requires_cpts": [], "requires_options": true, "forms": []
    }
  ]
}
```

Validation: every listed file exists on disk; every page section has a matching partial and a
layout in the field-group JSON; every media path exists under `seed/images/`; every `content`
file parses and its `acf_fc_layout` values match `sections`.

### `seed/content/*.json`

- `{page-slug}.json` — the exact flexible-content rows array for that page: each row
  `{"acf_fc_layout": "<layout>", "<sub-field name>": <value>, …}`, image/file slots given as
  `"seed/images/…"` paths (the deployer maps them to attachment IDs after upload). Values are
  the verbatim SPEC samples — placeholders intact, nothing invented.
- `options.json` — options-page field values (same slot convention for images).
- `menus.json` — menu name → location → ordered items (label, target: page slug / URL /
  `page-slug#anchor`).
- `cpt-{slug}.json` — entries for that CPT (title, slug, fields, taxonomy terms).

## Handoff

No packaging step — do NOT build a zip. The deliverable stays on disk (`output/theme/{dir}/`
+ `seed/`), and `html-deployer` consumes it directly, writing every file and all seed content
to the connected site through the DEV Connect bridge.

## Validation

`php -l` every PHP file; JSON-parse every acf-json + manifest + seed/content file; cross-audit:
layouts ↔ partials 1:1, every seeded `acf_fc_layout` and field name exists in the JSON, every
manifest image exists on disk and vice versa, every pages-manifest entry resolves (files,
content, media), and pages-manifest ↔ seed/content agree on page count and section order.
