---
name: acf-figma-local-extractor
description: Generic local Figma extraction — parses any .fig file offline, auto-discovers all fonts, colors, spacing, pages, sections. Uses user-provided full-page PNG for pixel-perfect section screenshots (auto-cropped). Extracts images with proper extensions, hash→name mapping, and WordPress media library deduplication. All output to pages/<page-slug>/figma/. Zero API calls. All config from project-config.json.
user_invocable: true
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: Local Figma Extractor (ACF)

Extract design specs from **any** `.fig` file entirely offline. No Figma API needed. No hardcoded
values — everything auto-discovered from the Figma data.

**Read `core-figma-extractor` first** — it covers the `figma_source` hard gate AND the full shared
ZIP/local extraction mechanics (screenshot cropping, header/footer handling, image extraction,
media dedup, tools used) that this skill's implementation is ~95% identical to
`elementor-figma-local-extractor` on. Nothing in that mechanical pipeline differs for ACF.

## What's ACF-specific here

- **Configuration** — reads `figma.local_fig_path`, `output_structure`, `image_deduplication` from
  `project-config.json`, same keys `core-figma-extractor` documents generically.
- **Output** — the extracted `tokens.json`/`spec.md` feed the ACF-specific
  `acf-figma-design-extractor` skill's `section-specs.json` CSS-value schema (not a widget-typed IR
  — ACF has no widget concept), consumed downstream by the scss-writer/template-builder agents.
- **Agent** — the **acf-figma-local-extractor** agent automates this. Invoke with a page name to
  extract that page + generate the design system, or `"full"` to extract ALL pages.

For everything else (screenshot cropping, dedup, tools, header/footer handling), see
`core-figma-extractor` — this file does not repeat it.
