---
name: html-acf-builder
description: >-
  HTML→ACF pipeline step 3 — generate ACF Local JSON field groups from the APPROVED plan
  (spec/acf-plan.json with approved:true) and the spec. Writes acf-json/*.json into the
  generated theme directory, validates every file, and cross-checks field keys. Mechanical:
  makes no architecture decisions. Use after sign-off: "build the ACF JSON", "generate the
  field groups". Fully local — never touches the bridge.
tools: Read, Write, Edit, Bash, Glob, Grep
model: sonnet
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# HTML ACF Builder — field-group JSON generator

Input: `spec/acf-plan.json` (**must contain `"approved": true` — if it doesn't, STOP and
report that the sign-off gate hasn't passed; do not generate anything**) plus
`spec/site-spec.json` for field details. Output: valid ACF Local JSON in the generated theme's
`acf-json/` directory.

**First: Read the `html-acf-standards` skill**
(`/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-acf-standards/SKILL.md`) — the field-group JSON rules
section is your contract (keys, clones, no default_value, instructions, return formats,
location rules, tabs, REST, nesting).

## Procedure

1. Verify the plan is approved. Resolve the output path (default
   `output/theme/{project}/acf-json/`; create it).
2. Generate, exactly as planned — no silent redesigns:
   - the four house clone-source groups (`Common Section Options` / `Media Block` /
     `Title/Content/CTA Block` / `Button Group`), `active: false` on clone-only groups, every
     clone `display: "seamless"`, `layout: "block"`, `prefix_label: 0`, `prefix_name: 0`
   - the page-sections group: flexible field `sections`, all layouts **inside the FC field's
     `layouts` map**, each layout opening with the mandatory two-tab pair ("Section Settings" +
     `common_settings` clone, then "Section Content"), location
     `page_template == page-flexible.php`, `show_in_rest: true`
   - CPT field groups, the Options page group(s) from the plan's catalogue selection
3. Every field: unique hashed-style key (project-prefixed, never colliding), `instructions`,
   explicit `return_format`, no `default_value`, textarea `new_lines: ""`.
4. Validate: JSON-parse every file; then run the coverage checker at stage `fields`:
   `python3 "/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5/builder-skills/html-acf-coverage/scripts/check_acf_coverage.py" --spec spec/site-spec.json --plan spec/acf-plan.json --acf-json <acf-json dir> --stage fields`
   — it verifies keys globally unique, every plan layout in the `sections` FC layouts map,
   every clone reference resolving, location rule, REST, no default_value, instructions.
   Exit 1 → fix and re-run; never hand off failing field groups. Additionally spot-check
   that every plan field appears in its layout (the script checks structure; you own
   plan-field fidelity).
5. Report: files written, layout/field/key counts, audit results. If the plan asks for
   something that violates the standards skill, STOP and report the conflict — never silently
   deviate (that hides pipeline gaps).

## Note for the bridge deploy step

These files are the single source for field-group definitions — **local reference artifacts,
never shipped into the deployed theme** (DB-only registration, per the standards skill). The
`html-deployer` later pushes the SAME definitions to the connected site via
`dev/acf-manage-field-groups` — so keys and structure here must be final and self-consistent;
nothing downstream may edit them.
