---
name: html-design-normalization
description: >-
  Builder-independent per-page design contract that both HTML and (eventually) Figma sources are
  meant to converge on: the pages/<slug>/design/ blueprint written by the html-project-extractor
  agent (Task 11) after page-list checkpoint + homepage confirmation, and read by the future
  Elementor/ACF builder-specific planners (specs B/C, not yet written). Covers
  the sections.json schema exactly as validate_html_blueprint.py enforces it, the agent-driven
  section discovery + classification step, shared-region reuse rules, and the homepage-guard exception.
  Elementor/ACF-specific decisions (widget mapping, ACF layout/content-source) are explicitly out
  of scope here — deferred to specs B/C. Read builder-skills/html-project-extractor/SKILL.md (Task 9)
  first; that skill covers the project-wide source/html/ manifest this one does not duplicate.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# HTML Design Normalization — per-page blueprint contract

This skill documents the **per-page** normalized design blueprint under `pages/<slug>/design/` —
the file tree the `html-project-extractor` agent (Task 11, `builder-agents/html-project-extractor.md`)
writes for a page the developer has selected to build, and that a future builder-specific planner
(Elementor/ACF specs B/C, not yet written) reads. It is the point where the HTML pipeline and the (eventual)
Figma pipeline are meant to converge on one shape: whichever source produced the design, the
builder planner downstream should be able to read the same `pages/<slug>/design/` contract.

This is **not** the project-wide manifest. For `source/html/` (the five deterministic scripts,
`pages.json`, `tokens.json`, `assets.json`, `shared-regions.json` at project scope), read
`builder-skills/html-project-extractor/SKILL.md` (Task 9) first — this skill does not repeat that content.

## Pipeline position

```
source/html/ manifest (html-project-extractor skill, Task 9)
  → page-list checkpoint + homepage confirmation (html-project-extractor AGENT, Task 11)
  → [this skill: per-page normalized blueprint, pages/<slug>/design/]
  → builder-specific planning (Elementor/ACF specs B/C, not yet written)
```

Everything left of `[this skill]` is either the deterministic scripts (Task 9) or the extractor
agent's checkpoint UX (Task 11 — built; its report-and-stop flow is out of scope here, see
`builder-agents/html-project-extractor.md`). Everything right of it — actually
mapping a `sections.json` entry to an Elementor widget or an ACF flexible-content layout — is out
of scope for this skill entirely; see "What this does NOT cover" below.

## The per-page blueprint file tree

Written only for a page the developer has selected to build, after the page-list checkpoint and
homepage confirmation (Task 11), following the existing `pages/<slug>/` convention documented in
`skills/core-page-structure/SKILL.md` — read that skill for the shared-across-builders rule; this
skill only adds the `design/` subfolder on top of it:

```
pages/<slug>/design/
├── page.json            # slug, title, source file, homepage flag
├── blueprint.json        # ordered list of normalized sections (same content as sections.json,
│                          # this is the ordering/summary view a planner reads first)
├── sections.json         # the full per-section schema -- validate_html_blueprint.py's gate
├── tokens.json            # page-scoped view of source/html/tokens.json
├── responsive.json        # per-section breakpoint behavior (stack/columns/gap)
├── assets.json            # only the assets THIS page actually references (a subset of
│                          # source/html/assets.json)
├── shared-regions.json    # copy of source/html/shared-regions.json's header/footer structure,
│                          # for the builder planner to decide reuse (see "Shared-region reuse
│                          # rules" below)
└── screenshots/           # NOT YET POPULATED -- html-visual-reference-builder agent (Task 12)
    ├── desktop.png
    ├── tablet.png
    └── mobile.png
```

`sections.json` is the file `validate_html_blueprint.py` actually validates — it is the gate.
`blueprint.json` is a convenience ordering/summary view over the same section data for a planner
to read first; this skill does not define a separate validated schema for it beyond "same content,
ordered."

## `sections.json` entry schema

This is the real, enforced schema — grounded directly in `scripts/validate_html_blueprint.py`
(`REQUIRED_SECTION_FIELDS`, `_validate_section`, `_validate_style`, `_resolve_token_ref`), not an
independent description of it. Every entry in the `sections.json` list must be an object with these
10 required fields:

| Field | Purpose | Real validation rule |
|---|---|---|
| `id` | Unique section identifier | Must be present. Used only to label other errors (`section '<id>': ...`) if missing, falls back to the literal string `"<missing id>"`. |
| `type` | Structural/content type | Must be present. No enum enforced by the validator. |
| `semantic_role` | What the section *is* (see classification below) | Must be present. No enum enforced by the validator — see the example vocabulary below. |
| `source_selector` | CSS selector into the original HTML this section came from | Must be present. Not otherwise validated (no existence check against the source HTML). |
| `heading` | Section heading text (or `null`/empty if none) | Must be present as a key. |
| `content_source` | Where the section's content comes from | Must be present, **and must equal exactly `"static"`** — any other value (e.g. `"dynamic"`) is a hard validation error. |
| `repeat_count` | How many times this section's pattern repeats (e.g. card count) | Must be present. No type/range check enforced. |
| `layout` | Layout shape (see convention below) | Must be present, **and if present must be an object (dict)** — no further shape enforced. |
| `style` | Visual style declarations, literal or token references | Must be present, **and must be an object (dict)**; see token-resolution rule below. |
| `responsive` | Per-breakpoint behavior (see convention below) | Must be present, **and if present must be an object (dict)** — no further shape enforced. |

A section entry that is not itself a JSON object (e.g. a string or number in the list) is reported
as `"section entry is not an object"` and none of its fields are checked further.

### `content_source` must be `"static"` at this layer

HTML has no CMS — every section's content comes from the static markup the extractor read. Whether
a section's content should become a *dynamic* ACF field (vs. hardcoded static markup) is a
builder-specific (ACF) decision made later, by spec C's planner — not here. `sections.json` at this
layer is not permitted to claim `"dynamic"`; `validate_html_blueprint.py` hard-fails any value other
than the literal string `"static"`.

### `style` values: token references vs. literals

A `style` value counts as a **token reference** if and only if the string contains a `.`.
Resolution walks the dot-path as nested dict keys into the page's `tokens.json` — e.g.
`"colors.primary"` resolves via `tokens["colors"]["primary"]`. If any segment of the path is
missing, or resolves to `None`, the reference is unresolved and is a hard validation error
(`style.<key> references unresolved token path '<value>'`).

A string **without** a `.` (e.g. a literal hex color `"#ffffff"`, or any other raw CSS value) is
never treated as a reference and is never checked against `tokens.json` at all.

This is exactly `_resolve_token_ref`/`_validate_style`'s real behavior — there is **no `"global.*"`
token namespace** in this layer. An earlier illustrative mega-spec sketch suggested one; the real
`tokens.json` (produced by `parse_css_tokens.py`, Task 9) has no `global` key. Its actual top-level
keys are `colors`, `typography`, `custom_properties`, and `breakpoints` — a page-scoped view of
that same shape lives at `pages/<slug>/design/tokens.json`.

### `layout` / `responsive`: object-only today, inner shape is a convention, not a gate

`validate_html_blueprint.py` only checks that `layout` and `responsive` are objects (dicts) when
present — it enforces **no inner shape** beyond that today. The following is an **illustrative
convention** carried forward from an earlier mega-spec sketch, useful for a planner to expect a
consistent shape, but it is **not validated or enforced** by the current script:

```json
"layout": {
  "desktop_columns": 3,
  "tablet_columns": 2,
  "mobile_columns": 1,
  "gap": "24px"
},
"responsive": {
  "stack_on_mobile": true
}
```

Do not treat this inner shape as a hard requirement when writing or reading a blueprint — only
"is an object" is actually gated.

### Missing asset paths are a hard validation failure

Every asset path referenced in the page's `assets.json` (`images`, `svgs`, `fonts` — each entry
`{"path", "exists"}`) is checked against the original extraction root; a path that resolves to no
file on disk is a hard validation error (`asset not found on disk: '<path>' (assets.<category>)`).
An entry missing its `path` key entirely is reported the same way. A page with no `assets.json` at
all is not an error — it's a warning (`"no assets.json found for this page; skipping asset
existence checks"`), and the blueprint can still be valid. This mirrors, at page scope, the asset
existence bookkeeping `resolve_html_assets.py` already does at project scope — see
`builder-skills/html-project-extractor/SKILL.md` (Task 9) for that script's own output shape; this skill
does not re-explain it.

## Section discovery and classification — what is agent-derived vs. copied forward

This is the agent-driven, ambiguous-interpretation part of the shared HTML extraction layer. The
governing design doc framed it as a single classification call — "the one agent-driven step" that
"assigns `type` + `semantic_role`", with everything else "copied forward from the deterministic
scripts' JSON". **That framing is out of date against what was actually built, and this section
used to repeat it.** The correction:

- **No deterministic script produces a per-page section list at all.** `detect_shared_regions.py`
  covers header/footer only; `discover_html_pages.py`, `parse_css_tokens.py`, and
  `resolve_html_assets.py` are page-level or site-wide, never per-section. There is therefore no
  producer of a `sections.json` entry's per-section fields for anyone to copy forward.
- **Agent-assigned classification:** `id`, `type`, `semantic_role` — naming what a section *is*.
- **Also agent-derived, from the page's raw HTML/CSS under `source/html/_extracted/`:**
  `source_selector`, `heading`, `repeat_count`, `layout`, `style`, `responsive` — including
  discovering the section boundaries themselves. `content_source` is not derived at all; it is
  always the literal `"static"` (see above). The `html-project-extractor` agent
  (`builder-agents/html-project-extractor.md`) owns the boundary heuristic and the field-by-field
  derivation rules; this skill defines only the resulting schema.
- **Genuinely copied forward from the Task 9 scripts, not re-derived:** the page-scoped
  `tokens.json` (a subset view of `source/html/tokens.json`), `assets.json` (the subset of
  `source/html/assets.json` this page references, with `path` values kept verbatim), and
  `shared-regions.json` (a straight copy). The agent does not re-derive colors, asset inventories,
  or breakpoint lists.

A future deterministic `detect_page_sections.py` could produce the boundary list and the mechanical
per-section fields, which would restore the original, narrower split — agent assigns
`type`/`semantic_role`, everything else copied forward. Until that script exists, the wider scope
above is real and is deliberately documented rather than papered over.

**Example `semantic_role` vocabulary** (a decision aid, not a hard enum — real sites vary):

- `hero`
- `header`
- `footer`
- `services-grid` (or a similar `-grid`/`-list` suffix for a section of repeated cards)
- `testimonial`
- `pricing`
- `team`
- `gallery`
- `blog-listing`
- `contact`
- `faq`
- `cta-banner`
- `logo-marquee`
- `content-with-image`

An agent should prefer an existing pattern from this list before inventing a new one. A genuinely
novel section gets a new, descriptively-named role rather than being forced into a poor fit.

**Reminder on the split:** `source_selector`, `heading`, `repeat_count`, `layout`, `style`, and
`responsive` are derived by the agent from the page's raw HTML/CSS (no script produces them), while
asset references, tokens, and the shared-region structure are copied forward from the Task 9
scripts' output verbatim.

## Shared-region reuse rules

`pages/<slug>/design/shared-regions.json` is a copy of `source/html/shared-regions.json` (Task 9's
`detect_shared_regions.py` output) for this page. This skill states the **rule** a builder-specific
planner (spec B/C, future) is meant to follow when reading it — not the mechanism, which is scoped
entirely to those not-yet-written specs:

- If `header.detected` (or `footer.detected`) is `true` — meaning the majority-structure signature
  was found across at least 2 pages and at least half of the pages that have that region at all —
  the builder planner should treat that region as a **global, build-once** component (e.g. an
  Elementor Theme Builder template, an ACF reusable partial) rather than rebuilding it per page.
- If `detected` is `false` — no consistent structure across pages, or only one page has that region
  at all — the builder planner must fall back to a **per-page** treatment for that region, and
  should flag this explicitly rather than silently guessing at reuse.

This skill and Task 11's agent never touch WordPress or a builder API — the actual Theme
Builder / ACF partial implementation belongs entirely to specs B/C.

## Homepage-guard exception

This skill cross-references rather than duplicates the homepage-guard machinery — see
`scripts/checkpoint.py` (Task 7) for the gate implementation and
`builder-skills/acf-project-brief/SKILL.md`'s "HTML-ZIP-only fields" subsection (Task 8) for the full field
shapes.

- The blanket rule every existing homepage-write agent hard-stops on
  (`rules.never_modify_homepage`, per `skills/dev-core-rules/SKILL.md`) still applies by default.
- The narrow, dynamic escape hatch — `project.allow_homepage_build`, checked via
  `scripts/checkpoint.py homepage-build-allowed <slug>` (`evaluate_homepage_build_allowed`) and
  `scripts/checkpoint.py page-can-start <slug>` (`evaluate_page_can_start`) — is fully documented in
  `builder-skills/acf-project-brief/SKILL.md`'s "HTML-ZIP-only fields" subsection (Task 8) and implemented
  in `scripts/checkpoint.py` (Task 7). Read those for the exact `html_source`/`build_sequence`/
  `approvals` field shapes and the gate logic; this skill does not re-explain them.
- **The one thing specific to this skill's scope:** design normalization (this skill's job) never
  itself writes `allow_homepage_build: true`. That flag is written only by the page-list checkpoint
  approval flow (Task 11's `html-project-extractor` agent), strictly after homepage confirmation —
  never during blueprint generation for any other page, and never by this skill's own process.

## What this does NOT cover

- **Elementor widget mapping, ACF layout/theme-mode/content-source (static vs. dynamic) decisions**
  — specs B/C, not yet written.
- **Any actual WordPress write, or the actual homepage build** — specs B/C.
- **Visual QA comparison against the built WordPress page** — only the *source* reference capture
  is in scope anywhere in this layer (`html-visual-reference-builder`, Task 12); comparing that
  reference against a live built page is out of scope here.
- **Deep unsupported-tech (React/Vue/etc.) classification beyond a basic flag** — out of scope for
  Spec A entirely, per the governing design doc.
- **The project-wide `source/html/` manifest and its five extraction scripts** — see
  `builder-skills/html-project-extractor/SKILL.md` (Task 9); not duplicated here.
- **The page-list checkpoint hard-stop UX** (homepage confirmation, letting the developer correct
  `pages.json`'s guesses before this skill's blueprint is even generated) — `html-project-extractor`
  agent (Task 11).
