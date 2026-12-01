---
name: acf-project-brief
description: Interactive project brief collection rules and project-config.json schema. Defines all questions asked to the developer, font rules, UI/UX global rules, and the complete configuration structure used by all agents.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: Project Brief

This skill defines the complete project brief collection process and configuration schema. The
**`/dev-start`** discovery gate runs the interactive collection (asking each question in turn and
writing the answers to `project-config.json`); this skill documents the rules and schema for all
agents to reference. There is no setup script — collection is done by Claude through the gate, so it
behaves identically on macOS, Linux, and Windows.

---

## Collection Method

Questions are asked **one at a time** by the `/dev-start` gate. Never batch questions. Wait for each
answer before asking the next.

**Going back:** the developer may say "back" / "go back" / "previous" at any question in this brief
to revise the immediately preceding answer — this follows the same rule `/dev-start` defines in its
own "Going back" section; it is not a separate mechanism for this brief.

**Free-text questions never get a multiple-choice menu.** Items 7 (Custom Post Types), 9 (Theme
Options), and 12 (Additional Requirements) below are inherently open-ended — the developer must be
free to type anything. Ask these three as a **plain question and wait for typed text**; do **not**
use the AskUserQuestion tool (or any options/menu list, including a "Type something"/"Other" style
catch-all) for them. Every other question in this brief (CSS framework, CSS workflow, etc.) is a
genuine multiple-choice pick and keeps using AskUserQuestion as normal.

---

## Gate answers come first (not part of this brief)

Before this brief runs, the **discovery gate** (`/dev-start`, or the `dev-dispatch` safety-net) has
already established and written: `site_mode` (`new` | `existing`), `builder` (`acf` | `elementor` | …),
`acf_present`, `acf_role` (`page-structure` | `fields-only` | `none`), `input_mode`
(`figma_url` | `figma_zip` | `figma_plugin_zip` | `html_zip` | `prompt` — recorded from Q3; the
discovery gate stops
before reaching this brief only when the answer was `prompt` — `figma_url`, `figma_zip`,
`figma_plugin_zip`, and
`html_zip` all continue into this brief), and `figma_source` (`url` | `zip` | `plugin-export`,
written only when
`input_mode` is `figma_url`/`figma_zip`/`figma_plugin_zip`; never written for `html_zip`, which
carries its own
`html_source` fields instead — see "HTML-ZIP-only fields" below, or for `design_url`, which
carries `design_source` instead). This ACF brief runs only when
`builder = acf`. Do not re-ask those here.

## Questions (in order)

1. **CSS Framework** — Bootstrap 5, Tailwind CSS, or None (Custom CSS/SCSS)
2. **CSS Workflow** — Vanilla CSS or SCSS
3. **SCSS Compiler** (if SCSS) — Dart Sass, Node Sass, or Auto-detect
4. **Slider Library** — Slick Slider or Swiper Slider
5. **Dependency Management** — NPM or CDN
6. **Form Engine** — Gravity Forms, Contact Form 7, or None
7. **Custom Post Types** — **free-text input, no options list**: "Which custom post types do you
   need, and what fields should each have? (e.g. "portfolio (title, image, gallery, description),
   testimonials (name, quote, photo)" or "none")" Parse the typed answer into `custom_post_types`
   as a list of `{"name": "<cpt>", "fields": ["<field>", ...]}` objects — `fields` is whatever the
   developer typed for that CPT, or `[]` if they only gave a name with no field list (the
   `acf-field-creator` agent then works out sensible fields from the Figma design itself, same as
   today). An answer of "none" writes an empty list.
8. **Template Structure** — flexible (one template) or unique (one per page, provide names)
9. **Theme Options** — **free-text input, no options list**: "What theme-wide options are needed?
   (Phone, email, address, social links, etc.)" Record the typed answer verbatim in
   `project.theme_options`.
10. **Container Size** — **auto-detected from the Figma file, confirm-or-override, not a blind
    re-ask.** By this point `core-figma-extractor`'s Step 0 has already read the real container
    width (from the ZIP, or from the resolved frame's `absoluteBoundingBox.width` for the URL
    method). Present it back: "Figma's container width is `<detected>`px — use that, or type a
    different value?" Write whatever the developer confirms/overrides to `project.container_size`
    (and mirror it into `design.container_width`). If detection genuinely produced no value (e.g. a
    partial/degraded design with no resolvable top-level frame), fall back to asking for a plain
    number instead of confirming a value that doesn't exist.
11. **Breakpoints** — **fallback defaults, confirm-or-override, not a blind re-ask.** Present the
    schema's default breakpoint tier — `[375, 768, 1024, 1280, 1920]` — and ask: "Using the default
    breakpoints `[375, 768, 1024, 1280, 1920]`px — keep these, or override with your own list?"
    Write the confirmed or overridden list to `project.breakpoints` (and mirror it into
    `design.breakpoints`). These are the author's SCSS breakpoints; distinct from `qa_breakpoints`
    below, which every QA/verify skill reads from — that one is never asked interactively, it
    always defaults to the tiers shown in the schema unless the developer explicitly requests
    different QA widths.
12. **Additional Requirements (Prompt)** — **free-text input, no options list**: "Any other
    project-specific requirements? (special interactions, plugins, integrations, content rules,
    widget preferences, anything not covered above)" Stored verbatim in
    `project.additional_requirements`.
13. **Client Documentation** — optional path to docs
14. **Font Details** — name, type (paid / hosted / Google), URL / credentials. **Never skip this
    question**, even when the Figma file's fonts look self-evident from the design — always ask it
    explicitly and wait for the developer's answer before finishing the brief.

**Note:** Pages are NOT collected during setup. The orchestrator agent asks the developer which page to build at runtime, allowing a page-by-page workflow driven from the Figma file.

---

## Font Rules

| Font Type | Rule |
|-----------|------|
| Paid font | Developer provides font files → load from `theme/assets/fonts/` |
| Hosted font | Developer provides URL and credentials |
| Google Fonts | Developer provides Google Fonts URL |

**Never** embed font files without developer confirmation.
**Never** use a hosted font URL without developer-provided credentials.

---

## project-config.json Full Schema

All agents read this file. Never hardcode values — always read from config.

> **Security — what is NOT stored here.** The site URL, WordPress username, and Application
> Password are **never** written to `project-config.json`. They live only in the local MCP
> registration created by `/dev-command` (read live via `dev/get-site-context` when a URL is
> needed). The Figma **access token** is likewise treated as a session secret — provide it at
> runtime; do not persist it in a file that could be shared or committed.

```json
{
  "figma": {
    "file_url": "https://www.figma.com/file/XXXXX/Project-Name",
    "file_key": "XXXXX",
    "local_fig_path": "",
    "plugin_export_zip_path": "",
    "plugin_export_path": "",
    "plugin_export_source_page_slug": ""
  },

  "theme": {
    "slug": "my-theme",
    "path": "wp-content/themes/my-theme",
    "flexible_content_field": "page_sections",
    "existing_layouts": [],
    "package_name": "MyTheme",
    "prefix": "mt",
    "minify_assets": true
  },

  "project": {
    "site_mode": "new",
    "builder": "acf",
    "acf_present": true,
    "acf_role": "page-structure",
    "input_mode": "figma_zip",
    "figma_source": "zip",
    "allow_homepage_build": false,
    "pages": [],
    "css_framework": "bootstrap5",
    "css_workflow": "scss",
    "slider_library": "swiper",
    "dependency_method": "npm",
    "custom_post_types": [
      {"name": "portfolio", "fields": ["title", "image", "gallery", "description"]},
      {"name": "testimonials", "fields": ["name", "quote", "photo"]}
    ],
    "template_structure": "flexible",
    "template_names": ["page-flexible.php"],
    "theme_options": "",
    "container_size": "1280",
    "breakpoints": [375, 768, 1024, 1280, 1920],
    "additional_requirements": "",
    "acf_code_gate": false,
    "approval_mode": "interactive",
    "form_engine": "none",
    "docs_path": "",
    "fonts": [
      {
        "name": "Montserrat",
        "type": "google",
        "url": "https://fonts.googleapis.com/css2?family=Montserrat"
      },
      {
        "name": "CustomFont",
        "type": "paid",
        "note": "Files in theme/assets/fonts/"
      }
    ]
  },

  "design": {
    "primary_testing_viewport": "1920x1080",
    "container_width": "1280",
    "breakpoints": [375, 768, 1024, 1280, 1920],
    "css_framework": "bootstrap5",
    "css_workflow": "scss",
    "slider_library": "swiper",
    "design_tokens": {
      "colors": {},
      "fonts": {}
    }
  },

  "qa_breakpoints": {
    "core": [1920, 1024, 375],
    "full": [2560, 1920, 1440, 1366, 1024, 768, 480, 375, 340]
  },

  "html_source": {
    "archive_path": "./source/html-site.zip",
    "status": "pages-detected",
    "homepage_candidate": "home",
    "homepage_confirmed": false
  },

  "build_sequence": {
    "detected_pages": ["home", "about", "services", "contact"],
    "homepage": "home",
    "current_page": "home",
    "mode": "sequential",
    "require_page_approval": true
  },

  "approvals": {
    "page_inventory": {"status": "approved"},
    "pages": {
      "home": {"status": "awaiting-review"},
      "about": {"status": "not-started"}
    }
  },

  "output_structure": {
    "pages_root": "pages",
    "theme_templates": "wp-content/themes/my-theme/template-parts/flex-blocks",
    "theme_scss": "wp-content/themes/my-theme/sass/blocks",
    "theme_common": "wp-content/themes/my-theme/template-parts/common"
  },

  "rules": {
    "never_modify_homepage": true,
    "no_acf_default_values": true,
    "no_acf_json_sync": true,
    "css_naming": "acf-field-name-based",
    "qa_viewport": "1920x1080",
    "form_engine": "none"
  }
}
```

### `custom_post_types` — per-CPT field hints from Q7

Each entry is `{"name": "<cpt-slug-or-label>", "fields": ["<field>", ...]}`. `fields` is a hint list
only — whatever the developer typed for that CPT in Q7's free-text answer, verbatim, not a
validated ACF field schema. `acf-field-creator` reads it as a starting point (skip re-asking what
fields a CPT needs when the developer already named them) and still applies its own judgment for
field *types* (image vs. text vs. gallery) from the Figma design — an empty `fields: []` (developer
gave only a name, e.g. "portfolio, testimonials") means "decide entirely from the design," same as
before this field existed. Never treated as an error when absent from an older `project-config.json`
— older projects with a flat `["portfolio", "testimonials"]` array (pre-dating this shape) should be
read as `fields: []` for every name in that array, not hard-fail on the shape mismatch.

### `input_mode` — which design source Q3 recorded (additive, builder-agnostic)

- `figma_url` / `figma_zip` — normal path, `figma_source` is also written (`url`/`zip`
  respectively) and every existing Figma extractor keeps reading `figma_source` unchanged.
- `figma_plugin_zip` — `figma_source: "plugin-export"`, with `figma.plugin_export_zip_path`
  (the plugin's export ZIP) and `figma.plugin_export_path` (the folder the `/dev-start` gate
  extracted it to). The two builders use DIFFERENT export plugins: ACF gets the
  `manifest.json`-rooted export (extraction delegated to `acf-figma-plugin-extractor` — the
  export already carries per-page `section-specs.json` in the `acf-section-specs-schema`
  shape/`spec.md`/screenshots, so it is normalized, never re-extracted; `plugin_export_path`
  is normally `figma-export/`); Elementor gets the "Elementor Exporter" ZIP
  (`export/metadata.json` + `ai-layout.json` + `global.json` + native-template `data.json`,
  delegated to `elementor-figma-plugin-extractor`; `plugin_export_path` is normally
  `figma-export/export`). The gate hard-fails on a shape mismatch.
- `design_url` — the design is a **live URL** (a Lovable/v0/Framer export, a staging page, or an
  existing site to match), written together with `design_source: {"kind": "live_url", "url": "…"}`.
  This is deliberately NOT `figma_url`: that mode means a `figma.com` file consumed through the
  REST API with a token, whereas this is an ordinary web page that gets **rendered and measured**.
  Extraction is `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/scripts/capture_design_source.py`, which writes
  `pages/<slug>/design-source/design-source.json` + `screenshots/<width>.png`. It records the
  design's real computed typography, colours, spacing, per-section **layout** (`display`,
  `flex-direction`, `flex-wrap`, `gap`, `grid-template-columns`, `max-width`), measured **shape**
  (children per visual line), copy, `:root` custom properties, and a sha256 asset manifest —
  because a live URL's values can be measured, and a design whose numbers are measured does not
  have to be guessed at across repeated build/compare rounds.
  Two properties matter downstream: the widths it captures are `qa_breakpoints.core` **∪ the
  boundaries discovered in the design's own live CSS**, each sampled at `n`/`n+1` (config widths
  sample points, never ranges); and QA for this mode compares **values and layout**, not only
  pixels — see `agents/qa.md`'s `design_url` branch.
  Needs a real `playwright` install (not just the Playwright MCP); the extractor says so
  explicitly and exits non-zero rather than degrading to a guess.
- `html_zip` — buildable for both Elementor and ACF (specs A/B/C, all built): the discovery gate
  continues past Q3 into the `html-project-extractor` page-list checkpoint instead of the Figma
  hard gate. For **Elementor**, `elementor-planner`/`elementor-foundation-builder` read
  `pages/<slug>/design/` directly (via `scripts/normalize_html_for_elementor.py`, a deterministic
  script — no separate translation agent, no `pages/<slug>/figma/` directory for this path). For
  **ACF**, the spec/transplant pipeline takes over after extraction (`html-parser` →
  `html-acf-planner` → `html-acf-builder` → `html-php-writer` → `html-theme-assembler` →
  `html-deployer` → `html-qa` → `html-fingerprint-auditor`, orchestrated by `/dev-build`'s ACF
  html_zip branch); the `acf-*` Figma family is never invoked for this mode. For `builder: acf`
  the brief is followed by two more `/dev-start` gates: theme target (`deploy_mode` + `pages`)
  and publish policy (`publish`). `figma_source` is not written for this mode.
  See `dev-dispatch` §2's HTML rows and CLAUDE.md's HTML-ZIP roster note.
- `prompt` — recorded but not yet buildable for Elementor/ACF; the discovery gate stops right after
  Q3 with an explanation instead of continuing past the Figma hard gate. `figma_source` is not
  written for this mode.
- Absent in older `project-config.json` files (pre-dating this field) — never treated as an error;
  no agent hard-fails on its absence today.

### HTML-ZIP-only fields — `allow_homepage_build`, `html_source`, `build_sequence`, `approvals`

These four fields are written **only** along the `input_mode: "html_zip"` path — by the
`html-project-extractor` agent and the page-build pipeline that consumes its output, or, on the
HTML→Elementor route (which runs no extractor ahead of it), by `html-to-native-elementor`'s own
Step 1a under the identical precondition. A Figma-based or prompt-based project never gains them.
All four are additive; their absence is never an error for any existing project.

- **`project.allow_homepage_build`** (bool, default `false`/absent) — the narrow, dynamic escape
  hatch for the blanket `rules.never_modify_homepage` guard every existing homepage-write agent
  hard-stops on. Written `true` only after the page-list checkpoint has been approved and the
  homepage confirmed (see `approvals.page_inventory` below) — never set speculatively. Checked via
  `scripts/checkpoint.py homepage-build-allowed <slug>` (prints `OK` or `BLOCKED:<reason>`), which
  also requires the slug to match `build_sequence.homepage` once that's set.
- **`html_source`** — `{"archive_path": "./source/html-site.zip", "status": "pending-analysis" |
  "pages-detected" | "homepage-confirmed", "homepage_candidate": "<slug>" | null,
  "homepage_confirmed": bool}`. Tracks the HTML ZIP extraction/homepage-confirmation lifecycle
  ahead of any page build.
- **`build_sequence`** — `{"detected_pages": ["home", "about", ...] (homepage-first order),
  "homepage": "<slug>", "current_page": "<slug>", "mode": "sequential", "require_page_approval":
  true}`. `mode` and `require_page_approval` are always `"sequential"`/`true` today — no other mode
  exists yet.
- **`approvals`** — `{"page_inventory": {"status": "awaiting-approval" | "approved"}, "pages":
  {"<slug>": {"status": "not-started" | "planned" | "building" | "qa-blocked" |
  "awaiting-review" | "approved"}}}`. `approvals.pages.<slug>.status` is exactly the value
  `scripts/checkpoint.py page-can-start <next-slug>` reads — for the page immediately
  *preceding* `<next-slug>` in `build_sequence.detected_pages` — to decide whether `<next-slug>`
  may start.

**Wired:** `elementor-page-builder.md` and `acf-page-assembler.md`'s homepage guards call
`homepage-build-allowed` before their unconditional STOP, but **only** when
`project.input_mode == "html_zip"` — the one path that ever legitimately needs to write the
homepage. Figma/`prompt` sources keep the unconditional stop, no exception, no gate call.

### `qa_breakpoints` — single source of truth for all QA/verify widths

Every QA and verification skill (`qa-visual-capture`, `qa-wp-checklist`, `elementor-globals-verifier`,
and any future builder's equivalent) reads its test widths from `qa_breakpoints`, never from a
hardcoded list of its own. Builder-agnostic (Elementor, ACF, and Gutenberg all read the same field).

- **`core`** — `[1920, 1024, 375]`. Always run, every build/QA pass. Cheap, covers desktop/tablet/mobile.
- **`full`** — `[2560, 1920, 1440, 1366, 1024, 768, 480, 375, 340]`. Pre-launch / final sign-off only.
- Portrait widths only — no landscape rotation tests.
- Skills combine computed-style extraction at every width in the active tier in a single pass;
  screenshots are only taken at the key widths within that tier (desktop/tablet/mobile), not every
  width in `full`.
- Default tier is `core` unless a skill is explicitly invoked in pre-launch/final-QA mode, or the
  developer asks for the `full` sweep.
- If `qa_breakpoints` is absent from an older `project-config.json`, fall back to the `core` array
  above — never hardcode a different default.

### `approval_mode` — how much the pipeline pauses (default `interactive`)

Builder-agnostic. Controls per-change pausing during a build (reduces developer waiting on repeat/large jobs):
- **`interactive`** (default) — pause for confirmation before each change. Best for existing/prod pages.
- **`batch`** — approve the plan once, then run non-destructive draft generation straight through
  (still runs per-section QA + auto-fix). Best for repeat projects / large page counts. (The
  `acf-frontend-developer` `--batch` flag already implements this per-section.)
- **`autonomous`** — staging-only, with rollback + hard gates.
Regardless of mode, ALWAYS stop for: destructive actions, missing design data, ambiguous requirements,
production writes, repeated QA failure, and out-of-scope changes.

### `acf_code_gate` — opt-in deterministic ACF code-review gate (default `false`)

Feature flag for the ACF code-review gate that runs in `acf-frontend-developer` (Step 2A.4) after a
section's code is generated and BEFORE the browser opens. When `true`, machine-driven checks run
first — HARD-BLOCK: `php -l`, Sass compilation, ACF field↔template wiring, PHP↔SCSS class match
(against `class-map.json`), valid repeater/group structure, confidently-detected unescaped output;
WARNING-ONLY: full PHPCS, PHPStan/Psalm, Stylelint, heuristic hardcoded-content. Default **off** so it
never disrupts the already-working ACF pipeline until a developer opts in; absent → treated as `false`.

---

## CSS Naming Convention (ACF Field Name Based)

CSS class names derive directly from ACF field names. This ensures backend and frontend are always in sync.

### Rules

- Layout name: `hero_banner` (ACF snake_case)
- Section wrapper class: `hero-banner` (underscores → hyphens, NO prefix)
- Element classes: `hero-banner__<suffix>` where suffix = ACF field name minus the layout prefix

### Examples

| ACF Field Name | CSS Class |
|----------------|-----------|
| `hero_banner` (layout) | `hero-banner` (section) |
| `hero_banner_heading` | `hero-banner__heading` |
| `hero_banner_image` | `hero-banner__image` |
| `hero_banner_cta_text` | `hero-banner__cta-text` |
| `features_listing` (layout) | `features-listing` (section) |
| `features_listing_title` | `features-listing__title` |
| `features_listing_items` | `features-listing__items` |

### class-map.json format

Generated by `template-builder` after each layout is created. Read by `scss-writer` before writing any SCSS.

```json
{
  "hero_banner": {
    "section": "hero-banner",
    "hero_banner_heading": "hero-banner__heading",
    "hero_banner_subheading": "hero-banner__subheading",
    "hero_banner_image": "hero-banner__image",
    "hero_banner_cta_text": "hero-banner__cta-text"
  },
  "features_listing": {
    "section": "features-listing",
    "features_listing_title": "features-listing__title",
    "features_listing_items": "features-listing__items"
  }
}
```

---

## UI/UX Global Rules

These apply to ALL generated frontend code — no exceptions.

### Hover Effects

All interactive elements must include hover effects with smooth transitions.

```scss
transition: all 0.3s ease;
```

Required elements and behaviors:

| Element | Hover Behavior |
|---------|---------------|
| Buttons | Background color change |
| Links | Underline animation or color change |
| Navigation items | Subtle color/underline transition |

### Mobile Navigation (Hamburger)

Every project must implement mobile hamburger navigation automatically.

Requirements:
- Hamburger icon visible on mobile breakpoints (≤ 768px)
- On click → menu slides from right to left
- Use smooth slide animation: `transform: translateX(100%) → translateX(0)`
- Menu overlay covers the screen
- Close (×) icon must be available inside the open menu

```scss
// Example animation pattern
.nav__mobile-menu {
  transform: translateX(100%);
  transition: transform 0.3s ease;

  &.is-open {
    transform: translateX(0);
  }
}
```

### Form Engine Rule

Form sections are rendered via plugin shortcodes, not raw hand-written HTML forms.

- Read `project.form_engine` from config
- `gravity_forms` → output `do_shortcode('[gravityform id="x"]')`
- `contact_form_7` → output `do_shortcode('[contact-form-7 id="x"]')`
- `none` → keep placeholder comment and request direction

---

## output-summary.md Format

Every sub-agent must generate this file after completing its work. The orchestrator reads summaries — not full files — to minimize token usage.

**Location:** `pages/<page-slug>/<agent-name>/output-summary.md`

```markdown
# Output Summary — [Agent Name] — [Date]

## Files Created
- path/to/file1.php
- path/to/file2.scss

## Classes Used
- hero-banner
- hero-banner__heading

## Fields Generated
- hero_banner_heading (text)
- hero_banner_image (image)

## Status
COMPLETE / PARTIAL / FAILED

## Notes
Any issues, warnings, or decisions made during execution.
```
