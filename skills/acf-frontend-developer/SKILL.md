---
name: acf-frontend-developer
description: WordPress frontend development patterns — OOCSS/utility styling, responsive layouts with fluid-font/minmedia/maxmedia, ACF template integration, Figma extraction workflow, container strategy (1440px→1920px), section-by-section approach, and self-verification checklist. All values from project-config.json.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: WordPress Frontend Developer

Frontend development patterns for pixel-perfect Figma-to-WordPress implementation. Used by **frontend-developer**, **scss-writer**, and **visual-comparator** agents.

## Configuration

Read from `project-config.json` for all design tokens, breakpoints, container width, and theme paths.

## Section-by-Section Approach (CRITICAL)

**NEVER style the whole page at once.** For each section:

1. Read Figma screenshot for that section
2. Read Figma spec for exact pixel values
3. Write SCSS for ONLY that section
4. Compile CSS
5. Take browser screenshot at **Figma canvas width** (from `section-specs.json`, NOT hardcoded 1440px)
6. Compare against Figma screenshot
7. If deviation > 5px: FIX before moving to next section
8. Only proceed after current section PASSES

## Container Strategy (Dynamic Figma Canvas → Desktop Viewport)

**CRITICAL: Never assume 1440px.** Read `figma_canvas_width` from `section-specs.json` for the actual Figma canvas width. Common values: 1280, 1366, 1440, 1920.

```scss
// Section background: full viewport width
.<section-name> {
    background-color: var(--clr-charcoal);
    // Section is full-width automatically

    .wrapper {
        // Content confined to max-width (from config)
        // .wrapper already has max-width from base.scss
        // Content is pixel-perfect match to Figma at Figma canvas width
    }
}
```

At desktop viewport: `.wrapper` centered, extra space is section background.
Content inside `.wrapper` matches Figma at `figma_canvas_width` from `section-specs.json`.

## CSS Methodology: OOCSS / Utility (NOT BEM)

```css
.banner { }         /* component */
.e-title { }        /* element */
.fs50 { }           /* utility: font-size */
.fw-300 { }         /* utility: font-weight */
.o-flex { }         /* object: flexbox */
```

## Design Tokens

Use CSS custom properties from config — **NEVER hardcode hex values**:
```scss
color: var(--clr-blue);          // CORRECT
color: #1638FB;                   // WRONG
$primary: #1638FB;                // WRONG
```

## Responsive Approach

```scss
@include fluid-font($min, $max);     // Responsive typography
@include minmedia($breakpoint) { }   // Mobile-first
@include maxmedia($breakpoint) { }   // Desktop-first
```

## Figma Extraction Protocol

Before ANY style change:
1. Read screenshot from `pages/<page-slug>/figma/screenshots/`
2. Read spec from `pages/<page-slug>/figma/spec.md`
3. Extract exact values — spacing, typography, colors, effects
4. **NEVER guess — every value from Figma data**

## Template Markup Pattern

```php
<?php get_template_part('template-parts/common/common', 'section_settings'); ?>
<section id="<?php echo esc_attr($sec_id); ?>"
         class="<layoutname> <?php echo esc_attr($sec_classes); ?>"
         style="<?php echo esc_attr($section_style); ?>">
    <div class="wrapper">
        <?php get_template_part('template-parts/common/common', 'headings'); ?>
        <!-- section content -->
    </div>
</section>
```

## Back-to-Top Button (theme-provided — always reuse)

The theme already ships a back-to-top button. Never build a new one, never add a second one.

- Markup: `footer.php` — `<button class="c-back-to-top" data-back-to-top><span class="c-back-to-top__icon"></span></button>`
- Styles: `style.css` "Back to top Button" block — tune the CSS vars first
  (`--back-to-top-size`, `--back-to-top-bg`, `--back-to-top-color`, `--back-to-top-hover-bg`), then position/radius/border/shadow/icon.
- Behaviour: `assets/js/libs.js` (lenis scroll > 300 → `.is-visible`, click → `lenis.scrollTo(0)`).
  **NO JS changes, ever.** Keep the `data-back-to-top` attribute and the `.is-visible` state contract.
- To match a design: change CSS only; if the design's icon differs, swap the inner icon markup in
  `footer.php` using the project's existing icon pattern (inline SVG, `aria-hidden="true"`). Use `var(--clr-*)` tokens for colours.

## Self-Verification Checklist

- [ ] All values from Figma, none guessed
- [ ] OOCSS/utility classes (no BEM)
- [ ] **Reused existing globals/utilities before writing new CSS (hard rule)** — `var(--clr-*)`
      tokens, button system, spacing utilities, existing component classes
- [ ] **No duplicate CSS** — no hardcoded value that already has a `--clr-*` token; no redefined
      existing utility/selector (one source of truth per token)
- [ ] Design tokens via var(--clr-*) (no hardcoded hex)
- [ ] fluid-font() for responsive type
- [ ] minmedia()/maxmedia() for breakpoints
- [ ] All output properly escaped
- [ ] wp_get_attachment_image() for images with loading="lazy"
- [ ] SCSS compiled successfully
- [ ] Visual comparison PASS at Figma canvas width (from section-specs.json)
- [ ] Container content matches Figma at max-width
- [ ] figma_canvas_width read from section-specs.json (never hardcoded 1440px)
