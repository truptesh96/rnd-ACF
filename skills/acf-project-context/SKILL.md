---
name: acf-project-context
description: Provides shared project context for all agents. References project-config.json for environment, design tokens, Figma references, architecture details, and project brief (CSS framework, slider, fonts, pages). Written by the /dev-start gate. No hardcoded values — all project-specific data comes from the config file.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: Project Context

Shared project context for all agents. **All project-specific values come from `project-config.json`** — never hardcode them.

## Configuration Pattern

Every agent MUST read `project-config.json` at the start of execution using the **Read** tool (not
`cat` — the Read tool is identical on every OS):

> Read the file `project-config.json` from the project root.

This file is written by the **`/dev-start`** gate and contains:
- `site_mode` / `builder` / `acf_present` / `acf_role` / `figma_source` — the gate answers.
  **No credentials live here** — the site URL is fetched at runtime via `dev/get-site-context`, and
  the username + application password live only in the local MCP registration (never in any file).
- `figma` — file URL / file key (for `figma_source: url`) or the local `.fig` path (for
  `figma_source: zip`). **No Figma token in this file** — it stays in the local MCP/session only.
- `theme` — slug, path, FC field name, existing layouts, prefix, package name
- `project` — pages/sitemap, CSS framework, CSS workflow, slider library, CPTs, template structure, container size, breakpoints, fonts, additional requirements
- `design` — design tokens (colors, fonts, breakpoints), primary testing viewport, CSS framework, slider library
- `output_structure` — paths for pages root, theme templates, theme SCSS, theme common partials
- `rules` — homepage constraint, ACF rules, CSS naming convention, QA viewport, form engine

## Template Architecture

```
page.php                                    ← All pages entry point
└── template-parts/content-page.php         ← FC loop (flexible_content field)
    └── template-parts/flex-blocks/         ← Layout templates
        ├── banner.php
        ├── (other layouts from config)
        └── ...

template-parts/common/                      ← Shared partials
    ├── common-section_settings.php         ← CSS custom properties for padding/colors
    ├── common-headings.php                 ← Shared heading/subheading
    └── common-media.php                    ← Media type switching, lazy loading
```

## ACF Content Model

- FC field name: from `config.theme.flexible_content_field`
- FC loop: `have_rows('<fc_field>', get_the_ID())`
- Inside FC templates: `get_sub_field()` (NOT `get_field()`)
- **NO default values** on ACF fields
- **NO ACF JSON sync** (disabled per config)

## Full project-config.json Schema

> **Not stored here:** site URL / username / Application Password (they live in the local MCP
> registration set by `/dev-command`; read the URL live via `dev/get-site-context`), and the Figma
> access token (a session secret — never persisted to this file).

```json
{
  "figma": {
    "file_url": "https://www.figma.com/file/XXXXX/Name",
    "file_key": "XXXXX",
    "local_fig_path": "",
    "plugin_export_zip_path": "",
    "plugin_export_path": ""
  },
  "theme": {
    "slug": "my-theme",
    "path": "wp-content/themes/my-theme",
    "flexible_content_field": "page_sections",
    "existing_layouts": [],
    "package_name": "MyTheme",
    "prefix": "mt"
  },
  "project": {
    "site_mode": "new",
    "builder": "acf",
    "acf_present": true,
    "acf_role": "page-structure",
    "figma_source": "zip",
    "pages": [],
    "css_framework": "bootstrap5",
    "css_workflow": "scss",
    "slider_library": "swiper",
    "custom_post_types": [],
    "template_structure": "flexible",
    "template_names": ["page-flexible.php"],
    "theme_options": "",
    "container_size": "1280",
    "breakpoints": [375, 768, 1024, 1280, 1920],
    "additional_requirements": "",
    "form_engine": "none",
    "docs_path": "",
    "fonts": [
      { "name": "Montserrat", "type": "google", "url": "..." }
    ]
  },
  "design": {
    "primary_testing_viewport": "1920x1080",
    "container_width": "1280",
    "breakpoints": [375, 768, 1024, 1280, 1920],
    "css_framework": "bootstrap5",
    "css_workflow": "scss",
    "slider_library": "swiper",
    "pixelmatch_fail_at": 500,
    "design_tokens": { "colors": {}, "fonts": {} }
  },
  "output_structure": {
    "pages_root": "pages",
    "theme_templates": "wp-content/themes/my-theme/template-parts/flex-blocks",
    "theme_scss": "wp-content/themes/my-theme/sass/blocks",
    "theme_common": "wp-content/themes/my-theme/template-parts/common"
  },
  "rules": {
    "never_modify_homepage": true,
    "no_acf_default_values": true,
    "no_acf_json_sync": true,
    "css_naming": "acf-field-name-based",
    "qa_viewport": "1920x1080",
    "form_engine": "none"
  }
}
```

### `project.additional_requirements` is consumed, not just stored

The free-text `project.additional_requirements` field is **binding developer input**, not a comment.
The `acf-project-orchestrator` reads it and turn it into plan constraints that take
precedence over defaults — see its "Honor `project.additional_requirements`" steps. It never
overrides the pipeline's hard rules (no `default_value`, CSS-naming, escaping, never-modify-homepage);
conflicts are surfaced to the developer, never silently resolved. The orchestrator passes it down to
every sub-agent, and records which requirements were applied in `session.md`. Blank/absent → no-op.

## Page Output Structure

All page-specific output goes to `pages/<page-slug>/`:

```
pages/<page-slug>/
├── figma/
│   ├── screenshots/     # Per-section PNGs
│   ├── images/          # Extracted images with proper extensions
│   ├── spec.md              # Design spec (human-readable)
│   ├── section-specs.json   # CSS-ready values per section (PRIMARY for scss-writer)
│   ├── tokens.json          # Machine-readable tokens
│   └── crop-map.json    # Section crop coordinates
├── acf/
│   ├── fields.json      # Field definitions (NO defaults)
│   ├── import-script.php
│   ├── class-map.json   # ACF field name → CSS class map (read by scss-writer)
│   └── output-summary.md
├── scss/
│   └── output-summary.md
├── qa/
│   ├── screenshots/
│   ├── report.md
│   └── output-summary.md
├── plan.md
├── progress.json
└── section-mapping.json
```

**ONLY** final PHP templates and SCSS files go into the theme folder.

## Container Strategy (Figma → Desktop)

- Container (`.wrapper`): renders at max-width, centered
- Content inside container: pixel-perfect match to Figma at container width
- Section backgrounds: stretch full viewport width
- Primary QA viewport: from config (typically 1920px)

## CSS Naming Convention (ACF Field Name Based)

CSS class names derive from ACF field names. Backend and frontend must always match.

| ACF Name | Role | CSS Class |
|----------|------|-----------|
| `hero_banner` | layout | `hero-banner` (section wrapper) |
| `hero_banner_heading` | field | `hero-banner__heading` |
| `hero_banner_image` | field | `hero-banner__image` |

**Rule:** strip layout prefix from field name, replace underscores with hyphens (NO `c-` prefix), use `__` separator for elements.

The `class-map.json` file at `pages/<page-slug>/acf/class-map.json` is the **shared class contract** between template-builder and scss-writer.

## Design System Layer

The design system is the persistent knowledge base that prevents duplication across pages. It lives in `design-system/` and is managed by the `project-orchestrator` agent.

| File | Purpose | Updated by |
|------|---------|-----------|
| `design-system/component-registry.json` | All CSS components with metadata | scss-writer |
| `design-system/acf-layout-registry.json` | All ACF layouts with field schemas | template-builder |
| `design-system/page-memory.json` | Build history per page | project-orchestrator |
| `design-system/design-tokens.json` | Design token registry + drift log | project-orchestrator |

Initialize at project start: if `design-system/` does not exist, create the four registry files as
empty JSON skeletons using the **Write** tool (`{}` or `{ "components": [] }` etc. as appropriate).
There is no init script — Claude creates and maintains these JSON files directly.

**Every agent must check the relevant registry before creating anything.** If a layout or component already exists, do not recreate it.

## Figma cache

The Figma cache lives in `cache/figma/<file_key>/` as plain JSON files. Agents read it with the
**Read** tool and write fetched responses with the **Write** tool — there is no cache script and
nothing host-specific to install.

- **Check status:** Read the cached files under `cache/figma/<file_key>/`; treat them as stale if
  older than the project's TTL (default 1 hour — compare the file's saved timestamp field).
- **Fetch on miss:** the Figma extractor agent fetches via the Figma MCP (URL projects) or parses the
  local `.fig` (ZIP projects), then writes the result into the cache folder with the Write tool.
- **Invalidate:** delete the cache folder's contents and re-fetch.

## Token Optimization — output-summary.md

Each sub-agent creates `output-summary.md` in its output folder. The orchestrator reads summaries, not full files. This minimizes token usage.

| Agent | Summary Location |
|-------|-----------------|
| template-builder | `pages/<slug>/acf/output-summary.md` |
| scss-writer | `pages/<slug>/scss/output-summary.md` |
| qa | `pages/<slug>/qa/output-summary.md` |
| backend | `pages/<slug>/acf/output-summary.md` |

## Safety Checks

```
✅ Am I modifying the homepage? → STOP if yes
✅ Am I creating a new FC field group? → STOP. Add layout to existing group
✅ Does this section already exist as a layout? → REUSE, don't recreate
✅ Am I reading from project-config.json? → All values must come from config
✅ Am I saving output to pages/<page-slug>? → All artifacts go there
✅ Are ACF fields free of default values? → NEVER set default_value
✅ Did I read class-map.json before writing SCSS? → NEVER invent class names
✅ Has Phase 1 QA passed before Phase 2? → NEVER screenshot before code checks pass
```
