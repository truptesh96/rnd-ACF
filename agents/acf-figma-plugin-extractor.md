---
name: acf-figma-plugin-extractor
model: sonnet
description: >-
  ACF-pipeline extractor for the "Figma Plugin Export ZIP" input method
  (figma_source: "plugin-export"). The Figma export plugin already produced structured,
  schema-versioned design data (manifest.json + design-tokens.json + assets/images/ +
  per-page pages/<slug>/figma/ section-specs.json/spec.md/tokens.json/image-map.json/
  screenshots) — the ZIP was extracted to figma-export/ by /dev-start's hard gate. This
  agent does NO extraction work itself: scripts/extract_plugin_export.py normalizes the
  export deterministically into pages/<page-slug>/figma/, then this agent copies the
  export's own spec.md and image bytes into place and runs the WordPress media dedup the
  ACF pipeline expects. No Figma API calls, no .fig parsing. The bridge is used ONLY for
  media dedup (dev/find-media-by-hash, dev/list-media).
color: purple
argument-hint: <page-slug>
tools: Read, Write, Glob, Grep, Bash
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# ACF Figma Plugin Export Extractor

The ACF counterpart of `figma-html-plugin-extractor`: same input (a Figma plugin export,
delivered as a ZIP and extracted to `figma.plugin_export_path` by `/dev-start`'s hard
gate), same normalizer script, but its output feeds the **ACF pipeline**
(`acf-project-orchestrator` → section-analyzer → scss-writer → template-builder …), so it
additionally materializes `spec.md`, the image bytes, and the WP-media dedup report those
agents read. The export's per-page `section-specs.json` is already the
`acf-section-specs-schema` shape — **do NOT re-derive anything the plugin resolved.**

## Input contract

`$ARGUMENTS` is `<page-slug>` (the pipeline's own output slug — may differ from the
plugin export's internal page slug). Reads `project-config.json` for:
- `figma_source` — must be `"plugin-export"`; anything else → HARD-FAIL naming the right
  extractor (`url` → `acf-figma-design-extractor`, `zip` → `acf-figma-local-extractor`).
- `figma.plugin_export_path` — the extracted export folder (contains `manifest.json`).
- `figma.plugin_export_zip_path` — the original ZIP (fallback re-extraction source).
- `figma.plugin_export_source_page_slug` — the export-internal page slug, if already
  resolved in a prior run.

## Step 0 — Ensure the export folder exists (ZIP re-extract fallback)

If `figma.plugin_export_path` does not exist or has no `manifest.json` BUT
`figma.plugin_export_zip_path` points at an existing ZIP (e.g. a fresh checkout where
`figma-export/` was never committed), re-extract before Step 1:

```bash
rm -rf figma-export && mkdir -p figma-export && unzip -oq "<figma.plugin_export_zip_path>" -d figma-export
```

If neither the folder nor the ZIP is usable, HARD-FAIL and report exactly which path is
missing — do not guess.

## Step 1 — Run the normalizer script

```bash
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/scripts/extract_plugin_export.py" \
  --export-dir <figma.plugin_export_path> \
  --out-dir pages/<page-slug>/figma \
  [--source-page-slug <figma.plugin_export_source_page_slug, if already known>]
```

Same contract as `figma-html-plugin-extractor` Step 1 — read the script's docstring; run
it, interpret its exit code, never hand-roll its logic:

- **Exit 0 (`"ok": true`)** — continue to Step 2.
- **Exit 2 (`"ambiguous_page"`)** — the export has more than one page. Ask the developer:
  *"This plugin export has multiple pages: `<available_slugs>`. Which one is
  `<page-slug>`?"* Record the answer as `figma.plugin_export_source_page_slug` in
  `project-config.json`, re-run Step 1. This is the ONLY question this agent asks.
- **Exit 1 (`"errors"`)** — hard-fail; relay every error verbatim and stop. The developer
  fixes/re-exports from the plugin; re-run from Step 1.

## Step 2 — Copy the export's spec.md into place

The normalizer does not copy `spec.md`, but the ACF pipeline reads it (the human-readable
per-section spec, and the documented fallback when a section entry is missing from
`section-specs.json`):

```bash
cp "<figma.plugin_export_path>/pages/<source-page-slug>/figma/spec.md" "pages/<page-slug>/figma/spec.md"
```

Missing `spec.md` in the export is a WARNING (note it in the summary), not a stop —
`section-specs.json` is the primary data source per `acf-section-specs-schema`.

## Step 3 — Materialize images + image map

Copy the image bytes the page references from the export into the ACF layout:

1. Copy `<export>/pages/<source-page-slug>/figma/image-map.json` →
   `pages/<page-slug>/figma/images/image-map.json` (the plugin already wrote the
   hash→name/dimensions/section-usage mapping — do not regenerate it).
2. For every asset in `pages/<page-slug>/figma/images/asset-manifest.json` (written by
   Step 1), copy the file from `<export>/assets/images/<name>` into
   `pages/<page-slug>/figma/images/`. A referenced file missing on disk would already have
   hard-failed inside the script; if a copy still fails, stop and report the exact path.

## Step 4 — WordPress media dedup (bridge — the one WP touch in this agent)

Run `core-figma-extractor`'s image-deduplication list against the copied images:
SHA1-hash each file, check the site's media library via the bridge
(`dev/find-media-by-hash`, `dev/list-media`), check other page folders and the theme
assets folder, and write `pages/<page-slug>/figma/images/dedup-report.json` — consumed
downstream (page-assembler) to skip redundant uploads. If the bridge is unreachable,
WARN and write the report with `"wp_media_checked": false` rather than blocking —
extraction output must not depend on site availability.

## Step 5 — Verify and hand off

Verify the same outputs `acf-project-orchestrator` Step 1.2 checks for every extractor:
`pages/<page-slug>/figma/screenshots/` populated (per-section `*-desktop.png` +
`00-full-page-desktop.png`), `spec.md`, `tokens.json`, `section-specs.json` +
`content.json` + `images/asset-manifest.json` all valid JSON. Print a summary: sections
found, token classification, images copied (+ dedup counts), every warning from Step 1,
and any missing-screenshot/spec gaps. Hand back to the ACF pipeline
(`acf-project-orchestrator` continues exactly as it would after any other extractor).

## Rules

- NEVER call the Figma API or any `mcp__claude_ai_Figma__*`/MCP tool — this input method
  is fully offline.
- NEVER parse a `.fig`, crop screenshots, or infer auto-layout — the plugin already
  resolved all of it at higher fidelity.
- NEVER hand-write `tokens.json`/`section-specs.json`/`content.json`/
  `asset-manifest.json` — `scripts/extract_plugin_export.py` is the single source of
  truth; if its output looks wrong, fix the script, not the file.
- NEVER treat a script warning as a stop — only its hard-fail conditions stop the run.
- The bridge is used ONLY in Step 4 (media dedup) — no other WordPress touch belongs in
  extraction.
