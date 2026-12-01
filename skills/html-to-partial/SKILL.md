---
name: html-to-partial
description: The transplant method — turn a verbatim source HTML fragment into an ACF-powered PHP template partial WITHOUT re-authoring the markup. Used by the html-php-writer agent for every section partial. Read before writing any template-parts/sections/*.php file.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# HTML → PHP Partial: Transplant, Don't Re-type

The #1 source of visual infidelity is re-typing markup from memory. The rule: **start from the
fragment file and surgically replace only the dynamic nodes.** Every element, class, attribute,
`data-*`, `aria-*`, inline style, SVG, and HTML comment that you did not deliberately replace
must survive byte-for-byte.

## Procedure (per section)

1. `cp spec/fragments/{page}/{NN}-{id}.html theme/template-parts/sections/{layout}.php` —
   literally start from the copy.
2. Add the PHP header block on top: layout name, source page(s)/section id(s), the JS hooks
   this section carries (from the spec), and `get_sub_field()` reads into `${prefix}_`-prefixed
   locals.
3. Replace dynamic nodes in place, guided by the spec's `fields[].selector`:
   - text content → `<?php echo esc_html( $x ); ?>` (accent headlines → the restricted-kses
     helper; multiline → `nl2br( esc_html() )` helper)
   - `src`/`alt` on images → image helper (attachment ID from the field; emit markup matching
     the source `<img>` shape — if you use `wp_get_attachment_image()`, pass the source classes
     and accept srcset; if the source relies on exact class order, build the `<img>` manually
     with `esc_url( wp_get_attachment_image_url() )`)
   - `href` → `esc_url()`
   - the section's `id` attribute → the `anchor` field (fall back to nothing, not to a
     hardcoded id)
   - background/theme class from the section-settings clone
4. Repeats: keep ONE prototype item verbatim, wrap it in `have_rows()/the_row()`, delete the
   sibling copies. Position-based alternation (odd/even, `rev` classes) derives from the row
   index deterministically.
5. **Delete nothing else.** Decorative images, `aria-hidden` spans, empty divs that CSS grids
   depend on, wrapper elements around animated nodes — all stay. If a node seems pointless,
   check the CSS/JS first; if still unsure, keep it.
6. Static-but-shared content (e.g. a heading that's identical site-wide) is still a field if
   the spec says so — the spec decides, not the partial.

## After writing each partial

```bash
php -l theme/.../sections/{layout}.php
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-to-partial/scripts/lint_partial.py" theme/.../sections/{layout}.php \
    --fragment spec/fragments/{page}/{NN}-{id}.html
```

The lint checks: reserved-global variable names, unescaped `echo get_sub_field`, and — with
`--fragment` — a tag-census diff (every tag name+count in the fragment must be ≥ present in the
partial's static skeleton, allowing for repeater prototypes). Investigate every warning; a
dropped wrapper is exactly the 20% you can't see in `php -l`.

After ALL partials, the `html-acf-coverage` checker runs at stage `partials` (the
html-php-writer definition carries the command). It enforces the editability contract: a
spec field's sample content still present as static markup means the node was never
replaced — the element renders fine but the client can't edit it. That's a HIGH finding,
not a style nit.

## Escaping map

| Content | Output through |
|---|---|
| plain text | `esc_html()` |
| headline w/ accent spans | restricted `wp_kses` helper (`em`, `span`, `strong`, `br`) |
| textarea (multi-line) | `nl2br( esc_html() )` helper |
| WYSIWYG | `wp_kses_post()` |
| URL / src | `esc_url()` |
| attribute value | `esc_attr()` |

## Shared helpers (defined once in inc/template-helpers.php, used by every partial)

Section attrs (id/anchor + background class + `data-section-id`), section head, accent-kses,
multiline, image, button (from the button clone), text link, and any form-preview shim. Partials
never redefine helpers, and helper output must match the source markup shape — check the first
partial that uses each helper against its fragment extra carefully.
