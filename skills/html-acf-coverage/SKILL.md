---
name: html-acf-coverage
description: The editability contract for the HTML→ACF pipeline — every content-bearing element in the spec must be editable through ACF (or explicitly approved as static at sign-off), and the deterministic coverage checker (check_acf_coverage.py) audits the whole chain spec → plan → acf-json → partials → seed content. Used by html-acf-planner (stage plan), html-acf-builder (stage fields), html-php-writer (stage partials), and html-qa (stage all — the backend structure gate).
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# ACF Editability Coverage — the backend contract

A build can be pixel-perfect and still broken: a heading hardcoded in a partial renders
identically to a seeded field, but the client can never change it. **The contract: every
content-bearing element in `spec/site-spec.json` is editable through ACF, or is explicitly
listed as static — with a reason — in the approved plan.** No third state. Visual QA cannot
see this defect (identical pixels), so it is checked deterministically, layer by layer.

## The checker

```bash
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-acf-coverage/scripts/check_acf_coverage.py" \
    --spec spec/site-spec.json \
    --plan spec/acf-plan.json \
    --acf-json output/theme/{project}/acf-json \
    --theme output/theme/{project} \
    --stage all \
    --out qa/backend/coverage.json
```

Stdlib-only. `--stage` selects which layers exist yet — each pipeline agent runs the stage
matching what it just produced:

| Stage | Run by | Requires | Verifies |
|---|---|---|---|
| `plan` | html-acf-planner (before presenting the sign-off table) | spec + plan | every spec section is claimed by a layout (`source_sections`); `static_content` entries are valid; shared header/footer is covered by menus/options |
| `fields` | html-acf-builder (after generating acf-json) | + acf-json | every plan layout exists in the `sections` FC `layouts` map; clone refs resolve; keys globally unique; location rule `page_template == page-flexible.php`; `show_in_rest`; no `default_value`; `instructions` present |
| `partials` | html-php-writer (after all partials) | + theme partials | every layout has its partial; no partial reads a field name the schema doesn't serve (renders silently empty); every content field is read somewhere in its partial; **template purity** — no spec field's sample content survives as static markup in a partial |
| `seed` | html-theme-assembler / html-qa | + seed/ | every text field's sample appears in that page's `seed/content/{slug}.json` (content lives in the DB, not the template); every manifest layout name exists in the schema |
| `all` | **html-qa** (backend structure gate) | everything | all of the above |

Exit 0 = no HIGH/MED findings. Exit 1 = gate fails; findings are in the `--out` JSON.

## The two core editability checks (stage partials + seed)

- **Template purity (A):** for each spec field with a text/image `sample`, the
  whitespace-normalized sample must NOT appear in the partial's static markup (PHP blocks
  stripped). If it does, the node was never replaced with a field read → **HIGH,
  `hardcoded_content`, route html-php-writer**.
- **Seed completeness (B):** the same sample MUST appear among the string values of
  `seed/content/{page}.json` — the content's authoritative home is the database. Missing →
  **HIGH, `content_not_seeded`, route html-theme-assembler**. (B applies to text-ish types
  only; image fields seed as attachment IDs and link URLs get rewritten to permalinks, so
  images get check A only.)

A field passes A+B exactly when the transplant was done right: sample gone from the
template, present in the seed. `static_content` entries in the plan waive A+B for that
field — that is the ONLY waiver, and the user saw it at sign-off.

## Plan contract additions (what the checker reads)

`spec/acf-plan.json` must carry:

- On every layout: `"source_sections": ["{page-slug}/{section-id}", …]` — which spec
  sections this layout renders. Every spec section must be claimed by ≥1 layout or covered
  by a `static_content` section entry.
- Top-level `"static_content"`: the approved not-editable list —
  ```jsonc
  [{"section": "home/home-hero", "field": "eyebrow",   // omit "field" ⇒ whole section
    "reason": "decorative kicker, client confirmed static"}]
  ```
  Every entry must reference a real spec section/field (stale entries are flagged). This
  list is surfaced verbatim in `docs/acf-review-table.md` at the sign-off gate — static
  content is a **user decision**, never a builder shortcut.

## Findings format (`coverage.json`)

Mirrors the fingerprint taxonomy so html-qa merges both into one loop:

```jsonc
{"summary": {"high": 2, "med": 1, "low": 3, "checked_fields": 74, "editable_pct": 97.3},
 "findings": [{
   "id": "cov-a1b2c3",              // stable hash of kind+page+section+field
   "kind": "hardcoded_content",     // see table below
   "severity": "high",
   "page": "home", "section": "home-hero", "field": "headline",
   "detail": "sample 'Bloom into your best…' found as static markup in home_hero.php",
   "route_to": "html-php-writer",
   "fix_hint": "replace the static node with get_sub_field('headline') per the transplant method"
 }]}
```

| kind | severity | route_to |
|---|---|---|
| `section_unclaimed` (spec section in no layout's `source_sections`) | HIGH | html-acf-planner |
| `hardcoded_content` (check A) | HIGH | html-php-writer |
| `content_not_seeded` (check B) | HIGH | html-theme-assembler |
| `unknown_field_read` (partial reads a name the schema doesn't serve) | HIGH | html-acf-builder / html-php-writer |
| `plan_layout_missing` / `clone_unresolved` / `duplicate_key` / `fc_root_missing` / `location_rule_wrong` | HIGH | html-acf-builder |
| `field_never_rendered` (schema field no partial reads) | MED | html-php-writer |
| `partial_missing` (layout without its partial file) | HIGH | html-php-writer |
| `manifest_layout_unknown` / `seed_page_missing` | HIGH | html-theme-assembler |
| `stale_static_entry` / `layout_not_in_plan` / `rest_disabled` / `default_value_set` | MED | html-acf-planner / html-acf-builder |
| `shared_region_uncovered` (header/footer without menus/options plan) | MED | html-acf-planner |
| `instructions_missing` | LOW | html-acf-builder |

## Rules

- LOW findings inform; HIGH/MED gate. Never tune the checker to flatter a build — if a
  finding is a false positive, fix the checker or the plan contract, and say so.
- The checker never reads the raw HTML (spec-is-truth rule) and never touches the bridge.
  Live-site readback (field groups registered, page template assigned, `sections` rows
  seeded) is html-qa's job via read-only bridge dispatches — see the html-qa definition.
- `static_content` is the only waiver and it is user-approved at sign-off. An agent adding
  an entry to dodge a finding is the exact silent-workaround working rule 2 forbids.
