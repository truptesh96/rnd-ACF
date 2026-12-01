---
name: acf-section-specs-schema
description: Canonical JSON Schema contract for section-specs.json — the primary data handoff between Figma extractors and SCSS writers. Both producers (figma-design-extractor, figma-local-extractor) and consumers (scss-writer, frontend-developer, visual-comparator) MUST validate against this schema. All project-specific values from project-config.json.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: section-specs.json Schema Contract

This skill defines the **canonical schema** for `section-specs.json` — the primary structured data file that passes Figma design specifications from extractors to styling agents.

## Why This Schema Exists

Without a strict contract, the extractor may output fields the SCSS writer doesn't expect (or omit fields it needs). This causes silent failures where the SCSS writer guesses values instead of using extracted data — the #1 root cause of Figma-to-code mismatch.

## Who Uses This

| Role | Agent | How |
|------|-------|-----|
| **Producer** | `figma-design-extractor`, `figma-local-extractor` | Generates the file, validates output before saving |
| **Consumer** | `scss-writer`, `frontend-developer`, `visual-comparator`, `qa` | Reads the file, validates input before using |

## File Location

```
pages/<page-slug>/figma/section-specs.json
```

## Schema Definition

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "type": "object",
  "required": ["figma_canvas_width", "sections"],
  "properties": {
    "figma_canvas_width": {
      "type": "integer",
      "description": "Actual Figma frame width in pixels (e.g. 1440, 1280, 1920). Extracted from the top-level frame's absoluteBoundingBox.width. NEVER hardcode — always read from Figma data."
    },
    "figma_canvas_height": {
      "type": "integer",
      "description": "Actual Figma frame height in pixels. Optional but useful for full-page comparisons."
    },
    "page_slug": {
      "type": "string",
      "description": "The page slug this spec belongs to (e.g. 'about', 'services')."
    },
    "extracted_at": {
      "type": "string",
      "format": "date-time",
      "description": "ISO 8601 timestamp of when extraction was performed."
    },
    "sections": {
      "type": "object",
      "description": "Map of layout_name to section specification.",
      "additionalProperties": {
        "$ref": "#/$defs/section"
      }
    }
  },
  "$defs": {
    "section": {
      "type": "object",
      "required": ["spacingSource", "section", "elements"],
      "properties": {
        "spacingSource": {
          "type": "string",
          "enum": ["auto-layout", "absolute-coordinates"],
          "description": "How spacing values were derived. 'auto-layout' = exact CSS values from Figma auto-layout properties. 'absolute-coordinates' = derived from coordinate math (approximate)."
        },
        "figmaNodeId": {
          "type": "string",
          "description": "Figma node ID for this section (for traceability)."
        },
        "screenshotFile": {
          "type": "string",
          "description": "Relative path to the section screenshot (e.g. 'screenshots/01-hero.png')."
        },
        "section": {
          "$ref": "#/$defs/sectionStyles",
          "description": "Section-level (wrapper) CSS properties."
        },
        "elements": {
          "type": "object",
          "description": "Map of element name to its CSS properties. Keys should match the semantic role (heading, subheading, image, button, card, etc.).",
          "additionalProperties": {
            "$ref": "#/$defs/elementStyles"
          }
        },
        "grid": {
          "$ref": "#/$defs/gridSpec",
          "description": "Grid/layout specification for the section's content area."
        },
        "responsive": {
          "type": "object",
          "description": "Breakpoint-specific overrides, keyed by breakpoint width (e.g. '768', '375'). Only present if Figma has frames at these widths.",
          "additionalProperties": {
            "type": "object",
            "description": "Partial section spec with overrides for this breakpoint. Same structure as section root, but all fields optional."
          }
        }
      }
    },
    "sectionStyles": {
      "type": "object",
      "properties": {
        "paddingTop": { "$ref": "#/$defs/cssValue" },
        "paddingBottom": { "$ref": "#/$defs/cssValue" },
        "paddingLeft": { "$ref": "#/$defs/cssValue" },
        "paddingRight": { "$ref": "#/$defs/cssValue" },
        "backgroundColor": { "$ref": "#/$defs/cssColor" },
        "backgroundImage": { "type": ["string", "null"] },
        "backgroundGradient": { "type": ["string", "null"] },
        "minHeight": { "$ref": "#/$defs/cssValue" },
        "overflow": { "type": "string" }
      }
    },
    "elementStyles": {
      "type": "object",
      "description": "CSS-ready properties for an element. Every numeric value MUST include its CSS unit.",
      "properties": {
        "fontFamily": { "type": ["string", "null"] },
        "fontSize": { "$ref": "#/$defs/cssValue" },
        "fontWeight": { "type": ["string", "integer", "null"] },
        "lineHeight": { "$ref": "#/$defs/cssValue" },
        "letterSpacing": { "$ref": "#/$defs/cssValue" },
        "textTransform": { "type": ["string", "null"] },
        "textAlign": { "type": ["string", "null"] },
        "color": { "$ref": "#/$defs/cssColor" },
        "backgroundColor": { "$ref": "#/$defs/cssColor" },
        "width": { "$ref": "#/$defs/cssValue" },
        "height": { "$ref": "#/$defs/cssValue" },
        "maxWidth": { "$ref": "#/$defs/cssValue" },
        "aspectRatio": { "type": ["string", "null"], "description": "CSS aspect-ratio value (e.g. '16/9', '4/3')." },
        "marginTop": { "$ref": "#/$defs/cssValue" },
        "marginBottom": { "$ref": "#/$defs/cssValue" },
        "marginLeft": { "$ref": "#/$defs/cssValue" },
        "marginRight": { "$ref": "#/$defs/cssValue" },
        "paddingTop": { "$ref": "#/$defs/cssValue" },
        "paddingBottom": { "$ref": "#/$defs/cssValue" },
        "paddingLeft": { "$ref": "#/$defs/cssValue" },
        "paddingRight": { "$ref": "#/$defs/cssValue" },
        "gap": { "$ref": "#/$defs/cssValue" },
        "borderRadius": { "$ref": "#/$defs/cssValue" },
        "borderWidth": { "$ref": "#/$defs/cssValue" },
        "borderColor": { "$ref": "#/$defs/cssColor" },
        "borderStyle": { "type": ["string", "null"] },
        "boxShadow": { "type": ["string", "null"] },
        "opacity": { "type": ["number", "null"] },
        "objectFit": { "type": ["string", "null"] },
        "display": { "type": ["string", "null"] },
        "flexDirection": { "type": ["string", "null"] },
        "alignItems": { "type": ["string", "null"] },
        "justifyContent": { "type": ["string", "null"] }
      }
    },
    "gridSpec": {
      "type": "object",
      "properties": {
        "columns": { "type": "integer", "description": "Number of columns in the grid." },
        "gap": { "$ref": "#/$defs/cssValue" },
        "rowGap": { "$ref": "#/$defs/cssValue" },
        "columnGap": { "$ref": "#/$defs/cssValue" },
        "itemMinWidth": { "$ref": "#/$defs/cssValue" },
        "layoutMode": {
          "type": "string",
          "enum": ["flex", "grid", "absolute"],
          "description": "CSS layout strategy derived from Figma. 'flex' for auto-layout, 'grid' for explicit grids, 'absolute' for positioned layouts."
        }
      }
    },
    "cssValue": {
      "type": ["string", "null"],
      "description": "A CSS value WITH unit. Examples: '80px', '1.5em', '100%', '16/9'. NEVER a raw number without unit."
    },
    "cssColor": {
      "type": ["string", "null"],
      "description": "A CSS color value. MUST be 6-digit HEX (e.g. '#1C1C1C'). Use 8-digit HEX for colors with opacity (e.g. '#1C1C1C80'). Use null if not extractable."
    }
  }
}
```

## Validation Rules

### For Producers (Extractors)

Before writing `section-specs.json`, validate:

1. **`figma_canvas_width` is an integer** — extracted from the top-level frame's `absoluteBoundingBox.width`, NOT hardcoded
2. **Every section has `spacingSource`** — either `"auto-layout"` or `"absolute-coordinates"`
3. **Every CSS value includes its unit** — `"80px"` not `80`, `"100%"` not `100`
4. **Colors are 6-digit HEX** — `"#1C1C1C"` not `"rgb(28,28,28)"` or `"#1C1C1C"` (3-digit `#ccc` is also invalid)
5. **Use `null` for unextractable values** — never guess, never omit the key silently
6. **`grid.layoutMode` must be set** — `"flex"` for auto-layout sections, `"grid"` for explicit grids, `"absolute"` for positioned layouts
7. **`grid.gap` must be set for auto-layout sections** — this is the `itemSpacing` from Figma, maps directly to CSS `gap`

### For Consumers (SCSS Writer, Frontend Developer)

Before using `section-specs.json`, validate:

1. **File exists** — if not, STOP and report to the orchestrator
2. **`figma_canvas_width` exists and is > 0** — use this for viewport matching, NOT a hardcoded 1440px
3. **Section entry exists for current layout** — if missing, fall back to `spec.md`
4. **Check `spacingSource`** — apply appropriate tolerance (5px for auto-layout, 10px for absolute-coordinates)
5. **Check for `responsive` overrides** — if present for a breakpoint, use exact values instead of ratio-table calculations
6. **Use `grid.gap` for auto-layout sections** — prefer CSS `gap` property over `margin` when `grid.layoutMode` is `"flex"`

## Example: Complete section-specs.json

```json
{
  "figma_canvas_width": 1440,
  "figma_canvas_height": 5200,
  "page_slug": "about",
  "extracted_at": "2025-03-15T10:30:00Z",
  "sections": {
    "hero_banner": {
      "spacingSource": "auto-layout",
      "figmaNodeId": "1234:5678",
      "screenshotFile": "screenshots/01-hero-banner.png",
      "section": {
        "paddingTop": "120px",
        "paddingBottom": "80px",
        "backgroundColor": "#1C1C1C"
      },
      "elements": {
        "heading": {
          "fontFamily": "Montserrat",
          "fontSize": "56px",
          "fontWeight": "700",
          "lineHeight": "64px",
          "letterSpacing": "-0.5px",
          "textTransform": "none",
          "color": "#FFFFFF",
          "marginBottom": "24px",
          "maxWidth": "720px"
        },
        "subheading": {
          "fontFamily": "Montserrat",
          "fontSize": "20px",
          "fontWeight": "400",
          "lineHeight": "32px",
          "color": "#CCCCCC",
          "marginBottom": "40px",
          "maxWidth": "600px"
        },
        "button": {
          "fontSize": "16px",
          "fontWeight": "600",
          "paddingTop": "14px",
          "paddingBottom": "14px",
          "paddingLeft": "32px",
          "paddingRight": "32px",
          "borderRadius": "6px",
          "backgroundColor": "#1638FB",
          "color": "#FFFFFF"
        },
        "background_image": {
          "width": "100%",
          "height": "100%",
          "objectFit": "cover",
          "opacity": 0.3
        }
      },
      "grid": {
        "layoutMode": "flex",
        "columns": 1,
        "gap": "24px"
      },
      "responsive": {
        "768": {
          "section": {
            "paddingTop": "80px",
            "paddingBottom": "60px"
          },
          "elements": {
            "heading": {
              "fontSize": "40px",
              "lineHeight": "48px"
            },
            "subheading": {
              "fontSize": "18px",
              "lineHeight": "28px"
            }
          }
        },
        "375": {
          "section": {
            "paddingTop": "60px",
            "paddingBottom": "40px"
          },
          "elements": {
            "heading": {
              "fontSize": "32px",
              "lineHeight": "38px"
            }
          }
        }
      }
    },
    "features_grid": {
      "spacingSource": "absolute-coordinates",
      "figmaNodeId": "1234:9012",
      "screenshotFile": "screenshots/02-features-grid.png",
      "section": {
        "paddingTop": "96px",
        "paddingBottom": "96px",
        "backgroundColor": "#FFFFFF"
      },
      "elements": {
        "heading": {
          "fontFamily": "Montserrat",
          "fontSize": "42px",
          "fontWeight": "700",
          "lineHeight": "50px",
          "color": "#1C1C1C",
          "marginBottom": "48px",
          "textAlign": "center"
        },
        "card_title": {
          "fontSize": "22px",
          "fontWeight": "600",
          "lineHeight": "28px",
          "color": "#1C1C1C",
          "marginBottom": "12px"
        },
        "card_description": {
          "fontSize": "16px",
          "fontWeight": "400",
          "lineHeight": "26px",
          "color": "#666666"
        },
        "card_image": {
          "width": "100%",
          "aspectRatio": "4/3",
          "borderRadius": "8px",
          "objectFit": "cover",
          "marginBottom": "20px"
        }
      },
      "grid": {
        "layoutMode": "flex",
        "columns": 3,
        "gap": "32px",
        "rowGap": "40px"
      }
    }
  }
}
```

## Migration Notes

If an existing `section-specs.json` was generated before this schema was adopted:

1. Check for `figma_canvas_width` — if missing, add it by reading from the Figma API (`absoluteBoundingBox.width` of the top-level frame)
2. Check for `grid.layoutMode` — if missing, infer from `spacingSource`: `"auto-layout"` → `"flex"`, `"absolute-coordinates"` → `"absolute"`
3. Check for `grid.gap` — if missing but `spacingSource` is `"auto-layout"`, extract `itemSpacing` from the Figma node
4. Add `responsive` block if Figma mobile/tablet frames exist
