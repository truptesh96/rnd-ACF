---
name: acf-architecture
description: "Reusable patterns for ACF Pro Flexible Content architecture and PHP template integration — field types, escaping rules, common partials, layout registry, Figma→ACF decision tree. CRITICAL RULE: NEVER set default_value on fields. All project-specific values from project-config.json."
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: ACF Field Architecture

Reusable patterns for ACF Pro field group design and PHP template integration. Used by **backend**, **acf-field-creator**, **template-builder**, and **setup** agents.

## Configuration

Read existing layouts from `project-config.json` → `theme.existing_fc_layouts`.
Read FC field name from `theme.flexible_content_field`.

## CRITICAL RULE: NO DEFAULT VALUES

**NEVER** set `default_value` to anything other than `""` (empty string) on ANY ACF field.

```php
// CORRECT
'default_value' => '',

// WRONG — NEVER do this
'default_value' => 'Enter your heading here',
'default_value' => 'Lorem ipsum',
```

Empty fields must show nothing — not preset content.

## Core FC Loop (in content-page.php)

The FC loop MUST be wrapped in a `<main>` landmark element for accessibility:

```php
<main id="main-content" role="main">
<?php
if (have_rows('<fc_field>', get_the_ID())) :
    while (have_rows('<fc_field>', get_the_ID())) : the_row();
        get_template_part('template-parts/flex-blocks/' . get_row_layout());
    endwhile;
endif;
?>
</main>
```

- Inside FC templates: `get_sub_field()` (NOT `get_field()`)
- Templates: `template-parts/flex-blocks/{layout_name}.php`

## Common Partials Pattern

Every flex block starts with:
```php
<?php get_template_part('template-parts/common/common', 'section_settings'); ?>
```

Provides: `$sec_id`, `$sec_classes`, `$section_style`

**Why `get_template_part()` instead of `require(locate_template())`:**
- `get_template_part()` is the WordPress-native function for loading template partials
- Supports child theme overrides automatically
- Fires `get_template_part_{slug}` action hook for extensibility
- Consistent with WordPress template hierarchy conventions

## Clone Component Library

The whole component model is built on ACF **`clone`** fields. Build every FC layout by cloning shared
components — **never re-declare heading / media / cta / button fields inline**. Only fields unique to a
layout are declared directly.

**A. How clone fields work**
- A `clone` field embeds another field group (or specific fields) into a layout.
- Always use `"display": "seamless"` and `"layout": "block"`. With `seamless`, sub-fields keep their
  own names — read them with `get_sub_field('heading')`, NOT a nested path.
- Keep `"prefix_label": 0` and `"prefix_name": 0`.
- Clone payload shape for the bridge (`dev/acf-manage-field-groups`):
  ```jsonc
  { "key": "field_<unique>", "label": "Media", "name": "media", "type": "clone",
    "clone": ["group_media_block"],   // whole-group clone — or ["field_a","field_b"] for a partial clone
    "display": "seamless", "layout": "block", "prefix_label": 0, "prefix_name": 0 }
  ```

**B. Standard source groups** — create these ONCE per project, then clone them everywhere. Every field
`"default_value": ""`.

**`Common Section Options`** → cloned as `common_settings`
| name | type | choices / notes |
|---|---|---|
| `hide_section` | checkbox | choice `hidden => Hide`, return `value`, vertical |
| `sec_id` | text | |
| `sec_classes` | text | |
| `sec_bg_color` | color_picker | return `string` |
| `section_headings_color` | color_picker | return `string` |
| `section_text_color` | color_picker | return `string` |
| `section_button_bg_color` | color_picker | return `string` |
| `section_button_color` | color_picker | return `string` |
| `sec_top_mobile` / `sec_top_tablet` / `sec_top_desktop` / `sec_top_big_desktop` | number | padding-top per breakpoint |
| `sec_btm_mobile` / `sec_btm_tablet` / `sec_btm_desktop` / `sec_btm_big_desktop` | number | padding-bottom per breakpoint |

**`Media Block`** → cloned as `media`
| name | type | choices / notes |
|---|---|---|
| `media_type` | radio | `image => Image`, `video => Video`; return `value`, horizontal |
| `video_type` | radio | `custom => Custom Video`, `third-party => Third Party Video`; return `value`, horizontal |
| `image` | image | return `id` |
| `mobile_img` | image | return `id` |
| `custom_video` | file | return `url` |
| `custom_video_mobile` | file | return `url` |
| `third_party_url` | url | |

**`Title/Content/CTA Block`** → cloned as `heading_with_content` (whole group), and as `page_heading` /
`section_heading` / `cta` (partial clones)
| name | type | choices / notes |
|---|---|---|
| `heading_tag` | select | `h1..h6`, `p`, `span`; return `value` |
| `heading` | textarea | |
| `content` | textarea | |
| `cta` | link | return `array` |
| `social_icon` | image | return `id` |
| `social_link` | text | |

**`Button Group`** → cloned as `button_group` (a.k.a. `quick_buttons`)
| name | type | notes |
|---|---|---|
| `buttons` | repeater (table layout) | sub-field: `cta` (link, return `array`) |

**C. Standard clone names** (what layouts reference):
| Clone name | Source | Mode |
|---|---|---|
| `common_settings` | `Common Section Options` (whole group) | seamless/block |
| `media` | `Media Block` (whole group) | seamless/block |
| `heading_with_content` | `Title/Content/CTA Block` (whole group) | seamless/block |
| `page_heading` | partial: `heading_tag` + `heading` | seamless/block |
| `section_heading` | partial: `heading_tag` + `heading` + `content` | seamless/block |
| `cta` | partial: `cta` link field | seamless/block |
| `button_group` / `quick_buttons` | `Button Group` (whole group) | seamless/block |

**D. Template-side:** seamless clones are read with the sub-field's own name inside the FC loop —
`get_sub_field('heading')`, `get_sub_field('media_type')`, `get_sub_field('cta')`.

## Field Type Selection

- `text` — short strings (headings, labels)
- `textarea` — multi-line plain text
- `wysiwyg` — rich content (only when formatting truly needed)
- `image` — return format: array or ID
- `url` / `link` — links
- `repeater` — lists of items
- `post_object` — reference to existing posts
- `group` — logically related fields
- `select` / `radio` — constrained choices
- `true_false` — toggles

## Escaping Rules (CRITICAL)

```php
esc_html()      // Text content
esc_attr()      // HTML attributes
esc_url()       // URLs
wp_kses_post()  // WYSIWYG content
wp_kses()       // Embed codes with custom allowed tags
```

Never echo raw field data without escaping.

## Image Handling

Use WordPress-native `wp_get_attachment_image()` with `loading="lazy"` for all images. Always pass the `alt` attribute from the ACF image array for accessibility:

```php
$image = get_sub_field('section_image');
if ($image) {
    echo wp_get_attachment_image($image['ID'], 'full', false, [
        'class'   => 'additional-class',
        'loading' => 'lazy',
        'alt'     => !empty($image['alt']) ? $image['alt'] : esc_attr($image['title']),
    ]);
}
```

**Why `wp_get_attachment_image()`:** Core WP function, auto-generates `srcset`/`sizes`, supports image optimization plugins, no custom functions needed.

## Figma → ACF Decision Tree

### Step 1: Identify Sections
Each full-width block = one FC layout instance.

### Step 2: Check Existing Layouts (from config)
Compare section structure against config's `existing_fc_layouts`.

### Step 3: Reuse vs. Create
- **Reuse** if content structure matches (styling via Section Settings)
- **Create new** only when structure is genuinely different

### Step 4: For New Layouts
1. Choose descriptive `snake_case` name
2. Include section settings fields
3. Create template: `template-parts/flex-blocks/{layout_name}.php`
4. Start with `get_template_part('template-parts/common/common', 'section_settings')`
5. **ALL fields have `default_value: ""`**

### Step 5: Ask When Unsure
Always ask the user before creating new layouts vs. reusing existing.

## Tab Fields (REQUIRED for complex layouts)

Organize fields into Tabs when a layout has 5+ fields:

```php
array(
    'key' => 'field_<layout>_tab_content',
    'label' => 'Content',
    'type' => 'tab',
    'placement' => 'top',
),
// ... content fields ...
array(
    'key' => 'field_<layout>_tab_settings',
    'label' => 'Settings',
    'type' => 'tab',
    'placement' => 'top',
),
// ... settings fields ...
```

Standard Tab groups:
- **Content** — headings, text, images, repeaters
- **Settings** — toggles, selects, background choices
- **Styling** — custom colors, padding overrides (rarely needed)

**Mandatory two-tab convention (fixed order).** Every FC layout's `sub_fields` MUST begin with this
exact pair, in this order:
```
tab:   "Section Settings"   (placement: top)
clone: common_settings      ← always immediately after the first tab
tab:   "Section Content"    (placement: top)
... the layout's content fields (clones + unique fields) ...
```
The `common_settings` clone always sits right after the "Section Settings" tab; all content fields live
under "Section Content".

## Conditional Logic

Use when a field should only appear based on another field's value:

```php
'conditional_logic' => array(
    array(
        array(
            'field' => 'field_<layout>_media_type',
            'operator' => '==',
            'value' => 'video',
        ),
    ),
),
```

Common patterns: show video URL when media_type==video, show link fields when has_button==true.

## Field Instructions

Every field MUST include `instructions` to guide content managers:

```php
'instructions' => 'Recommended image size: 1200x800px. JPG or WebP format.',
```

## Repeater Table Layout

Use `'layout' => 'table'` for repeaters with 3+ simple sub-fields (icon grids, social links, stat counters). Use `'layout' => 'block'` for complex items with images + WYSIWYG.

## Registration Method (through the DEV Connect bridge)

Field groups and FC layouts are registered on the connected site **through the bridge**, by dispatching
the `dev/acf-manage-field-groups` ability — NOT by running `acf_import_field_group()` / `wp eval-file`
against the server (the agent has no shell there). The PHP shapes shown elsewhere in this skill are
**reference for field structure only**; the actual payloads are passed to the ability.

```
mcp__dev-command__dev-bridge-dispatch-tool
{ "ability_name": "dev/acf-manage-field-groups",
  "parameters": { "action": "create" | "update" | "add_field" | "update_field" | "list" | "get" | "list_fields" | "delete" | "delete_field",
                  "group_id": ..., "title": ..., "fields": [...], "field": {...}, "location": [...] } }
```

`inspect-tool` the ability first for its live schema; check the `ok` envelope on dispatch. **Gating:**
`dev/acf-*` require ACF active (`acf_missing` error otherwise); group management also needs
`manage_options`. ACF **options pages** are managed via `dev/acf-manage-options-pages` (register needs
ACF Pro → soft `{ pro_required: true }`). Field **values** (incl. repeater / flexible-content rows as an
array) go through `dev/acf-read-write-values`. Degrade gracefully — STOP and report on those errors
rather than retrying.

### For Flexible Content projects (`template_structure == "flexible"`)

Layouts are added **inside the FC field's `layouts` map**, NOT as standalone groups. This is critical — a
standalone group won't appear as a selectable FC layout in the admin UI. With the bridge: `list` the
groups, find the `flexible_content` field, then `update` / `update_field` the FC field with the new layout
merged into its `layouts` map (or `create` the FC group if it doesn't exist yet).

```jsonc
// CORRECT — layout lives inside the FC field's layouts map
"layouts": {
  "layout_hero_banner": {
    "key": "layout_hero_banner",
    "name": "hero_banner",
    "label": "Hero Banner",
    "display": "block",          // 'block' for FC rows (NOT 'table'/'row')
    "sub_fields": [ /* ... */ ]
  }
}

// WRONG — a standalone field group won't appear in the FC dropdown
{ "action": "create", "title": "Hero Banner", "fields": [ /* ... */ ] }
```

**FC layout `display` options:**
- `"display": "block"` — fields shown in block format within the FC row (DEFAULT, use this)
- `"display": "table"` — fields shown in table columns (only for layouts with few simple fields)
- `"display": "row"` — fields shown in a compact row

### For standalone field groups (Options Page, unique templates)

```
{ "action": "create",
  "title": "<Layout Title>",
  "fields": [ /* ... each with "default_value": "" */ ],
  "location": [ [ { "param": "page_template" | "options_page", "operator": "==", "value": "<...>" } ] ] }
```

### Theme Settings options page (header/footer source of truth)

Site-wide chrome (logo, header CTA, footer copyright + social) lives on a **"Theme Settings"** ACF
options page, NOT hard-coded in templates. Register the page via `dev/acf-manage-options-pages`
(`action: "register"`, register needs ACF Pro → degrade on `{ pro_required: true }`), then attach a
field group located on it. Canonical fields (each `"default_value": ""`):

- `site_logo` — **image**.
- `header_cta` — **link** (one link field = title + url + target together).
- `footer_copyright` — **text** (trailing sentence only; the year is generated with `date('Y')`).
- `footer_social` — **repeater** (`table` layout): `network` (text) + `url` (link) sub-fields.

Read these in `header.php` / `footer.php` with the `'option'` post id
(`get_field('site_logo', 'option')`, `have_rows('footer_social', 'option')`), rendering every element
conditionally and escaped. Elementor builds use the Elementor Theme Builder for header/footer instead.

### Options Pages (Global Fields) — full set

When a project needs richer global chrome, register these standard options pages via
`dev/acf-manage-options-pages` and attach a field group to each. Every field `"default_value": ""`.
`acf-theme-setup` registers them; the header/footer templates read them via `get_field('<name>',
'option')`.

**Header** (`location: options_page == acf-options-header`)
| name | type | notes |
|---|---|---|
| `register_link` | link | return `array` (extend with logo image + header CTAs as the design needs) |

**Footer** (`location: options_page == acf-options-footer`)
| name | type | notes |
|---|---|---|
| `contact_us_title` | text | |
| `contact_us_details` | textarea | |
| `sales_office_hours_title` | text | |
| `sales_office_hours_details` | textarea | |
| `follow_us_title` | text | |
| `social_links` | repeater (table) | sub: `icon` (image, array), `social_media_link` (link, array) |
| `footer_cta` | link | return `array` |
| `footer_form_title` | text | |
| `footer_form_shortcode` | text | |
| `footer_logos` | repeater (table) | sub: `logo` (image, array) |
| `copyright_text` | text | |

**Theme / General Settings** (`location: options_page == theme-general-settings`) — site-wide options
as needed.

**SEO Settings** (also on `theme-general-settings`)
| name | type | notes |
|---|---|---|
| `seo_head` | textarea | raw markup injected in `<head>` |
| `seo_body` | textarea | raw markup injected after `<body>` |
| `seo_footer` | textarea | raw markup injected before `</body>` |

> **Escaping exception:** SEO fields hold raw scripts and must be output **raw** (these are
> script-injection points) — do NOT pass them through `esc_html`. This is the only sanctioned
> exception to the escaping rules; everything else is escaped on output.

## Per-Page Settings Group

A page-scoped settings group located on `post_type == page`, **excluding the homepage** (honors the
"never modify the homepage" rule):
```jsonc
"location": [[ {"param":"post_type","operator":"==","value":"page"},
               {"param":"page","operator":"!=","value":"<homepage_id>"} ]]
```
Example field (extend per design), `"default_value": ""`:
| name | type | choices |
|---|---|---|
| `header_color_schema` | radio | `darkHead => Dark Header`, `lightHead => Light Header`; return `value`, horizontal |

Read with `get_field('<name>')` on the current page.

## Nav Menu Item Fields (mega-menu)

Field group located on `nav_menu_item` (`location: nav_menu_item == <menu_id or "all">`). Every field
`"default_value": ""`:
| name | type | choices / notes |
|---|---|---|
| `has_submenu_items` | radio | `yes => Yes`, `no => No`; return `value`, horizontal |
| `menu_item_image` | image | return `array` |
| `sub_menu_style` | radio | `oneCol => Single Column`, `twocols => Two Columns`, `threecols => Three Columns`, `fivecols => Five Columns`, `sixcols => Six Columns`; return `value`, horizontal |
| `sub_menu_items` | repeater (row) | sub: `image` (image, array), `title_link` (link, array), `status` (text) |

Read in the custom nav walker / header template with `get_field('<name>', $menu_item_id)` where
`$menu_item_id` is the current menu item's ID/object.

## CPT-Scoped Field Groups + the `spacer` Layout

**CPT field groups:** for each custom post type the project needs (floorplans, properties, team
members, portfolio, reviews, testimonials, events, …), create a field group located on
`post_type == <cpt-slug>`. The CPT archive/single template reads values with `get_field()`.

**`spacer` FC layout** — an FC layout with **no `common_settings` clone** (pure spacing). Every field
`"default_value": ""`:
| name | type |
|---|---|
| `spacing_amount` | number (desktop px) |
| `spacing_amount_tablet` | number |
| `spacing_amount_mobile` | number |

`template-parts/flex-blocks/spacer.php` outputs a spacer element whose height/padding comes from these
three per-breakpoint values (inline CSS custom properties + responsive CSS).

## No ACF JSON Sync

ACF JSON save/load filters are disabled. Field groups exist only in the WordPress database, registered via
the bridge (`dev/acf-manage-field-groups`) and editable in WP Admin → Custom Fields. Local `fields.json`
files are reference artifacts only — never JSON-sync sources.
