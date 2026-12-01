---
name: html-deploy
description: Deploy an assembled HTML→ACF theme to the connected client WordPress site through the DEV Connect MCP bridge — preflight gates, the two deploy modes (new-theme-bridge, existing-theme page import), write ordering, media/page/menu seeding via abilities, deploy-state tracking, and verification. Used by the html-deployer agent.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# HTML→ACF Bridge Deploy Protocol

## §0 Script-first (mode `new-theme-bridge`) — the default execution path

The courier work of this protocol is executed by
`/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-deploy/scripts/deploy_theme.py`, NOT by agent tool calls.
The script speaks JSON-RPC to the same bridge endpoint (it reads the `dev-command` MCP
registration from the local Claude config at runtime — credentials never land in any file)
and implements §§1–3 + §5 below deterministically: ordered theme-file writes with front-page
fatal checks, DB-only field-group import (upsert by key — the duplicate-post footgun guard is
built in), options-page registration, sha1-deduped media upload + server-side URL sideloads,
page upsert by slug, one flexible-content write per page, `update_field(...,'option')`
options seeding, menus, front page, and route verification:

```bash
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-deploy/scripts/deploy_theme.py" \
    --theme-dir output/theme/<dir> --project-dir . [--publish]
# QA patch rounds: push only what changed
#   --only-files "inc/enqueue.php,assets/css/main.css"   or   --phase seed --pages contact
# Debug an ability's schema:  --inspect dev/acf-read-write-values
# Rehearse without calling:   --dry-run
```

It is resumable (state in `deploy-state.json` → `script_deploy`; sha1-skip on unchanged
files/groups/seeds), logs every dispatch to `deploy-log.jsonl`, and prints ONE compact JSON
summary — per-phase counts, a `failures` array with error codes + `route_to`, and the route
table. **The html-deployer agent runs this script and reads only the summary.** Agent
judgment is reserved for: preflight decisions (ACF Pro missing, forms plugin), diagnosing
entries in `failures` (using `deploy-log.jsonl` + `--inspect`), forms creation, and anything
the script marks `route_to: html-deployer-agent`. Mode `existing-theme` (§4) remains
agent-led — its collision checks are judgment calls.

The sections below define the contract the script implements — they remain the reference for
debugging it and for the agent-led `existing-theme` mode.

All agent-side site writes go through the three bridge meta-tools —
`mcp__dev-command__dev-bridge-discover-tools` → `…inspect-tool` → `…dispatch-tool` with
`{ "ability_name": "dev/<id>", "parameters": { … } }` — never raw REST, never `wp` CLI, never
guessed ability names. `inspect-tool` every ability before its first use in a run; check `ok`
on every dispatch and map failures per the `dev-dispatch` error table. Theme-file writes get a
server-side pre-write backup automatically; record every returned `backup_id` in
`deploy-state.json` before the next write.

**Hard limits of the bridge (why the modes below exist):** `dev/update-theme-file` writes only
into the ACTIVE theme (or its child/parent via `theme_scope`); no ability can create, install,
switch, or activate a theme; no ability accepts a zip. So "new theme" means *the active theme
becomes the converted theme* — the orchestrator confirms that consequence with the developer
before this agent ever runs.

## §1 Preflight (every mode, in order)

1. Bridge connected? If `mcp__dev-command__*` tools are missing → STOP: the developer must run
   `/dev-command <site-url>` (then `/dev-doctor`).
2. Ability catalogue per the `dev-dispatch` cache convention (`cache/abilities.json`, 6h TTL,
   else live `discover-tools`). Obey `site_instructions`, then dispatch `dev/get-instructions`
   and obey the site owner's rules — they may require confirmation before destructive ops.
3. `dev/get-site-context` — record the active theme (name + directory) and site URL in
   `deploy-state.json`. Every later write batch re-checks the active theme still matches.
4. Dependency gates via `dev/list-plugins`:
   - **ACF Pro** active (`advanced-custom-fields-pro`) — missing → STOP and report; it is
     licensed, you cannot install it. (Free ACF is NOT enough.)
   - Forms plugin, if the manifest lists forms — offer `dev/install-plugin` (contact-form-7)
     via the orchestrator; if declined, deploy everything else and mark forms pending.
5. Read `seed/pages-manifest.json`; validate every referenced file/content/media path exists
   in the theme dir. A broken manifest → STOP and route to `html-theme-assembler`.

## §2 Mode `new-theme-bridge` — the active theme becomes the converted theme

The orchestrator has ALREADY confirmed with the developer that overwriting the active theme's
files is intended (this is the mode's defining consequence). Never run it without that
confirmation in your inputs.

1. **Theme files** — for every file in the theme dir (walk it; skip `seed/` AND skip
   `acf-json/` entirely — **field groups are DB-only**: dual registration makes ACF's Local
   JSON take precedence over admin edits and shows permanent "sync available" noise; the local
   acf-json files stay in the project output as the versioned reference): dispatch
   `dev/update-theme-file`
   `{ relative_path, content, theme_scope: "active", mode: "write", validate_php: true }`
   (PHP files) — text assets (css/js/svg) the same without `validate_php`. `style.css` via
   `dev/update-theme-stylesheet` `{ css, theme_scope: "active", mode: "write" }`. Write order:
   `inc/` modules → `template-parts/` → page templates/hierarchy files → `header.php`/
   `footer.php` → `assets/` → `functions.php` LAST (it requires the `inc/` files — writing it
   first would fatal the site between writes) → stylesheet. After each batch, `curl` the front
   page: still 200 (a fatal here = stop, report, restore handle available).
2. **Field groups** — for each LOCAL `acf-json/*.json` group: `dev/acf-manage-field-groups`
   (create/update by KEY — inspect the schema for the exact action names). FC layouts live
   inside the flexible field's `layouts` map (a standalone group never shows in the FC
   dropdown); options pages register via `dev/acf-manage-options-pages` first. The DB is the
   ONE registration source — groups are editable in WP Admin → Custom Fields.
3. **Seed**, in this order:
   media → pages → CPT terms/entries → forms → options → flexible content → menus → front page.
   Details in §3.

## §3 Seeding over the bridge (both modes; per-page subset in existing-theme mode)

Ordering matters — later steps reference earlier IDs:

1. **Media**: for each needed `seed/images/...` file — `dev/upload-media` via the shared
   `scripts/media_uploader.py` (which `deploy_theme.py` uses: hash dedupe, pacing, retries, firewall
   stop). Record `source path → attachment_id` in `deploy-state.json`
   BEFORE the next upload. Skip files already in the map (idempotency).
2. **Pages**: for each page — does the slug exist (`dev/list-pages`)? Yes → it will be
   OVERWRITTEN (that's the contract the orchestrator confirmed): `dev/update-page` for
   title/template/status. No → `dev/create-page` with `status` per the `publish` input
   (default `"draft"` — staging-first; never default-publish a new page). Record
   `slug → post_id`. Set the page template to `page-flexible.php` (via the page abilities'
   template param if present — inspect; else via `dev/acf-read-write-values` on
   `_wp_page_template`).
3. **CPT entries** (if required): terms first, then posts, from `seed/content/cpt-{slug}.json`
   — upsert by slug.
4. **Forms** (if plugin active): create the form(s) from the spec's designed copy; record the
   shortcode/ID for the section that embeds it.
5. **Options**: `seed/content/options.json` → `dev/acf-read-write-values` against the options
   context (inspect the ability schema for how it addresses options), image slots mapped
   through the attachment map.
6. **Flexible content**: per page, load `seed/content/{slug}.json`, replace every
   `seed/images/...` slot with its attachment ID, then ONE `dev/acf-read-write-values`
   write (`action: "write"`, array `value`) targeting the `sections` flexible field on that
   post — the rows array uses `acf_fc_layout` + sub-field NAMES exactly as shipped (see
   `html-acf-standards` seeding contract). Then `curl` the page and grep one seeded string —
   an empty render here is the clone read-contract footgun: route to `html-php-writer`,
   don't patch inline.
7. **Menus**: from `seed/content/menus.json` via the `dev` menu abilities (list → create →
   add items → assign locations). Items pointing at page slugs resolve through the
   `slug → post_id` map; `page#anchor` items become custom links.
8. **Front page**: if a page has `is_front: true`, set it (look for a site-settings/reading
   ability in the catalogue; if none exists, report it as the ONE manual step: Settings →
   Reading → static front page).

## §4 Existing-theme page import (mode `existing-theme`)

Import ONLY the selected pages into the client's CURRENT theme. Deliberately minimal-invasive:

1. **Resolve the dependency union** from the manifest for the selected pages: shared files +
   the selected pages' partials + `field_groups` + `media` + `requires_cpts` +
   `requires_options` + forms + menus (menus/options only if a selected page needs them).
2. **Files into the active theme** via `dev/update-theme-file` (`theme_scope: "active"`,
   `validate_php: true`) — the pre-write backup covers every collision. Write the `inc/`
   modules, needed partials, `page-flexible.php`, `assets/` (source CSS/JS + wp-compat.css).
   **Never overwrite the existing theme's `functions.php`** — instead write the manifest's
   `enqueue_module` (self-contained: enqueues, menu locations, CPT registration, helper
   requires, all guarded with `function_exists`/`post_type_exists` so it cannot fatal a
   foreign theme) and append ONE line to `functions.php` with
   `dev/update-theme-file` `{ mode: "append" }`:
   `require_once get_stylesheet_directory() . '/inc/import-enqueues.php';`
   — only if that exact line isn't already present (`dev/read-theme-file` first).
3. **Field groups to the DB** via `dev/acf-manage-field-groups` — NOT as `acf-json/` files
   (dropping acf-json into a foreign theme collides with whatever it already loads). Before
   pushing, LIST existing groups: a group with the same TITLE but a different key already on
   the site → STOP and report the collision to the orchestrator (developer decides rename vs
   reuse); same key → it's ours from a prior run, update it.
4. **Template collision check** before writing each file: `dev/read-theme-file` — if the path
   already exists in the target theme AND its content differs from ours, note it in the
   report (`overwritten, backup_id: …`). The pre-write backup is the undo; the report is the
   transparency.
5. **Seed the selected pages** per §3 (media/pages/CPTs/options/FC/menus limited to the
   dependency union). Same-slug page → overwrite content; new slug → create (draft-first
   unless `publish`).

## §5 Verify (every mode)

- Field groups: list via `dev/acf-manage-field-groups` — every pushed group present.
- Routes: `curl -s -o /dev/null -w "%{http_code}"` every deployed page URL (drafts: note
  "draft — verified via seeded-values readback instead", using `dev/acf-read-write-values`
  `action: "read"`), plus the front page and a known-404 URL on a full-site deploy.
- One populated flexible section renders non-empty (`curl | grep` a seeded string) on at
  least one PUBLISHED page, or values read back correctly on drafts.
- The front page still 200s (no fatal from any theme-file write).
- Report the full route table + counts + `deploy-state.json` path. QA (`html-qa`) runs next;
  deploy ≠ done.

## Rules

- Idempotent everywhere: upsert by slug / source path / field-group key; `deploy-state.json`
  is the resume point — read it at start, update it after every successful dispatch.
- NEVER delete anything on the client site. NEVER auto-retry a destructive dispatch (see the
  `dev-dispatch` retry table); confirm a failure didn't partially apply first.
- Never base64 a file into a tool call: `deploy_theme.py --phase media` (or
  `scripts/upload_media.py` for a one-off) does the encoding and the upload. Large videos:
  check `dev/get-server-compatibility` upload limits first; over-limit files are reported as
  manual uploads, not silently skipped.
- Credentials/site URL never land in any file — `deploy-state.json` stores IDs and paths only.
