---
name: acf-scss-styling
description: SCSS architecture patterns, OOCSS/utility class conventions, CSS custom property design tokens, responsive mixins, container strategy (dynamic Figma canvas width → desktop viewport), and Figma extraction protocol. All project-specific values from project-config.json.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: SCSS Styling

Reusable patterns for SCSS architecture and responsive design. Used by **frontend**, **scss-writer**, and **QA** agents.

## Configuration

Read from `project-config.json`:
- `design.design_tokens.colors` → CSS custom properties
- `design.design_tokens.fonts` → font families
- `design.design_tokens.breakpoints` → responsive breakpoints
- `theme.container_max_width` → container width
- `theme.path` → theme directory path

## SCSS File Structure

```
sass/
├── style.scss          (main entry — imports all)
├── mixins.scss         (fluid-font, minmedia/maxmedia, etc.)
├── base.scss           (CSS reset, :root design tokens, utilities, .wrapper)
├── animations.scss     (ScrollOut animations)
├── blocks/             (per-section styles)
├── components/         (shared components)
└── elements/           (element-level styles)
```

## CSS Methodology: OOCSS / Utility Classes (NOT BEM)

```css
/* Object/utility classes */
.o-flex { display: flex; }
.wid-100 { width: 100%; }
.fw-300 { font-weight: 300; }
.fs50 { /* font size */ }

/* Component classes (c- prefix) */
.banner { }
.features { }

/* Element classes (e- prefix) */
.e-title { }
.e-content { }
```

## Design Tokens (CSS Custom Properties)

Tokens live on `:root` in `sass/base.scss` — values from config:

```scss
:root {
    // Colors from config.design.design_tokens.colors
    --clr-blue: #1638FB;
    --clr-orange: #F35700;
    // etc.
}
```

**Use `var(--clr-blue)` in SCSS — NEVER hardcode hex values.**
**NEVER use SCSS variables for design tokens.**

## Container Strategy (Dynamic Figma Canvas → Desktop Viewport)

**CRITICAL: Never assume 1440px.** Read `figma_canvas_width` from `section-specs.json` for the actual Figma canvas width. Common values: 1280, 1366, 1440, 1920.

This is critical for pixel-perfect implementation:

```scss
.wrapper {
    max-width: clamp(1024px, 90.2083333333vw, 1200px); // from config
    width: 100%;
    margin: 0 auto;
    padding: 0 20px;
}
```

- **Section backgrounds**: stretch full viewport width (on `<section>`)
- **Content**: confined to `.wrapper` at max-width
- **Pixel-perfect**: content inside `.wrapper` matches Figma exactly at container width
- **At 1920px**: `.wrapper` centered, extra space is section background

```scss
.<section-name> {
    // Background stretches full-width (section is full viewport)
    background-color: var(--clr-charcoal);

    .wrapper {
        // Content confined to max-width
        // .wrapper already has max-width from base.scss
    }
}
```

## Typography

- **Font**: from config (e.g., `New Grotesk` for both heading and body)
- Use `fluid-font()` mixin:
  ```scss
  @include fluid-font($min-size, $max-size);
  ```

### fluid-font() Min Value Calculation (When Figma Has Only Desktop)

| Element Type | Ratio | Example: 50px → min |
|-------------|-------|---------------------|
| h1 / hero heading | × 0.56 | 28px |
| h2 / section title | × 0.60 | 30px |
| h3 / card title | × 0.67 | 22px (from 32px) |
| h4-h6 | × 0.75 | — |
| body / paragraph | × 0.78 | 14px (from 18px) |
| small / caption | × 0.85 | 12px (from 14px) |

- `max` = exact Figma desktop value
- `min` = `max × ratio`, rounded to nearest integer, minimum floor 12px
- If Figma has mobile frames: use exact mobile value instead

## Responsive Mixins

```scss
@include minmedia($breakpoint) { }  // Mobile-first (min-width)
@include maxmedia($breakpoint) { }  // Desktop-first (max-width)
```

Breakpoints from config: mobile, tablet, desktop, wide, ultrawide.

## Section Padding (CSS Custom Properties)

From `common-section_settings.php`:
```css
--pt: 40px;           /* mobile */
--pb: 40px;
--pt-tablet: 60px;    /* tablet */
--pb-tablet: 60px;
--pt-desktop: 80px;   /* desktop */
--pb-desktop: 80px;
```

## CSS `gap` vs `margin` (Auto-Layout Accuracy)

**Check `section-specs.json` → `spacingSource` and `grid.layoutMode`:**

- `spacingSource: "auto-layout"` + `layoutMode: "flex"` → Use CSS `gap` (maps 1:1 to Figma `itemSpacing`)
- `spacingSource: "absolute-coordinates"` → Use `margin` on children (gap doesn't map accurately)

```scss
// Auto-layout: use gap
.features__grid { display: flex; flex-wrap: wrap; gap: 32px; }

// Absolute-coordinates: use margin
.features__grid > * { margin-bottom: 32px; margin-right: 24px; }
```

## New Section Styling Pattern

1. Create `sass/blocks/<section>.scss`
2. Import in `sass/blocks/blocks.scss`
3. Use design tokens (`var(--clr-*)`)
4. Use `fluid-font()` for typography
5. Use `minmedia()`/`maxmedia()` for responsive
6. Compile and verify

## Figma Extraction Protocol

Before making ANY style change:
1. Read Figma screenshot from `pages/<page-slug>/figma/screenshots/`
2. Cross-reference Figma spec from `pages/<page-slug>/figma/spec.md`
3. Extract: spacing, typography, colors, shadows, border-radius
4. **NEVER guess — every value from Figma data**

## Vanilla CSS Workflow (when `css_workflow` == "vanilla")

When the project uses vanilla CSS instead of SCSS:

1. **All styles go in `<theme_path>/style.css`** — no separate SCSS files
2. **Each section is wrapped in comment blocks**:
   ```css
   /* --- START: hero-banner --- */
   .hero-banner { ... }
   .hero-banner__heading { ... }
   /* --- END: hero-banner --- */
   ```
3. **CSS variables replace SCSS variables** — define in `:root {}` at the top of `style.css`
4. **No compilation step** — styles are live immediately
5. **Media queries go inside each section block** (not in a separate file):
   ```css
   /* --- START: hero-banner --- */
   .hero-banner { padding: 80px 0; }
   .hero-banner__heading { font-size: 50px; }
   
   @media (max-width: 1023px) {
     .hero-banner { padding: 60px 0; }
     .hero-banner__heading { font-size: 36px; }
   }
   
   @media (max-width: 767px) {
     .hero-banner { padding: 40px 0; }
     .hero-banner__heading { font-size: 28px; }
   }
   /* --- END: hero-banner --- */
   ```
6. **No `@import`, `@include`, or `$variables`** — pure CSS only
7. **Use `clamp()` for fluid typography** instead of `fluid-font()` mixin:
   ```css
   font-size: clamp(28px, 2.5vw + 1rem, 50px);
   ```

### style.css Organization (Vanilla)

```css
/* === Theme: <theme-name> === */

/* --- Variables --- */
:root {
  --clr-primary: #1638FB;
  --clr-dark: #1C1C1C;
  --clr-white: #FFFFFF;
  --ff-primary: 'Montserrat', sans-serif;
  --container-width: 1280px;
}

/* --- Base / Reset --- */
*, *::before, *::after { box-sizing: border-box; }
body { font-family: var(--ff-primary); color: var(--clr-dark); }

/* --- Wrapper --- */
.wrapper { max-width: var(--container-width); width: 100%; margin: 0 auto; padding: 0 20px; }

/* --- Button System --- */
.btn { ... }
.primary-btn { ... }
.secondary-btn { ... }
.large-btn { ... }
.small-btn { ... }

/* --- Utility Classes --- */
.common-padding { padding: 80px 0; }
.common-margin { margin: 80px 0; }

/* --- Sections (one block per layout) --- */
/* --- START: hero-banner --- */
...
/* --- END: hero-banner --- */
```

## Global Button System

Every project must include these base button classes (created by theme-setup agent):

```css
.btn { display: inline-block; font-size: 16px; font-weight: 600; padding: 12px 28px; border-radius: 4px; text-decoration: none; text-align: center; cursor: pointer; border: 2px solid transparent; transition: all 0.3s ease; }
.large-btn { font-size: 18px; padding: 16px 36px; }
.small-btn { font-size: 14px; padding: 8px 20px; }
.primary-btn { background-color: var(--clr-primary); color: var(--clr-white, #fff); border-color: var(--clr-primary); }
.primary-btn:hover { background-color: transparent; color: var(--clr-primary); }
.secondary-btn { background-color: transparent; color: var(--clr-primary); border-color: var(--clr-primary); }
.secondary-btn:hover { background-color: var(--clr-primary); color: var(--clr-white, #fff); }
```

Template usage: `<a href="#" class="btn primary-btn">Learn More</a>`

## Common Utility Classes

```css
.common-padding { padding: 80px 0; }
.common-margin { margin: 80px 0; }
@media (max-width: 1023px) { .common-padding { padding: 60px 0; } .common-margin { margin: 60px 0; } }
@media (max-width: 767px) { .common-padding { padding: 40px 0; } .common-margin { margin: 40px 0; } }
```

## Image Aspect Ratio (CLS Prevention)

When `section-specs.json` provides `aspectRatio` for image elements, always output:
```scss
.image-container {
  aspect-ratio: 4/3;    // From section-specs.json
  object-fit: cover;     // From section-specs.json
  width: 100%;
}
```
This reserves space before image load, improving CLS (Cumulative Layout Shift) scores.

## Rules

- NEVER guess design values
- NEVER hardcode hex colors (use tokens)
- NEVER use SCSS variables for design tokens
- NEVER use BEM naming
- NEVER skip responsive breakpoints
- If SCSS workflow: one SCSS partial per section/component, shallow nesting (max 3 levels)
- If Vanilla workflow: one comment block per section in style.css, use `clamp()` for fluid type
- No `!important` unless documented

### Minified build target (when `theme.minify_assets` is true, the default)

The theme's OWN compiled CSS/JS ships minified (third-party deps already use `.min` files). Produce a
compressed build via Node tooling (`npx`) — cross-platform, no Python:
- **SCSS:** `sass sass/style.scss style.min.css --style=compressed --no-source-map`.
- **Vanilla CSS:** `npx csso style.css -o style.min.css` (or cssnano).
- **JS:** `npx terser assets/js/main.js -o assets/js/main.min.js -c -m`.

The theme enqueues `style.min.css` / `main.min.js` with a `SCRIPT_DEBUG` fallback to the un-minified
files (see `acf-theme-setup`). When `theme.minify_assets` is `false`, skip minification and enqueue the
raw files.

### Reuse globals — no duplicate CSS (HARD RULE)

Before writing any section CSS, **reuse what already exists**. Never re-declare a value that is
already a global token or utility.

1. **Reuse first:** use `var(--clr-*)` tokens, the button system (`.btn`, `.primary-btn`,
   `.secondary-btn`, `.large-btn`, `.small-btn`), spacing utilities (`.common-padding`,
   `.common-margin`), and any existing component/utility class before creating anything new.
2. **One source of truth per token:** do not hardcode a hex that already has a `--clr-*` token; do not
   redefine an existing utility class or selector. No duplicate selectors / duplicate values.
3. **Vanilla specifics:** one `/* --- START/END: <section> --- */` block per section; media queries
   live inside each section block; pure CSS only.
4. **Duplicate-check (run in self-verification):**
   ```bash
   # list hardcoded hex values — each that matches an existing --clr-* value is a violation
   grep -nE "#[0-9a-fA-F]{3,6}" <theme_path>/style.css
   ```
   Replace any hardcoded color that matches an existing token with the `var(--clr-*)` token.
