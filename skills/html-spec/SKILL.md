---
name: html-spec
description: Defines the site-spec.json contract — the single source of truth the whole HTML→ACF pipeline reads — and how to extract it from raw HTML (verbatim DOM fragments, field inference, anchors, JS hooks, tokens). Used by the html-parser agent; read it before writing or consuming a spec.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# The Site Spec Contract

`spec/site-spec.json` is the **single source of truth**. Downstream agents (html-acf-planner,
html-acf-builder, html-php-writer, html-theme-assembler, html-qa) read the spec — never the
raw HTML — with ONE exception: html-php-writer reads the **fragment files**, which are part of
the spec. The user reviews the spec before any planning or generation begins.

## Directory layout produced by the parser

```
spec/
  site-spec.json            # the contract below
  fragments/
    shared/header.html      # verbatim outerHTML, byte-faithful to the source
    shared/footer.html
    {page-slug}/{NN}-{section-id}.html   # NN = 0-based order on the page
docs/
  spec-review.md            # human-readable summary for the user review gate
```

## site-spec.json schema

```jsonc
{
  "meta": {
    "project": "bloomandbath",        // derived from zip/brand
    "brand": "Bloom & Bath",
    "prefix": "bloom",                // short slug for ACF group keys — flag for confirmation
    "source_dir": "source/",
    "pages_count": 6, "sections_count": 33
  },
  "tokens": {                          // from :root / repeated CSS values
    "fonts": {"display": "Fraunces", "body": "Hanken Grotesk", "loading": "google-fonts|local"},
    "colors": {"paper": "#F4EFE7", "...": "..."},
    "canvas_classes": ["s-paper", "s-cream", "s-sand"],  // per-section background system, if any
    "breakpoints": [1200, 992, 768, 480],  // the source's real @media widths, seeded from
                                           // source/html/tokens.json (extraction layer) and
                                           // verified against the CSS — QA/audit viewports
                                           // derive from these, never from hardcoded defaults
    "notes": "radii, hairlines, motion easing — anything a css/theme step must not lose"
  },
  "assets": {
    "css": ["assets/css/styles.css"],
    "js": ["assets/js/main.js", "assets/js/motion.js", "assets/js/vendor/gsap.min.js"],
    "images": [{"path": "assets/images/logo.png", "alt": "…", "used_in": ["shared/header", "home/00-home-hero"]}]
  },
  "js_hooks": [                        // every selector/class/attribute JS depends on
    {"hook": "[data-reveal]", "source": "motion.js", "rule": "scroll reveal — keep attribute placement exactly"},
    {"hook": ".acc-item > .acc-q", "source": "main.js", "rule": "accordion — keep markup shape"}
  ],
  "anchors": [                         // full in-page navigation trace
    {"target": "#contact-faq", "sources": ["footer FAQ link (all pages)"], "cross_page": true}
  ],
  "shared": {
    "header": {"fragment": "spec/fragments/shared/header.html", "nav": [{"label": "Home", "href": "index.html"}], "identical_on": ["all"]},
    "footer": {"fragment": "spec/fragments/shared/footer.html", "menus": {"explore": ["…"]}, "identical_on": ["all"]}
  },
  "forms": [
    {"page": "contact", "section": "contact-split", "fields": [{"type": "text", "name": "name", "label": "…", "placeholder": "…"}],
     "submit_label": "Send message", "notes": "data-noop in source; delivery → forms plugin"}
  ],
  "placeholders": ["[CONFIRM: price]", "[Client to supply …]"],   // every occurrence, carried verbatim
  "pages": [
    {
      "file": "index.html", "slug": "home", "title": "…", "body_classes": ["…"],
      "sections": [
        {
          "id": "home-hero",              // source id / data-section-id, or generated pos-NN
          "index": 0,
          "fragment": "spec/fragments/home/00-home-hero.html",
          "tag": "section", "classes": ["hero", "s-paper"],
          "anchor_target": false,          // is this section a hash-link target?
          "fields": [                      // inferred CMS-editable content
            {"name": "eyebrow", "type": "text", "sample": "…", "selector": ".eyebrow"},
            {"name": "headline", "type": "text", "sample": "…", "selector": "h1", "notes": "contains .accent-word spans — restricted-HTML text"},
            {"name": "media", "type": "image", "sample": "assets/images/home-hero-main.jpg", "selector": ".hero-media img"}
          ],
          "repeats": [                     // sibling repetition → repeater candidates
            {"name": "buttons", "selector": ".btn-row a", "count": 2,
             "fields": [{"name": "label", "type": "text", "sample": "Shop the range"},
                        {"name": "url", "type": "link", "sample": "shop.html"}]}   // samples from the FIRST item
          ],
          "js_hooks": ["[data-reveal]"],   // hooks present in THIS section
          "notes": "anything structural the planner/html-php-writer must know"
        }
      ]
    }
  ]
}
```

## Extraction rules

1. **Fragments are verbatim.** Save each section's outerHTML byte-for-byte — no reformatting,
   no attribute reordering, no comment stripping. Fidelity of the final site depends on these
   files. Use `scripts/slice_sections.py` (stdlib-only):
   ```bash
   python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-spec/scripts/slice_sections.py" source/index.html spec/fragments/home/
   # prints JSON [{id, tag, classes, file}] — sections found by data-section-id / id, else body children
   ```
   Spot-check at least one fragment per page against the source with `diff <(…) <(…)` or by eye.
2. **Section identity**: prefer `data-section-id`, then `id`, else `pos-{NN}`. Header/footer are
   extracted once into `shared/` and compared across pages (`identical_on` records byte-equality;
   near-duplicates get a note describing the delta).
3. **Field inference**: semantic names from role/hierarchy (`heading`, `subheading`, `cta_label`,
   `items`) — NEVER from content text. Record a `sample` (the verbatim source content, truncated
   to ~120 chars) and a `selector` so html-php-writer can locate the node in the fragment.
4. **Repeats**: ≥2 structurally-identical siblings → a `repeats` entry with per-item fields and
   the observed count. Each per-item field carries a `sample` from the FIRST item (verbatim,
   same ~120-char truncation) — the editability coverage checker needs it to prove repeated
   content is seeded, not hardcoded. Nested repetition is recorded but flagged (ACF one-level
   nesting limit).
5. **Anchors**: record every `id` that is a hash-link target and every `href="#…"` source,
   including cross-page (`page.html#id`) links. These become editor-controlled `anchor` fields.
6. **JS hooks**: read every JS file; list each selector/class/`data-*` attribute it queries, with
   a one-line rule for what templates must preserve. Note animation timing (matters for QA
   screenshots) and any `no-js` class handling on `<html>`.
7. **Tokens**: pull `:root` custom properties and any per-section background/theme class system.
8. **Forms**: capture designed copy completely (labels, placeholders, options, submit text,
   status/routing notes). Delivery is a forms plugin — flag it, never model submission in ACF.
9. **Placeholders**: collect every `[CONFIRM…]` / `[TBD…]` / lorem-like marker. They are carried
   verbatim through the entire pipeline — content is never invented.

## Validation before handing off

- `python3 -c "import json; json.load(open('spec/site-spec.json'))"`
- Every `fragment` path in the spec exists on disk; every section of every page appears exactly
  once; fragment count == sections_count (+2 shared).
- Every image in `assets.images` exists in the source; every section `fields[].sample` image
  path exists.
- Write `docs/spec-review.md`: per-page section list with one-line descriptions, cross-page
  repeat candidates, anchor map, token summary, forms, open questions. This is what the user
  approves at the review gate.
