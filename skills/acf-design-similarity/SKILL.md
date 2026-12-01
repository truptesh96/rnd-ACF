---
name: acf-design-similarity
description: Evaluates structural similarity between a Figma section and existing components in the design system registry. Returns similarity_score (0-1), component_type, reuse_possible, and suggested_layout. Used by section-analyzer and project-orchestrator to prevent duplicate component creation.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: Design Similarity

This skill evaluates whether a new Figma section is similar enough to an existing component to be reused, extended, or requires a brand-new layout. It is the **primary deduplication mechanism** in the system.

---

## When to Use

Invoke this skill for **every section** before any creation decision:
- During section-analyzer classification
- When planner evaluates layout options
- When backend agent is about to create a new ACF layout
- When frontend agent is about to write a new SCSS file

---

## Evaluation Dimensions

Similarity is scored across 5 dimensions, each weighted:

| Dimension | Weight | What It Checks |
|-----------|--------|---------------|
| Layout structure | 30% | Flex vs grid, column count, full-width vs contained |
| Element types | 30% | Heading, image, repeater, CTA, video, form — what's present |
| Spacing pattern | 15% | Section padding, grid gap, element margins |
| Typography pattern | 15% | Font size scale, weight distribution, heading hierarchy |
| Grid / column structure | 10% | Number of columns, column proportions |

**Total similarity_score = weighted sum (0.0 – 1.0)**

---

## Input

The agent or skill caller must provide:

```json
{
  "section": {
    "name": "Features Grid",
    "figma_screenshot": "pages/about/figma/screenshots/features-grid.png",
    "spec": {
      "layout_type": "grid",
      "columns": 3,
      "elements": ["heading", "icon", "text", "repeater"],
      "has_image": false,
      "has_cta": false,
      "has_repeater": true,
      "repeater_item_elements": ["icon", "title", "description"],
      "padding_top": 80,
      "padding_bottom": 104,
      "grid_gap": 24,
      "heading_size": 50,
      "body_size": 18,
      "background": "white"
    }
  },
  "registry": "design-system/component-registry.json"
}
```

---

## Evaluation Method

**Run the deterministic scorer — do not compute the formula by hand.** The maths below is the
reference spec; the script `scripts/score_similarity.py` (in this skill's folder) implements it
exactly and returns the full result object. Hand-computing a Jaccard or a weighted sum is where
duplicate/incorrect-reuse bugs come from, so always run the script:

```bash
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/acf-design-similarity/scripts/score_similarity.py" \
  --section pages/<slug>/figma/section-spec.json \
  --registry design-system/component-registry.json \
  [--layout-registry design-system/acf-layout-registry.json]
```

`--section` accepts the `{section:{name, spec:{...}}}` object shown under **Input** (or a bare spec).
The script reads the registry, scores the incoming section against every component, and prints the
**Output Format** object (below) to stdout. An empty/missing registry yields
`similarity_score = 0.0`, `decision = "NEW REQUIRED"`. Use the returned `decision` directly.

Steps 1–3 below document the algorithm the script runs; you do not execute them manually.

### Step 1: Read Component Registry

The script reads `--registry` itself. If registry is empty or has no components →
**similarity_score = 0.0**, **reuse_possible = false**, **create new**.

### Step 2: For Each Existing Component, Score Similarity (reference — the script does this)

Compare the incoming section against each registered component:

#### Layout Structure Score (30%)

| Match | Score |
|-------|-------|
| Same layout_type AND same columns | 1.0 |
| Same layout_type, different columns (±1) | 0.6 |
| Compatible layout_type (flex↔grid similar) | 0.4 |
| Different layout_type | 0.0 |

#### Element Types Score (30%)

Calculate Jaccard similarity of element sets:

```
score = |intersection(new_elements, existing_elements)| / |union(new_elements, existing_elements)|
```

Example:
- New section: `[heading, image, cta]`
- Existing: `[heading, image, cta, subheading]`
- Intersection: 3, Union: 4 → score = 0.75

#### Spacing Pattern Score (15%)

```
padding_diff = |new_padding_top - existing_padding_top| + |new_padding_bottom - existing_padding_bottom|
score = max(0, 1 - padding_diff / 200)
```

Within 10px → score ≥ 0.9. More than 100px apart → score = 0.5.

#### Typography Score (15%)

```
heading_size_diff = |new_heading_size - existing_heading_size|
score = max(0, 1 - heading_size_diff / 30)
```

Same heading size → 1.0. Within 6px → ≥ 0.8.

#### Grid/Column Score (10%)

```
if new_columns == existing_columns → 1.0
elif |new_columns - existing_columns| == 1 → 0.5
else → 0.0
```

### Step 3: Compute Final Score

```python
similarity_score = (
  layout_score * 0.30 +
  element_score * 0.30 +
  spacing_score * 0.15 +
  typography_score * 0.15 +
  grid_score * 0.10
)
```

Take the **highest scoring existing component** as the candidate.

### Step 4: Classify Component Type

Identify what category this section belongs to:

| Pattern | Component Type |
|---------|---------------|
| Full-width background + heading + CTA button | `hero` |
| Centered heading + 2-4 column cards/icons | `features` |
| Image left/right + text block | `text-image` |
| Stat counters in a row | `stats` |
| Single CTA block, centered | `cta` |
| Testimonials with image + quote | `testimonial` |
| 3+ column repeater cards | `cards` |
| Accordion / FAQ | `accordion` |
| Full-width video | `video-banner` |
| Navigation bar | `navigation` |
| Footer links grid | `footer` |
| Blog/article listing | `blog-listing` |
| Single column text block | `text-block` |
| Image gallery / masonry | `gallery` |

### Step 5: Determine Reuse Decision

| Similarity Score | Decision | Action |
|-----------------|----------|--------|
| 0.90 – 1.00 | **EXACT MATCH** | Reuse layout as-is. Add to `pages_used[]`. No new files. |
| 0.70 – 0.89 | **COMPATIBLE** | Reuse with `sec_classes` CSS override. No new PHP/SCSS files. |
| 0.50 – 0.69 | **EXTEND** | Create CSS modifier class only (e.g. `.features--alt`). No new PHP template. |
| 0.00 – 0.49 | **NEW REQUIRED** | Create full new layout: ACF fields + PHP template + SCSS. |

---

## Output Format

Return this structured result for every section evaluated:

```json
{
  "section_name": "Features Grid",
  "similarity_score": 0.82,
  "component_type": "features",
  "reuse_possible": true,
  "decision": "COMPATIBLE",
  "suggested_layout": "features_listing",
  "suggested_layout_scss": "sass/blocks/features-listing.scss",
  "confidence": "HIGH",
  "score_breakdown": {
    "layout_structure": 0.90,
    "element_types": 0.75,
    "spacing_pattern": 0.88,
    "typography_pattern": 0.82,
    "grid_columns": 1.00,
    "weighted_total": 0.82
  },
  "reasoning": "Features Grid matches features_listing: same 3-column grid, same heading+icon+text pattern, padding within 5px. Minor visual difference can be handled with sec_classes override.",
  "recommended_action": "Reuse features_listing layout. Apply sec_classes='features--dark' for background color variation. No new ACF fields or PHP template needed."
}
```

---

## Example Evaluations

### Example 1 — Exact Match

**New section:** "Team Members Grid" — 3-col cards with image + name + role
**Existing component:** `team-grid` — 3-col cards with image + name + title
→ `similarity_score: 0.95` → **EXACT MATCH** → reuse `team_grid`

### Example 2 — Compatible

**New section:** "Dark Features" — 3-col cards on dark background with icon + title + text
**Existing component:** `features-listing` — 3-col cards on white with icon + title + text
→ `similarity_score: 0.78` → **COMPATIBLE** → reuse `features_listing` with `sec_classes="features-listing--dark"`

### Example 3 — Extend

**New section:** "2-Column Features" — 2-col cards with icon + title + text
**Existing component:** `features-listing` — 3-col cards
→ `similarity_score: 0.62` → **EXTEND** → add `.features-listing--two-col` CSS modifier only

### Example 4 — New Required

**New section:** "Pricing Table" — 3 pricing tiers with feature list comparison
**No existing component matches**
→ `similarity_score: 0.22` → **NEW REQUIRED** → create `pricing_table` layout from scratch

---

## Integration with Section Analyzer

The section-analyzer MUST invoke this skill for every section before classification:

```
For section [n] — [name]:
1. Extract spec from figma/spec.md
2. Load component-registry.json
3. Apply design-similarity evaluation
4. Use the returned decision (EXACT/COMPATIBLE/EXTEND/NEW) as the classification
5. Include score_breakdown and reasoning in section-analysis.md
```

---

## Rules

- **NEVER** classify a section as NEW REQUIRED without running similarity evaluation first
- **ALWAYS** check the registry — even on the first page (registry may have starter components from theme)
- **Document** the similarity_score and reasoning in section-analysis.md for every section
- **Threshold of 0.7 is the reuse boundary** — above this, find a way to reuse
- **Favor COMPATIBLE over EXTEND** — sec_classes is cheaper than a new CSS modifier class
- **Favor EXTEND over NEW** — adding a modifier is cheaper than a new layout
