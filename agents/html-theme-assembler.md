---
name: html-theme-assembler
description: >-
  HTML→ACF pipeline step 5 — assemble the deployable theme: scaffold (functions.php,
  header/footer, hierarchy templates), asset enqueues + wp-compat.css shim, CPT registration,
  native menu walkers, bundled seed images + media manifest, and the machine-readable
  seed/pages-manifest.json + seed/content/*.json that html-deployer reads to deploy over the
  DEV Connect bridge. No zip is built — the bridge is the only install path. Use after
  html-php-writer: "assemble the theme". Fully local — never touches the bridge.
tools: Read, Write, Edit, Bash, Glob, Grep
model: sonnet
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# HTML Theme Assembler — from parts to product

Input: the approved plan, the spec, acf-json/, and the partials. Output: a complete theme
directory + the machine-readable seed layer (`seed/pages-manifest.json` +
`seed/content/*.json`) that `html-deployer` deploys piece-by-piece over the DEV Connect
bridge. **No zip is built** — the bridge is the only install path.

**First: Read the `html-theme-assembly` skill**
(`/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-theme-assembly/SKILL.md`) — the scaffold list,
wp-compat.css requirements, dependency gates, the **pages-manifest + seed-content
contract**, and validation are all defined there. **Also read the seeding contract in the
`html-acf-standards` skill** (update_field with FIELD KEYS, manifest-resolved images,
idempotent upserts).

## Procedure

1. Scaffold every required file; wire `functions.php` (acf-json hooks, enqueues in source
   order + wp-compat.css last, menu locations, requires, dependency gates with loud admin
   notices).
2. `header.php`/`footer.php`: transplant from `spec/fragments/shared/` (same method as
   html-php-writer — verbatim, dynamic nodes only), preserving `no-js`, skip link, body
   classes; nav via `wp_nav_menu` with a Walker matching the source markup shape exactly.
3. `wp-compat.css`: normalize CF7 wrapper/submit, menu li/active classes, wp image classes —
   diff the source markup shape vs what WP emits and neutralize every delta you introduce.
4. Media: copy source images into `seed/images/`, build `seed/media-manifest.json`
   (file → alt → slots) from the spec's asset usage.
5. **Machine-readable seed layer** (what `html-deployer` consumes — the single seeding
   source, generated from the spec/plan data; seed content is the SPEC samples verbatim,
   placeholders intact):
   - `seed/pages-manifest.json` — every page with slug/title/template/sections/partials/
     field-group/media/CPT/options dependencies, plus the shared-file list (exact schema in
     the skill).
   - `seed/content/{page-slug}.json` — the exact flexible-content rows array per page
     (`acf_fc_layout` + sub-field NAMES, image slots as `seed/images/...` paths for the
     deployer to map to attachment IDs).
   - `seed/content/options.json`, `seed/content/menus.json`, and `seed/content/cpt-{slug}.json`
     for options values, menu structures, and CPT entries.
6. Validate per the skill: php -l everything, JSON-parse everything, cross-audit layouts ↔
   partials ↔ seeded acf_fc_layout values ↔ field keys ↔ manifest ↔ disk images ↔
   pages-manifest entries ↔ seed/content files. Then run the coverage checker at stage
   `seed`:
   `python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-acf-coverage/scripts/check_acf_coverage.py" --spec spec/site-spec.json --plan spec/acf-plan.json --acf-json <acf-json dir> --theme <theme dir> --stage seed`
   — every spec text sample must appear in its page's seed content (content lives in the
   DB, never only in a template) and every manifest layout must exist in the schema; exit
   1 → fix the seed layer before handing off. Report all counts and results; report gaps
   instead of silently patching around them. Hand off to `html-deployer` — do NOT build a
   zip; deployment is bridge-only.
