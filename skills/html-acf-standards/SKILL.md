---
name: html-acf-standards
description: Non-negotiable ACF architecture standards and WordPress footguns shared by the HTML→ACF pipeline agents (html-acf-planner, html-acf-builder, html-php-writer, html-theme-assembler, html-deployer) — classification rules, merge test, CPT test, key/naming rules, seeding contract (local runner AND bridge), runtime footgun checklist. Read before planning, generating, or seeding any ACF structure.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# ACF Standards (shared by the html-* pipeline agents)

## Classification rules (planner)

| Classification | When | Mechanism |
|---|---|---|
| **Global Flexible Layout** | Appears (or will likely appear) on >1 page, or is a generic reusable pattern (CTA band, testimonials, FAQ) | Defined once in the shared flexible field |
| **Local Flexible Layout** | Tied to one page's unique structure, unlikely to recur | Same field, documented as page-scoped |
| **Site-Wide Global (Options Page)** | Not tied to any post/page — logo, contact info, footer, social | ACF Options Page (single, tabbed) |
| **Custom Post Type** | Repeatable independent entity: own archive/permalink need, independent query/filter, metadata reused in multiple contexts, natural taxonomy, managed on an ongoing basis | `register_post_type()` + relationship/post_object fields pulling it into layouts |

- Single-page evidence → mark Global/Local calls **provisional** and ask.
- **Merge test** (collapse two sections into one layout) — only when they share the *same field
  set and same markup* and differ by ONE boolean/enum. A `variant` select toggling large field
  blocks means over-merging: split. Fidelity beats fewer layouts; one distinct HTML section →
  one layout by default.
- **CPT test** — never a CPT for page-specific copy or a repeater that lives in one layout.
- **Navigation** — site-wide header/footer nav = native WP menus (`wp_nav_menu()` + custom
  Walker if the source markup is flat `<a>` lists), never ACF repeaters. ACF Options hold brand
  assets, contact info, social links, isolated header/footer CTAs.
- **Options Page catalogue (house standard)** — classify site-wide chrome into the standard
  pages rather than one ad-hoc group: **Theme Settings** (`site_logo` image, `header_cta` link,
  `footer_copyright` text — year via `date('Y')`, `footer_social` repeater), extended with
  **Header** / **Footer** pages when the design carries richer chrome (footer contact block,
  office hours, follow-us, footer form shortcode, footer logos), and **SEO Settings**
  (`seo_head`/`seo_body`/`seo_footer` textareas — the ONE sanctioned raw-output exception;
  everything else stays escaped). Only create the pages the source design actually needs.
- **Reuse verdicts (before proposing any NEW layout)** — score each proposed layout against the
  already-planned layouts and `design-system/acf-layout-registry.json` (if present) on
  layout-type/columns (30%), element multiset (30%), spacing (15%), typography (15%), grid (10%)
  → verdict **EXACT** (≥0.90, reuse as-is), **COMPATIBLE** (0.70–0.89, reuse; styling deltas via
  `common_settings`), **EXTEND** (0.50–0.69, add optional fields to the existing layout), **NEW**
  (<0.50). The verdict + score is a COLUMN in the sign-off table, and the merge test still rules:
  never merge two sections whose field sets or markup differ beyond one boolean/enum.
- **Forms** — submission = forms plugin; the *designed copy* (labels, placeholders, options,
  submit text) = ACF fields so the section renders faithfully; one shortcode/embed field wires
  the plugin in. Never reduce a designed form to a bare shortcode field.
- **Anchors** — every layout that is (or could be) a hash-link target gets an optional `anchor`
  text field via the section-settings clone; tab bars / jump menus are their own layout whose
  rows store target anchors. Never hardcode ids in templates.

## Editability coverage contract (all agents — the backend counterpart of transplant fidelity)

**Every content-bearing element in the spec is editable through ACF, or is explicitly listed
in the plan's `static_content` (with a reason) and shown to the user at sign-off. No third
state.** A hardcoded heading renders pixel-perfect — visual QA can never catch it — so this
is enforced deterministically by the `html-acf-coverage` skill's checker at every layer:

- planner: every spec section claimed by a layout's `source_sections` (stage `plan`);
- builder: every plan field served by the schema (stage `fields`);
- php-writer: no spec sample survives as static markup, no read the schema doesn't serve,
  no field the partials never render (stage `partials`);
- assembler: every text sample present in `seed/content/*.json` — content lives in the DB,
  never in the template (stage `seed`);
- html-qa: the whole chain plus live readback (stage `all`, the backend structure gate).

`static_content` is the ONLY waiver and it is a **user decision made at the sign-off
gate** — an agent adding an entry to dodge a finding is the silent workaround working
rule 2 forbids.

## Field-group JSON rules (builder)

- **One flexible field named `sections`** (project contract), `show_in_rest: true` on it and on
  the group. One shared page-builder field across templates, not per-page bespoke builders.
- **Location rule**: `page_template == page-flexible.php` — NEVER `post_type == page`.
- **Keys**: unique hashed-style `field_…` / `group_…` / `layout_…` keys, never reused, never
  hand-collided; sub-field names inside layouts stay unprefixed (`heading`, `items`) — top-level
  groups get the project prefix (`group_{prefix}_…`).
- **Never set `default_value`.** Every editor-facing field gets a short `instructions` string.
  Set explicit `return_format` on image/link/relationship/select — never leave defaults implicit.
- **Clones** for ALL shared sub-structures — build every layout by cloning the house component
  library below; **never re-declare heading / media / cta / button fields inline**. Only fields
  unique to a layout are declared directly. `display` mode is **`"seamless"`** with
  `"layout": "block"`, `"prefix_label": 0`, `"prefix_name": 0` — house standard, no exceptions.
  Template read contract: seamless sub-fields keep their own names, read with
  `get_sub_field('heading')` directly inside the FC loop, NEVER a nested path.
- Textareas: `new_lines: ""`; render with `nl2br(esc_html(...))` in templates. Accent/headline
  fields stay `text` rendered through restricted `wp_kses` (`em`, `span`, `strong`, `br`).
- **Mandatory two-tab convention (fixed order).** Every FC layout's `sub_fields` MUST begin with
  this exact pair, in this order:
  ```
  tab:   "Section Settings"   (placement: top)
  clone: common_settings      ← always immediately after the first tab
  tab:   "Section Content"    (placement: top)
  ... the layout's content fields (clones + unique fields) ...
  ```
  Realistic min/max on flexible content; specific button labels ("Add Section"). Nesting limit:
  flexible → layout → repeater (one level).
- After writing each JSON file: `python3 -c "import json; json.load(open('<file>'))"`.

## Clone component library (house standard — create ONCE per project, clone everywhere)

Four standard source groups, `active: false` (clone-only), every field `"default_value": ""`:

**`Common Section Options`** → cloned as `common_settings` (right after the "Section Settings" tab)
| name | type | notes |
|---|---|---|
| `hide_section` | checkbox | choice `hidden => Hide`, return `value`, vertical |
| `sec_id` | text | doubles as the anchor target — the spec's anchor map values land HERE |
| `sec_classes` | text | |
| `sec_bg_color` | color_picker | return `string` |
| `section_headings_color` / `section_text_color` | color_picker | return `string` |
| `section_button_bg_color` / `section_button_color` | color_picker | return `string` |
| `sec_top_mobile` / `sec_top_tablet` / `sec_top_desktop` / `sec_top_big_desktop` | number | padding-top per breakpoint |
| `sec_btm_mobile` / `sec_btm_tablet` / `sec_btm_desktop` / `sec_btm_big_desktop` | number | padding-bottom per breakpoint |

**`Media Block`** → cloned as `media`: `media_type` (radio image/video), `video_type` (radio
custom/third-party), `image` (image, return `id`), `mobile_img` (image, return `id`),
`custom_video` / `custom_video_mobile` (file, return `url`), `third_party_url` (url).

**`Title/Content/CTA Block`** → cloned whole as `heading_with_content`, or partially as
`page_heading` (`heading_tag`+`heading`), `section_heading` (`heading_tag`+`heading`+`content`),
`cta` (the `cta` link field): `heading_tag` (select h1..h6/p/span), `heading` (textarea),
`content` (textarea), `cta` (link, return `array`), `social_icon` (image, id), `social_link` (text).

**`Button Group`** → cloned as `button_group`: `buttons` repeater (table layout), sub-field
`cta` (link, return `array`).

**Transplant-fidelity rule for `common_settings`:** these are *editor overrides*, not the
design's styling. Templates emit them conditionally (inline CSS custom properties /
classes ONLY when a value is set); every field defaults empty so the transplanted source CSS
wins untouched by default. `hide_section` wraps the partial in an early `return`. Padding
overrides map to the theme's breakpoints; when unset, output nothing.

**`spacer` FC layout** (house utility): no `common_settings` clone; three number fields
`spacing_amount` / `spacing_amount_tablet` / `spacing_amount_mobile` rendered as a spacer
element via CSS custom properties.

## Seeding contract (html-deployer over the bridge)

- **If any PHP ever seeds flexible content** (helper scripts, one-off eval-file): populate it
  ONLY via `update_field('field_<group-root-key>', $rows, $post_id)` using the field **KEY**.
  Never `update_post_meta()` with a nested array ("Illegal offset type" fatal). Rows use
  `acf_fc_layout` + sub-field **names**.
- **Over the bridge (html-deployer — the normal path)**: the same rows array goes through
  `dev/acf-read-write-values` (`action: "write"`, array `value`) — inspect the ability schema
  before the first call; target the flexible field by its key/name exactly as the field group
  defines it. The rows structure is IDENTICAL to the PHP path (`acf_fc_layout` + sub-field
  names); it comes from `seed/content/{page-slug}.json`, never re-derived by hand.
- Image fields reference attachment IDs resolved through the media manifest (source path →
  attachment; the bridge path records this map in `deploy-state.json`), never hardcoded IDs
  or source URLs.
- Idempotent seeding: upsert by slug/title/meta marker; safe to re-run.
- The bridge deployer never deletes anything on a client site — default WP content ("Hello
  world!", "Sample Page") is reported as a manual cleanup step, never removed automatically.
- **DB-only field-group registration (both deploy modes).** Field groups live in the WordPress
  database, pushed via `dev/acf-manage-field-groups`, editable in WP Admin → Custom Fields. The
  deployed theme ships **NO `acf-json/` directory** — dual registration (Local JSON + DB) makes
  ACF's Local JSON take precedence, shows permanent "sync available" noise, and lets admin edits
  silently diverge from the theme's JSON. The builder's `acf-json/*.json` files stay in the LOCAL
  project output as the versioned reference/source artifacts the deployer reads — they are never
  written to the site. (Also: ACF loads `acf-json/` from EVERY installed theme — never leave a
  superseded theme installed.)
- **FC layouts must live inside the flexible field's `layouts` map** in the pushed group — a
  standalone group never appears in the FC layout dropdown. Options pages register via
  `dev/acf-manage-options-pages` (needs ACF Pro — degrade and STOP on `{ pro_required: true }`).

## Runtime footgun checklist (html-php-writer / QA — each passes `php -l` but breaks live)

- **Clone display ↔ read contract**: `display:"group"` reads one level deeper than
  `"seamless"`. House standard is `"seamless"` — `get_sub_field('<own name>')` directly; a
  template reading a nested group array under seamless renders empty. JSON and template must
  agree; verify one populated row actually renders.
- **Reserved globals**: never name locals `$more`, `$page`, `$pages`, `$posts`, `$numpages`,
  `$authordata`, `$wp_query`, `$post` (inside loops you don't control). Prefix all partial
  locals with the project slug.
- **Decomposition fidelity**: keep EVERY markup child the CSS depends on — grid columns,
  decorative/`aria-hidden` images, marker spans, animation hooks. One dropped child collapses
  a layout.
- **Escaping**: `esc_html` text, `esc_url` links, `esc_attr` attributes, `wp_kses_post` wysiwyg,
  restricted `wp_kses` for accent headlines; guard empties (`if ( have_rows() )`, `if ( $v )`).
- **ACF Pro detection**: `function_exists('acf_add_local_field_group')` is true on FREE too —
  test `acf_get_setting('pro')` or the `advanced-custom-fields-pro` plugin slug. Fail loudly
  (admin notice), never ship silently-broken code.
- **`have_rows()` early-break poisons the request**: breaking out of a
  `have_rows()/the_row()` loop before it exhausts leaves ACF's internal cursor for that
  field selector un-reset — a LATER `have_rows()` on the SAME field (e.g. topbar.php and
  header.php both scanning `primary_social` options) silently returns false for the rest
  of the request, and it only reproduces on a full-page render. When a partial needs just
  the first matching row, use plain `get_field()` + `foreach` + `break` (no shared
  cursor) — never an early-broken `have_rows()` loop. (Found live on csa-v3: the header
  LinkedIn button vanished because topbar.php broke the loop first.)
- Position-dependent alternation (odd/even rows) must be deterministic (row index, not
  timestamps).
