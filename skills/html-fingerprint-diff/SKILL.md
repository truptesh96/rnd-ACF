---
name: html-fingerprint-diff
description: >-
  The cause layer of the HTML→ACF pipeline — diff the render INSTRUCTIONS
  (layout tree + computed styles + text runs + asset identities via CDP
  DOMSnapshot) of the live WordPress site against the source HTML, instead of
  comparing painted pixels. Produces named, routable findings ("h2 font-size
  28 vs 32", "paragraph text differs", "image asset hash mismatch") in
  causes.json, plus the designer-facing causes-viewer.html. Used TWICE: by the
  html-qa agent as the EXPLAINER of pixel-gate failures in its fix loop (the
  pixel gate referees; this names the cause), and by the html-fingerprint-
  auditor agent for the final report after that loop has passed. Read it
  before running any fingerprint capture or diff.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# HTML Fingerprint Diff — the cause layer, and the final report

Screenshot comparison tells you WHERE something looks wrong; it cannot tell
you precisely WHY. This skill captures each side's **paint fingerprint** —
every rendered leaf (text run, image, painted box) with its geometry,
typography, colors, and asset identity — and diffs the two fingerprints into
findings with names, values, and a responsible agent. `causes.json`
**explains**. It is deterministic (no vision judgment), so the same build
always yields the same findings — but it is the EXPLAINER, never the referee:
in the html-qa loop the pixel gate decides pass/fail, this instrument names
the cause of each failure, and every HIGH/MED finding is vision-verified on
an evidence crop (`verify_crops.py`) before it routes to a fixer. Two
consumers, one instrument: `html-qa` runs it on pixel-gate failures each
fix-loop iteration, and `html-fingerprint-auditor` runs it once at the very
end — its report is the pipeline's final deliverable, the artifact handed to
the designer.

## What it measures

A **leaf** is something that actually paints:

| kind | identity | compared |
|---|---|---|
| `text` | block-merged normalized text (runs concatenated per block ancestor, so reflow/wrap differences never fragment the comparison) | bbox, font-family/size/weight/style, line-height, letter-spacing, color, text-transform, text-align |
| `image` | `currentSourceURL` basename + sha256 content hash | bbox, natural dimensions, border-radius, asset bytes |
| `box` | visible-paint role signature (bg / bgimg / border / shadow) | bbox, background-color/-image, border, radius, shadow |
| `external` | iframe/video/canvas/embed | bbox ONLY — content explicitly not verified (vision territory; disclosed, never pretended) |

**Structural nodes never emit leaves.** A div with no visible paint produces
nothing — WP wrapper soup is invisible to the diff by construction. Inline
`<svg>` is an image-like leaf identified by a hash of its markup stamped
pre-snapshot; per-shape diffing is out of scope.

## Capture protocol (scripts/capture_fingerprint.py)

Same Chromium both sides, dsf 1, back-to-back captures on the same machine:

1. Scroll-prime with **instant** scrolling (`scroll-behavior:smooth` makes
   `scrollTo` animate; primed reveals then fire by race — hard-learned).
   Lazy images are flipped to eager first (out-of-viewport `loading=lazy`
   fetches are cancelled nondeterministically otherwise) and explicitly
   waited to completion.
2. `document.fonts.ready`, then section elements are stamped
   `data-fp-section` (`data-section-id` preferred; header/footer landmarks +
   top-level blocks as fallback — raw source HTML carries no section ids).
3. **Layout-settle, two tiers**: strict — two consecutive `DOMSnapshot`s
   decode to identical projections (bbox + styles + animation values); after
   a grace period (`--min-settle-ms`, default 5s) perpetual animation may be
   settled *around* once consecutive diffs stop producing new keys. Finite
   entrance animations therefore finish; only true perpetual motion gets
   excluded.
4. **3 snapshots**; deltas between a side's own snapshots mark unstable
   leaves:
   - `unstable: geometry` — bbox/styles changed without transform/opacity
     changing, or the leaf is ephemeral. Excluded from comparison, disclosed.
   - `unstable: motion` — only transform/opacity changed. Geometry skipped
     (union bbox stored), but **text, font, color, and asset hash are still
     compared** — a carousel's content is verified even mid-spin.
5. Every unique asset URL fetched once through the page context →
   `sha256[:16]` + bytes + natural dimensions. `data:` URIs are DECODED
   (base64 / percent-encoding) before hashing/sizing so an inlined image and
   the same image served as a file share one identity — hashing the URI text
   made byte-identical images unable to match themselves whenever one side
   inlines and the other serves files (every asset became a phantom
   asset_diff with bytes inflated by the base64 4/3 ratio).

```bash
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-fingerprint-diff/scripts/capture_fingerprint.py" \
    --url <wp-url> --out <run>/<page>/<viewport>/fingerprint-wp.json --viewport 1920x1080
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-fingerprint-diff/scripts/capture_fingerprint.py" \
    --url <source-url> --out <run>/<page>/<viewport>/fingerprint-source.json --viewport 1920x1080 \
    --spec spec/site-spec.json --page <slug>
```

**Section symmetry + naming (both matter for pairing quality):**
- Section discovery is SYMMETRIC: on the `data-section-id` side, every outermost
  visible block the tagged sections don't claim (topbar, banners) is adopted as a
  section too — the same regions become sections on both sides, wherever they nest.
- The raw-HTML side has no `data-section-id`, so its sections get tag-based names
  (`div`, `section-2`) — useless for pairing. **Always name it, from the spec**:
  `--spec spec/site-spec.json --page <slug>` locates each section by the spec's
  own identity — DOM id first, then tag+classes in document order — and stamps
  its spec id. Exact per section, no count-match requirement: the identity was
  recorded at parse time, this carries it through instead of guessing it back.
  Fallbacks when no spec is at hand: `--section-names-from <wp fingerprint.json>`
  (capture WP first; count-accurate against the live build) or
  `--section-names "a,b,c"` — both apply positionally to the body sections
  between header and footer, ONLY when counts match exactly (mismatch → logged,
  safe tag-name fallback). Generic tag ids never count as id-matches in
  pairing — `div` on one side cannot claim a different `div` on the other.
- Every leaf also records its **structural `path`** relative to its section root
  (`div:0/ul:1/a:0`, nth-of-type indexes) — the transplant method makes paths
  identical on both sides by construction, and the diff pairs leaves on them
  first (below).

Requires the local Python Playwright package (same dependency as
`html-screenshot-qa`'s capture script) — not the Playwright MCP.

## Normalization (the equivalence spec)

Pure functions in `scripts/snapshot_decode.py`, unit-tested by
`scripts/test_normalize.py` — run the tests after ANY change there. Colors →
`rgba(r,g,b,a)` 0–255; font-family → first family lowercased; weights
numeric; lengths on a 0.5px grid (bbox included); line-height to 0.1px; text
NFC + whitespace-collapsed + zero-width-stripped, case kept (text-transform
is a style); bg-image → `none | url:<hash> | gradient:<canonical>`;
transform/opacity live in the animation domain (`anim`), never compared as
appearance.

**Null test** (the instrument's calibration): the same page captured twice
must produce IDENTICAL fingerprints on stable leaves — exact equality, no
tolerance. Any flapping value is a normalization bug: fix the normalizer,
NEVER add tolerance ad hoc. Source-vs-source must stay at exactly 0 findings.

## Comparison (scripts/diff_fingerprints.py)

```bash
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-fingerprint-diff/scripts/diff_fingerprints.py" \
    --source fingerprint-source.json --wp fingerprint-wp.json \
    --out causes.json --mode full   # or: geometry
```

- Section pairing: DP alignment (exact id > fuzzy id > near-equal height)
  with a missing/extra/replacement vocabulary. `__page__` buckets (leaves
  outside any section — untagged headers/footers) pair with each other and
  are compared leaf-by-leaf instead of surfacing as MISSING.
- Leaf matching is **path-first**: leaves sharing (kind, structural `path`)
  are the SAME element by transplant construction — paired unconditionally
  before any heuristic runs, even when their content differs (that becomes a
  content finding on a certain pair, not a missing+extra guess). Per-section
  `matched_by_path` in causes.json says how much of the diff ran on identity.
  The remainder (old fingerprints without paths, WP-injected wrappers that
  shifted paths, genuinely restructured sections) falls back to
  order-preserving DP in paint order: text matches case-insensitively (case
  is style); images by hash > basename > dimensions; boxes by role signature
  + section-relative IoU. In full mode a leftover missing+extra pair of the
  same kind in the same slot (IoU ≥ 0.5) merges into ONE content finding —
  the field-mapping-changed-a-value detector.

### Anti-cascade passes (one wrong alignment must never become thirty phantom findings)

Learned from a real audit where 148 findings reduced to ~8 root causes — the
measurement was right, the interpretation cascaded. All passes act on
the MATCHING/REPORTING layer only; capture and normalization are untouched,
and nothing is silently dropped — reclassified findings keep their raw data
in causes.json (`classified_as`, `absorbed_by`, notes).

0. **Shift absorption (widened).** Coherent displacement collapses to ONE
   `section_content_shift` per axis — vertical AND horizontal (`axis` field),
   plus one secondary vertical cluster (`cluster: 2`) when the leaves the
   primary shift doesn't cover agree on their own displacement. Per-leaf
   deltas are reported net of the nearest shift. And a `font_diff` carrying a
   font-size/line-height change demotes every downstream position/size delta
   in its section to `low` with `absorbed_by: "font_diff"` — re-wrapped lines
   are consequences, not findings.

1. **Replacement rescue.** A missing/extra section pair whose LEAVES largely
   match (≥50% content-keyed alignment, heights within 2×) is the same
   section renamed/drifted — it is diffed as a pair (`matched_by: rescued`,
   one `section_matched_with_drift` info note) instead of emitting
   section_missing + section_extra + section_replaced + a leaf_missing per
   child. Corroboration is leaf content, so a genuinely missing section
   still reports section_missing.
2. **Pairing refinement.** Within groups of interchangeable same-kind pairs
   (same box role / image hash / normalized text), the WP side is
   re-assigned by minimum total bbox distance — paint-order DP can
   cross-match two decorative blobs whose order swapped and invent two huge
   phantom position deltas.
3. **Relocation.** A leaf reported missing whose exact identity (normalized
   text / asset hash) exists on the other side — among extra leaves or
   inside unpaired WP sections — becomes ONE `leaf_relocated` finding
   (severity `info` when it paints at the same absolute position: pure
   section-bucketing artifact). An extra WP section whose identifiable
   leaves are ALL relocated source content downgrades to info too (the
   floating-wayfinder case). Text/image leaves relocate on content identity
   alone; a box relocates only when its full paint signature (role + style)
   matches AND it paints at the same absolute bbox — the case where an
   approved plan splits one source section into two WP layouts and every
   decorative box in the second half would otherwise become a phantom
   leaf_missing. A box that also moved stays missing: without content
   identity, "same element elsewhere" can't be asserted.
4. **Known-WP classification.** Differences WordPress itself introduces are
   named (`classified_as` + `fix_hint`, severity `info`): `wp_texturize`
   (straight→curly quotes), `wp_image_scaling` (`-scaled.jpg` at the 2560px
   big_image_size_threshold). Literal unresolved `[shortcode …]` text is
   promoted to ONE high `shortcode_unresolved` per section that ABSORBS the
   section's presence/geometry symptoms (`absorbed_by`) — a placeholder id
   that never got substituted explains every "missing" form label below it.
- Geometry: section-relative coordinates (immune to page-level cascade
  shift); tolerance 2px position/size (`--geom-tolerance-px`). **Coherent
  drift detection**: if ≥70% of a section's leaves share the same dy, ONE
  `section_content_shift` finding is emitted and only deviating leaves are
  flagged. When the section's text leaves also show one consistent
  line-height delta, it is attached as `suspected_cause`.
- Instability: geometry-unstable leaves are skipped and disclosed;
  motion leaves still get content/style/asset comparison; externals bbox-only.

## Finding taxonomy (fixed — the router keys off `type`)

```
section_missing | section_extra | section_replaced
section_matched_with_drift | section_content_shift | section_size_delta
leaf_missing | leaf_extra | leaf_relocated
position_delta | size_delta | alignment_changed
text_content_diff | font_diff | color_diff | background_diff
border_diff | radius_diff | shadow_diff | asset_diff | asset_dimension_diff
shortcode_unresolved
```

Every finding: `{id, type, section, severity, route, leaf_ref{kind, excerpt},
source_value, wp_value, bbox_source, bbox_wp}`. `asset_diff` with equal
natural dimensions and bytes within 30% is annotated `likely: recompression`.

**Severities** `high | medium | low | info`. `info` = real, measured,
disclosed — but not a defect to route: expected WP behavior
(`classified_as`), same-position relocations, `absorbed_by` symptoms, rescue
notes. Fixers act on high/medium; the report lists info separately.

**Stable `id`**: sha1 of type + section + leaf identity + style key —
deliberately excluding viewport, values, and bboxes. The same logical
finding keeps its id across viewports (the report dedups on it) and across
re-runs (the html-qa loop marks a high/med id that survives a fix attempt
unchanged as STUCK and escalates instead of re-routing — the anti-infinite-
loop contract).

## Routing map (mechanical — this is why the whole thing exists)

Routes name the fixer agents of THIS pipeline; the orchestrator (`/dev-start`
§ Branch H) decides whether to re-enter the fix loop — the auditor never does.

| finding type | route to |
|---|---|
| `text_content_diff`, `leaf_missing`/`leaf_extra` (text, image) | html-php-writer (template / ACF field mapping) |
| `font_diff`, `color_diff`, `background_diff`, `border_diff`, `radius_diff`, `shadow_diff`, `alignment_changed` | html-theme-assembler (CSS) |
| `asset_diff`, `asset_dimension_diff` | html-deployer (media pipeline) |
| `section_missing`, `section_replaced`, `section_extra` | html-php-writer (section registration) |
| `section_content_shift`, `position_delta`, `size_delta` | html-theme-assembler (spacing/line-height) — usually ONE css cause |

## Scoring

Per-section fidelity **triple** — `{content, style, geometry}` (matched text
chars / matched style props / leaves within tolerance, each over its total).
Resist collapsing these into one number; they route differently. A section
with zero comparable leaves at a viewport (e.g. off-canvas inside a pinned
horizontal reel, or fully reveal-gated at the capture scroll position) is
**not covered** — disclose it as unmeasured, never let it read as a pass.

## Run layout & deliverables

```
qa/accuracy/<YYYY-MM-DD_HHMM>/<page>/<viewport>/
    fingerprint-source.json  fingerprint-wp.json
    causes.json                                   ← diff_fingerprints.py
    wp-fullpage.png  causes-marked.png            ← mark_findings.py
qa/accuracy/<run>/causes-report.md  causes-summary.json  ← build_causes_report.py
qa/accuracy/<run>/causes-viewer.html              ← THE designer handoff (one file)
```

Runs land in timestamped dirs — never overwrite a previous run; the history
is the cross-build comparison. (html-qa's fix loop uses the same scripts with
`qa/fingerprint/iter-N/<page>/<viewport>/` — the loop instrument and the
final audit share one implementation, different directories.)

`causes-report.md` is DEDUPED: one row per logical finding (same `id`) across
viewports, repeated low/info causes with the same type/kind/delta signature
collapsed into one counted line, absorbed symptoms folded into their root
cause's `absorbs` count. Every raw finding stays in causes.json — the report
compresses, it never discards.

`scripts/mark_findings.py --run-dir <run> --project <name>` puts every
finding ON the page and is a standing deliverable of every audit. Two
outputs: `causes-marked.png` per page × viewport (numbered severity-colored
boxes + legend strip, shareable without a browser), and ONE
`<run>/causes-viewer.html` — the inspector the designer works in:

- page tabs + Desktop/Tablet/Mobile switcher; every viewport renders at its
  TRUE device width (mobile in a 390px phone frame, tablet at 768px —
  never stretched to the screen)
- the page is CLEAN by default — no boxes, no overlapping comments; clicking
  a finding in the sidebar highlights exactly that element and pins one
  comment card next to it (severity/route filter chips, prev/next buttons,
  ↑/↓ keys, Esc to clear, optional "outline all" ghost toggle)
- source-only findings (leaf_missing / section_missing) are drawn at their
  translated WP position; section-scale findings draw dashed (viewer) / as
  an edge bracket (PNG) so they don't blanket the page
- vision-verification verdicts (`verification.verdict` written into
  causes.json by the auditor) are first-class: every finding line carries
  its ✓ CONFIRMED / ✗ REFUTED / ↺ RECLASSIFIED badge + note, REFUTED
  findings are hidden by default (a verdict filter chip re-shows them) and
  are NEVER drawn on causes-marked.png — the legend counts them as excluded
  instrument artifacts. Re-run mark_findings.py after verification so
  refuted findings never read as open bugs.

Screenshots are captured settled with the fingerprint discipline and REUSED
on re-runs; pass `--rescreenshot` after a redeploy changes the site.

Never tune any threshold or normalizer to flatter a build.
