---
name: acf-page-structure
description: >-
  ACF-specific delta on top of the shared page-output convention (core-page-structure). Adds the
  acf/ (field definitions) and scss/ (page-specific styles) subfolders, plus the real theme-folder
  output ACF produces (PHP templates, SCSS partials) that Elementor has no equivalent of.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# ACF Page Structure — delta on `core-page-structure`

**Read `core-page-structure` first** — it defines the shared `pages/<page-slug>/{figma/, qa/,
plan.md, wordpress-inspection.json}` convention both pipelines use identically. This skill only
covers what's different (and additional) for ACF: the `acf/` and `scss/` subfolders below, plus a
real theme-folder output convention that Elementor has no equivalent of (Elementor writes page
content to WordPress via the bridge, not to local template/SCSS files).

## Folder Structure

```
pages/
├── website-services/
│   ├── figma/
│   │   ├── screenshots/              # Section PNGs from Figma
│   │   │   ├── 01-hero.png
│   │   │   ├── 02-features.png
│   │   │   └── full-page.png
│   │   ├── images/                   # Extracted image assets
│   │   │   ├── banner-bg.jpg
│   │   │   └── logo-wordpress.png
│   │   ├── data.json                 # Full Figma node JSON for this page
│   │   ├── spec.md                   # Design specification (all values)
│   │   └── tokens.json               # Machine-readable design tokens
│   ├── acf/
│   │   ├── fields.json               # ACF field definitions (NO default values)
│   │   └── import-script.php         # PHP script to register fields
│   ├── scss/
│   │   └── (page-specific SCSS if needed)
│   ├── qa/
│   │   ├── screenshots/              # QA comparison screenshots at 1920px
│   │   │   ├── full-page-1920.png
│   │   │   ├── hero-browser.png
│   │   │   ├── hero-comparison.md
│   │   │   └── assembler-verify.png
│   │   └── report.md                 # Detailed QA report with bugs
│   ├── plan.md                       # Execution plan
│   ├── progress.json                 # Section-by-section progress tracker (enables resume across sessions)
│   ├── section-mapping.json          # User-confirmed section choices
│   └── wordpress-inspection.json     # WordPress field inspection results
│
├── seo-services/
│   ├── figma/
│   ├── acf/
│   ├── qa/
│   └── plan.md
│
└── (other pages...)
```

## Rules

### What goes in `pages/<page-slug>/`
- Figma specs, screenshots, images, tokens
- ACF field definitions and import scripts
- Page-specific SCSS (if any)
- QA screenshots and reports
- Execution plans and section mappings
- WordPress inspection results

### What goes in the THEME folder
- `template-parts/flex-blocks/{layout}.php` — PHP templates (created by template-builder)
- `sass/blocks/{layout}.scss` — SCSS partials (created by scss-writer)
- `sass/components/{component}.scss` — new component styles (if needed)

### What NEVER goes in `pages/`
- Theme-level files (functions.php, page.php, etc.)
- Global styles (base.scss, mixins.scss)

### What NEVER goes in `wp-content/` or theme folder
- Figma data, screenshots, specs
- ACF field JSON definitions
- QA reports and screenshots
- Execution plans

## Configuration

The folder structure is defined in `project-config.json` → `output_structure`:

```json
{
  "output_structure": {
    "root": "pages/",
    "subfolders": {
      "figma": "figma/",
      "figma_screenshots": "figma/screenshots/",
      "figma_images": "figma/images/",
      "figma_data": "figma/data.json",
      "figma_spec": "figma/spec.md",
      "figma_tokens": "figma/tokens.json",
      "acf": "acf/",
      "acf_fields": "acf/fields.json",
      "acf_import_script": "acf/import-script.php",
      "scss": "scss/",
      "qa": "qa/",
      "qa_screenshots": "qa/screenshots/",
      "qa_report": "qa/report.md",
      "plan": "plan.md"
    }
  }
}
```

## Agent Responsibilities

| Agent | Creates in `pages/<page>/` | Creates in Theme |
|-------|---------------------------|-----------------|
| figma-local-extractor | `figma/*` | — |
| figma-design-extractor | `figma/*` | — |
| planner | `plan.md`, `section-mapping.json`, `wordpress-inspection.json` | — |
| acf-field-creator | `acf/*` | — |
| template-builder | — | `template-parts/flex-blocks/*.php` |
| scss-writer | — | `sass/blocks/*.scss` |
| visual-comparator | `qa/screenshots/*-comparison.md` | — |
| frontend-developer | `qa/screenshots/*-browser.png` | coordinates scss-writer |
| page-assembler | `qa/screenshots/assembler-verify.png` | — |
| qa | `qa/report.md`, `qa/screenshots/*` | — |
