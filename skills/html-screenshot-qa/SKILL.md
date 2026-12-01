---
name: html-screenshot-qa
description: Visual QA protocol for HTML→ACF builds — the pixel gate that referees every QA iteration. Serve the source HTML statically, batch-capture source and live WordPress full-page shots (sections sliced by coordinates, one browser for all jobs), pixel-gate every pair deterministically; the fingerprint diff explains failures, and vision verifies findings on crops and judges what neither instrument can name. Used by the html-qa agent every fix-loop iteration.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Visual QA: Source HTML vs WordPress — the referee of every iteration

Done = every route 200s, no PHP fatals, and each page **passes the pixel gate** at
desktop/tablet/mobile. This skill is the REFEREE of the html-qa fix loop: the pixel gate
runs every iteration and is what decides pass/fail — the fingerprint diff
(`html-fingerprint-diff` skill) explains failures, it never closes them, and its silence
never passes a failing pair. Vision is spent in two narrow places only: verifying
fingerprint findings on evidence crops before they route, and judging failures the
fingerprint can't explain (image content, gradients, z-order/overlap, canvas/iframe/video
internals, overall gestalt). The WordPress side is the CLIENT site connected via the DEV
Connect bridge — get its URL from `dev/get-site-context`, never from a file and never by
asking.

## 1. Serve the source render (the reference)

```bash
(cd source && python3 -m http.server 8123 &>/dev/null &)   # background; kill when done
curl -s -o /dev/null -w "%{http_code}" http://localhost:8123/index.html   # 200
```
The reference is the source served over HTTP (file:// breaks JS/fonts). The candidate is the
live WP page.

## 2. Screenshot both sides — one batch, one browser

Build a jobs file covering every url × viewport for the CURRENT loop scope — desktop first
(widest of `tokens.breakpoints`; fallback 1920x1080), tablet/mobile (768x1024, 390x844 or
the spec's own) only after desktop passes; on re-runs, only the affected pages:

```json
[{"url": "http://localhost:8123/index.html", "out": "qa/screens/source/home/1920x1080", "viewport": "1920x1080"},
 {"url": "https://<client-site>/",           "out": "qa/screens/wp/home/1920x1080",     "viewport": "1920x1080"}]
```

The `qa/screens/{side}/{page}/{viewport}/` layout is a contract: `verify_crops.py --shots`
reuses these exact full-page shots for finding verification, so nothing is captured twice.

```bash
python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-screenshot-qa/scripts/screenshot_sections.py" \
  --jobs-json qa/jobs.json --parallel 6
```

- **Jobs run concurrently** (`--parallel`, default 4) in independent browser contexts —
  capture time is settle-wait-bound, not CPU-bound, so 6-way concurrency cuts a full
  pages×viewports×sides sweep roughly 4–5× (measured: 6 jobs 38.6s → 8.5s) with no
  accuracy cost: each job owns its own context, so settles/scroll-primes/measured boxes
  cannot interact across jobs. Use `--parallel 1` only when debugging a single capture.
- ONE Chromium serves every job (6 launches per page became 1). Per job the script loads,
  settles, scroll-primes (so GSAP/reveal animations fire), settles again, takes ONE
  full-page shot, and **slices each `[data-section-id]` (fallback: top-level sections) from
  that same shot by its own document coordinates** — never per-section scrolling, which
  cost 0.5s+ a section and caused false diffs (sticky headers/parallax/reveal states
  differ per scroll position; the accuracy-auditor learned this first).
- **Animation rule**: a premature capture looks broken when it isn't (and hides real
  defects). If a section still captures mid-animation, increase `--settle-ms` (per-job
  `settle_ms` also works); do not report animation-in-flight as a defect.
- Requires `pip3 install playwright pillow && python3 -m playwright install chromium`.
- Draft pages don't render publicly — QA runs on published pages; drafts get a
  values-readback note in the report, not a screenshot verdict.

## 3. Compare — pixel gate referees, fingerprint explains, vision verifies

**3a. Pixel gate (deterministic, zero-LLM — the referee).** Run
`python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/scripts/visual_compare.py" <source.png> <wp.png> <diff.png>`
with `fail_at = min(2000, max(500, round(0.002 * w * h)))` — JSON verdicts to `qa/pixelmatch/`. Gate
the FULL-PAGE pair first: PASS → the page is visually done this viewport, never load any
image. FAIL → gate the section slices (paired by their `NN` index prefix; on a section
count mismatch, treat pairing as structural evidence and stay with the full-page verdict)
to localize which sections fail.

**3b. Fingerprint explanation (still zero-LLM).** Failing pages get a fingerprint capture +
diff (`html-fingerprint-diff` skill — source side named via `--spec/--page`). `causes.json`
names WHAT is wrong in the failing sections with exact values. It is context, not a
verdict: **no finding — not `info`, not `qa-blocked`, not an empty list — ever closes a
failing pixel pair.** Explanation ≠ resolution.

**3c. Vision, two narrow jobs.** FIRST, verify: every HIGH/MED finding about to route gets
its `verify_crops.py` evidence crop (with `--shots` pointing at 2's screenshots) and a
CONFIRMED/REFUTED/RECLASSIFIED verdict — only confirmed findings reach fixers. SECOND, the
fallback: a failing section with no confirmed finding covering it gets the classic look —
read the diff PNG (not the two raw
shots — the diff alone carries the signal at ~1/3 the tokens); load a raw pair only when
the diff is genuinely ambiguous. Red-cluster position → hypothesis; scattered red inside
text areas is usually font rendering noise → drop it unless family/size(>2px)/weight/color
is actually wrong (false positives cost more developer time than missed bugs). Classify
every surviving difference:

| Category | Typical cause | Route fix to |
|---|---|---|
| missing/extra element | dropped wrapper or child in a partial | html-php-writer |
| layout/spacing shift | wp-added classes/markup (menus, CF7, images) | html-theme-assembler (wp-compat.css) or html-php-writer |
| typography/color | missing font enqueue, token drift | html-theme-assembler |
| wrong/missing image | manifest slot mapping, media import | html-deployer (attachment map) or html-theme-assembler (manifest) |
| stuck hidden / no animation | missing `data-*` hook or JS not enqueued | html-php-writer / html-theme-assembler |
| content mismatch | seed data drift from spec sample | html-theme-assembler (seed/content) or html-deployer (seeding) |

Severity: HIGH (broken/missing/illegible) / MED (clearly off but readable) / LOW (minor px
drift). Ignore: WP admin bar, cursor, scrollbar artifacts, sub-pixel antialiasing.

## 4. Report & loop

Write the visual section of `qa/report.md`: per page → per section verdict (pixel-gate
pass / failing with confirmed cause / failing on vision verdict), pixel-gate numbers, both
screenshot paths, each routed issue with severity, category, verdict, and fixer — root
causes ranked `structure > content > globals > geometry > widget_styling > decorative`
(one cause per symptom cluster, the plugin-wide convention). After fixes land (re-deployed
via `html-deployer`), re-capture ONLY the affected pages (a fresh jobs file scoped to
them), re-run the gate, re-explain only what still fails — loop until every pair passes
the pixel gate, **max 3 fix iterations per page** (then mark the page `qa-blocked` with
its open causes and stop looping on it). Tablet/mobile run the same loop after desktop
passes.
