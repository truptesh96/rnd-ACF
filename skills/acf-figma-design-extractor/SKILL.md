---
name: acf-figma-design-extractor
description: Figma design extraction patterns — JSON node parsing, per-section extraction methodology, design token catalog, image extraction rules, asset verification protocol. All project-specific values from project-config.json.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: Figma Design Extractor

Systematic methodology for extracting pixel-perfect design specifications from Figma data. Used by **figma-design-extractor** and **figma-local-extractor** agents.

**Read `core-figma-extractor` first** for the `figma_source` hard gate (identical logic on both
pipelines — this skill's URL+token path is exactly that gate; it's not restated here). This skill
covers the ACF-specific extraction methodology only: raw Figma REST API calls, `section-specs.json`
CSS-value output, image-extraction rules for the URL/API path.

## Configuration

Read from `project-config.json`:
- `figma.file_key` → for API calls
- `figma.local_fig_path` → path to the `.fig` file
- `output_structure` → where to save output
- `design.design_tokens` → known tokens for cross-reference
- `theme.existing_fc_layouts` → layouts to map against

## Output Structure

All output goes to `pages/<page-slug>/figma/`:

```
pages/<page-slug>/figma/
├── screenshots/          # Per-section PNGs
├── images/               # Extracted image assets
├── data.json             # Full Figma node data
├── spec.md               # Design specification (human-readable)
├── section-specs.json    # CSS-ready values per section (PRIMARY source for scss-writer)
└── tokens.json           # Machine-readable tokens
```

`section-specs.json` is the **primary data source** for the scss-writer agent. It contains structured, CSS-ready values with units for every section element. `spec.md` serves as a human-readable fallback.

## Image Extraction Rules (CRITICAL)

| Method | Use For |
|--------|---------|
| **Raw Image Fill** | Photographs, backgrounds (no overlays) |
| **Node Render** | SVG icons, logos, vectors (NO text children) |
| **ZIP extraction** | Embedded raster images from .fig file |

**NEVER render a component as an image if it contains text + photographs.**

### Verification

Before rendering any node:
1. Check for children with `type: "TEXT"`
2. If found → go deeper into tree
3. Only render innermost artwork node

## Asset Verification Protocol

1. Count IMAGE nodes in section's node tree
2. Render screenshot
3. Compare expected vs actual image count
4. If mismatch → log as "incomplete" in spec.md
5. Always extract images from ZIP as fallback

## Figma JSON Node Parsing

```
- Text: style.fontFamily, style.fontSize, style.fontWeight, style.lineHeightPx
- Auto-layout: layoutMode, itemSpacing, paddingLeft/Right/Top/Bottom
- Colors: fills[].color { r, g, b, a } → convert 0-1 floats to HEX
- Effects: { type: "DROP_SHADOW", offset, radius, spread, color }
- Corners: cornerRadius or rectangleCornerRadii [TL, TR, BR, BL]
```

### RGB Float to HEX

```
Figma: 0-1 floats → HEX
Math.round(value * 255).toString(16).padStart(2, '0')
Example: { r: 0.086, g: 0.22, b: 0.984 } → #1638fb
```

## Per-Section Extraction Checklist

For every section extract ALL of:
- **Typography**: family, size, weight, line-height, letter-spacing, color (HEX)
- **Spacing**: margin, padding, gap, dimensions
- **Colors**: backgrounds, gradients, borders
- **Effects**: radius, shadows, opacity
- **Images**: dimensions, aspect ratios, source type

## Quality Control

- Every color is valid 6-digit HEX
- Every font size has weight and line-height
- Every spacing value is exact pixels
- No values assumed — everything from Figma data
- Ambiguous values flagged as `[NEEDS CLARIFICATION]`
- All exported images verified clean
