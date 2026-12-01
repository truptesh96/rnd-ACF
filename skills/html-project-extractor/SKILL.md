---
name: html-project-extractor
description: >-
  Builder-agnostic HTML-site extraction mechanics shared by the whole HTML-source pipeline: safely
  unzipping a developer-supplied HTML/CSS site archive, then deterministically discovering its
  pages, CSS design tokens, asset inventory, and shared header/footer regions. Five scripts, no
  agent reasoning, no network calls. Read this first — it covers only the project-wide manifest
  under source/html/; the semantic, agent-driven work (per-page section discovery + classification,
  the page-list checkpoint, per-page blueprint validation) is NOT shared with this layer and lives in
  the html-project-extractor agent (Task 11) and the html-design-normalization skill (Task 10).
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# HTML Project Extractor — extraction mechanics + manifest schema

This skill documents the five deterministic scripts that turn a raw HTML/CSS site ZIP into the
`source/html/` project manifest every later stage of the HTML pipeline reads from. All five are
plain, dependency-light Python — no LLM judgment calls, no network access, fully re-runnable.

**Naming note:** this skill shares its name with the `html-project-extractor` **agent**
(Task 11, `builder-agents/html-project-extractor.md`) that actually invokes these scripts in order and runs
the page-list checkpoint. That's this plugin's existing convention, not a mistake — e.g.
`elementor-figma-local-extractor` is both an agent and a same-named skill already in this repo.

## Pipeline position

```
HTML ZIP
  → [this skill's five scripts]
  → source/html/ manifest
  → page-list checkpoint (hard stop, html-project-extractor AGENT, Task 11)
  → html-design-normalization (Task 10, per-page blueprint)
  → builder-specific planning (Elementor/ACF specs B/C, not yet written)
```

## The five scripts

All five live in `scripts/`. `extract_html_project.py` runs first and produces the
`_extracted/` tree every other script reads from; the remaining four can then run in any order —
each is independent, reading `extract_root` and writing one JSON file into `output_dir`.

### 1. `extract_html_project.py`

```python
extract_html_project(zip_path: str, project_root: str) -> dict
```

Validates and safely unzips a site archive into `<project_root>/source/html/_extracted/`, then
writes `source/html/manifest.json` (`zip_path`, `extraction_dir`, `page_count`, `status`) and
`source/html/extraction-report.json` (`zip_path`, `extraction_dir`, `unsupported_files`,
`rejected_entries`, `external_note`, `html_files_found`, `status`). On success `manifest.json.status`
is `"extracted"`; on any hard-fail both files' `status` is `"failed"` with an `"error"` field, and
the CLI (`main()`) exits 1. **Note the two files do not share a success vocabulary:**
`extraction-report.json.status` is `"ok"` on success (not `"extracted"`) — a caller checking success
must check each file's own status string, not assume both use the same value.

### 2. `discover_html_pages.py`

```python
discover_html_pages(extract_root: str, output_dir: str) -> dict
```

Walks every `.html`/`.htm` file under `extract_root`, parses each with a small `HTMLParser`
subclass to pull its `<title>` and internal `<a href>` links (rejecting `#...` fragments and any
`scheme:` link such as `mailto:`/`tel:`/`javascript:`), and writes `<output_dir>/pages.json` with
two top-level keys: `detected_pages` (each entry: `id`, `file`, `title`, `suggested_slug`,
`likely_homepage`, `confidence`, `internal_links`) and `suggested_build_order` (homepage id first,
then the rest). Homepage confidence comes from a filename table
(`index.html`/`index.htm` → 0.98, `home.html`/`home.htm` → 0.9), falling back to 0.6 for the
page(s) with the most internal inbound links or 0.3 otherwise; the single highest-confidence page
is flagged `likely_homepage: true`. Duplicate slugs are disambiguated with a `-2`, `-3`, … suffix.

### 3. `parse_css_tokens.py`

```python
parse_css_tokens(extract_root: str, output_dir: str) -> dict
```

Collects every `.css` file under `extract_root` plus every inline `<style>` block in every
`.html`/`.htm` file, then regex-extracts `:root { ... }` custom properties, the most common hex
colors, the most common `font-family` primaries, `@media (min|max-width: …px)` breakpoints, and
per-selector `h1`–`h6`/`body` font-size/weight/line-height rules. Writes `<output_dir>/tokens.json`
with exactly four top-level keys: `colors` (`primary`, `secondary`, `palette`), `typography`
(`primary_font`, `secondary_font`, `headings`, `body`), `custom_properties`, and `breakpoints`.
**There is no `layout` key** — an earlier illustrative sketch of this schema suggested one, but the
real implementation does not compute or emit layout data anywhere.

### 4. `resolve_html_assets.py`

```python
resolve_html_assets(extract_root: str, output_dir: str) -> dict
```

Regex-scans every `.html`/`.htm` and `.css` file for `<img src>`, `srcset`, icon `<link href>`, and
CSS `url(...)` references, skips `data:` URIs, and classifies each reference as external (any
`scheme://` or protocol-relative `//` reference — recorded, never fetched) or local. Local
references are resolved relative to the referencing file's directory first, then retried relative
to `extract_root` (asset folders aren't always nested under the referencing file). Writes
`<output_dir>/assets.json` with `images`, `svgs`, `fonts` (each entry `{"path", "exists"}`, only
populated when the file actually resolves on disk), `external_assets` (a flat list of the raw
external reference strings), and `missing_assets` (entries that resolved to no on-disk file).
**Gap:** a locally-referenced file that resolves on disk but whose extension is outside
`IMAGE_EXTENSIONS`/`SVG_EXTENSIONS`/`FONT_EXTENSIONS` (e.g. a referenced `.mp4` or `.pdf`) is
silently dropped — it lands in none of the five buckets. Do not assume `assets.json` fully accounts
for every locally-referenced on-disk file.

### 5. `detect_shared_regions.py`

```python
detect_shared_regions(extract_root: str, output_dir: str) -> dict
```

For every page, regex-extracts the first `<header>...</header>` and `<footer>...</footer>`
subtree — this is regex-based tag matching, **not a full HTML5 parser**, the same simplification
tier as `resolve_html_assets.py`. Each region is reduced to a tag-name-only structural signature
(attributes and text stripped) and pages are grouped by identical signature; the majority-signature
group is reported as the "detected" shared region only if it covers at least 2 pages and at least
half of the pages that have that region at all. Writes `<output_dir>/shared-regions.json` with
`header` and `footer` keys, each `{"detected", "source_pages", "consistency", "structure"}` — header
`structure` signals are `logo`/`navigation`/`cta`/`search`; footer `structure` signals are
`columns`/`newsletter`/`social_links`.

## Security rules

These are all enforced inside `extract_html_project.py` — the only script that touches the raw
ZIP or writes outside `output_dir`:

- **Isolated extraction:** every run lands under `source/html/_extracted/`, never in place over
  existing project files. That directory is fully owned by this script: on every run it is
  `shutil.rmtree`'d and recreated from scratch — never merged with a prior run's contents.
- **Path traversal / absolute-path rejection:** each ZIP entry's path is checked by
  `_safe_member_path(extract_root, member_name)`, which rejects a `member_name` starting with `/`
  or `\`, rejects a Windows drive-letter absolute path (`member_name[1] == ":"`), and otherwise
  `os.path.normpath`-resolves the destination and rejects it unless it falls inside the resolved
  `extract_root`. Rejected entries are recorded as `{"name", "reason": "path traversal or absolute
  path"}` in `extraction-report.json.rejected_entries` — not silently dropped.
- **Symlink entries rejected:** checked via `_is_symlink_entry`, which reads the symlink bit out of
  the `ZipInfo.external_attr` field (`stat.S_ISLNK` on `external_attr >> 16`). Rejected the same way,
  recorded as `{"name", "reason": "symlink entry"}`.
- **Zip-bomb guard:** a 50MB per-file cap (`MAX_FILE_UNCOMPRESSED`) and a 500MB total-uncompressed
  cap (`MAX_TOTAL_UNCOMPRESSED`), both measured from `ZipInfo.file_size`. Exceeding the **total** cap
  is a hard-fail — extraction is aborted, `_extracted/` is removed, and `manifest.json.status` is
  `"failed"`. Exceeding the **per-file** cap is a per-entry rejection (`"file exceeds per-file size
  cap"`), not a hard-fail — the rest of the archive still extracts.
- **Executable/server-side file types are never executed:** any entry whose extension is in
  `EXECUTABLE_EXTENSIONS` (`.php`, `.php3`, `.php4`, `.php5`, `.phtml`, `.py`, `.rb`, `.pl`, `.sh`,
  `.bash`, `.exe`, `.bat`, `.cmd`, `.ps1`, `.jar`, `.cgi`, `.asp`, `.aspx`, `.jsp`) is still written to
  disk under `_extracted/` (it's a legitimate part of the site archive to keep around), but is
  flagged in `extraction-report.json.unsupported_files` as `{"name", "reason": "executable/
  server-side file type, not run"}` and is never invoked by this script or any other in this layer.
- **No network calls at any point in extraction:** `extraction-report.json.external_note` records
  this explicitly (`"no network calls performed during extraction"`). Downstream,
  `resolve_html_assets.py` records remote asset URLs in `external_assets` as plain strings without
  ever fetching them.
- **Requires ≥1 HTML file post-extraction:** if no `.html`/`.htm` file is found anywhere under
  `_extracted/` after the ZIP is processed, the whole extraction hard-fails with
  `"no HTML files found in archive"` — same hard-fail tier as the total-size cap.

## The `source/html/` manifest

A caller (the `html-project-extractor` agent, Task 11) runs `extract_html_project.py` first, then
passes `extract_root = source/html/_extracted` and `output_dir = source/html` to each of the other
four scripts:

```
source/html/
├── manifest.json           # extract_html_project.py
├── extraction-report.json  # extract_html_project.py
├── pages.json              # discover_html_pages.py
├── tokens.json             # parse_css_tokens.py
├── assets.json             # resolve_html_assets.py
├── shared-regions.json     # detect_shared_regions.py
├── _extracted/             # raw extracted site files (extract_html_project.py owns this dir)
└── screenshots/            # NOT YET POPULATED -- html-visual-reference-builder agent (Task 12)
```

## Command-line usage

Each script is also a standalone CLI (`python3 <script>.py <args...>`), printing its result JSON to
stdout. **Exit-code behavior is not uniform across the five** — only `extract_html_project.py`'s
`main()` maps a Security-Rules hard-fail to a non-zero exit (`sys.exit(0 if result.get("status") ==
"extracted" else 1)`). The other four (`discover_html_pages.py`, `parse_css_tokens.py`,
`resolve_html_assets.py`, `detect_shared_regions.py`) never call `sys.exit()` after computing their
result — each only exits 1 on a wrong CLI argument count (a usage error, not a data-driven failure).
Given valid arguments they always exit 0, even against a missing or empty `extract_root` (they have
no hard-fail path of their own; they simply produce empty/near-empty output in that case). A typical
run against one project, from the project root:

```bash
PROJECT_ROOT=.
ZIP=./source/html-site.zip
HTML_ROOT="$PROJECT_ROOT/source/html"
EXTRACT_ROOT="$HTML_ROOT/_extracted"

python3 scripts/extract_html_project.py "$ZIP" "$PROJECT_ROOT"
python3 scripts/discover_html_pages.py "$EXTRACT_ROOT" "$HTML_ROOT"
python3 scripts/parse_css_tokens.py "$EXTRACT_ROOT" "$HTML_ROOT"
python3 scripts/resolve_html_assets.py "$EXTRACT_ROOT" "$HTML_ROOT"
python3 scripts/detect_shared_regions.py "$EXTRACT_ROOT" "$HTML_ROOT"
```

`extract_html_project.py` must run first — every other script reads from the `_extracted/` tree
it produces. The remaining four are independent of each other and can run in any order (or in
parallel) once `_extracted/` exists.

## What this does NOT cover — read the pointed-to skill/agent for these

- **Per-page section discovery and classification** (the agent-driven, ambiguous-interpretation part
  of this pipeline) — `html-design-normalization` skill (Task 10) + the `html-project-extractor`
  agent (Task 11). Note that **none of the five scripts here produces a per-page section list**:
  `detect_shared_regions.py` covers header/footer only, and the other four are page-level or
  site-wide. The agent discovers section boundaries from the raw HTML/CSS itself.
- **Per-page blueprint schema/validation** (`validate_html_blueprint.py`) — this script validates the
  *per-page* normalized blueprint under `pages/<slug>/design/`, not the project-wide manifest this
  skill covers. It belongs in, and is documented by, `html-design-normalization` skill (Task 10).
- **The page-list checkpoint hard-stop UX** (homepage confirmation, letting the developer correct
  `pages.json`'s guesses before anything else builds on them) — `html-project-extractor` agent
  (Task 11).
- **Reference screenshot rendering of the source HTML** — `html-visual-reference-builder` agent
  (Task 12).
- **Elementor/ACF builder-specific planning** on top of the normalized blueprint — future specs B/C,
  not yet written.
