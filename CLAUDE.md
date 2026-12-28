# Claude instructions for `mod_checklist`

This file is auto-loaded as context whenever Claude works in this plugin's
directory tree. **Fleet-wide standards live in `~/dev/CLAUDE.md`** (coding
style, CI gates, lang-string rules, the `mdl` environment, git rules) — do not
repeat them here. This file keeps only what is true for this plugin, as rules
with a one-line reason each; keep it under ~250 lines, because every session
and every subagent pays for it on every cache write. Measurements, incidents
and the long version of a gotcha go to `docs/` (export-ignored) with a pointer
from the rule.

Plugin context: a Moodle **activity module** ("Checklist"): a teacher's list of items that students
tick off, teachers mark and comment, with progress bars, a report, grades, completion and a Moodle App
view. It owns six tables (`checklist*`, five with personal data) and no dependency on other plugins.
Supports Moodle **5.3 only**. CI is the moodle-an-hochschulen reusable workflow (through
`uaiblaine/moodle-workflows`), one job, `ci-503`, in `.github/workflows/ci.yml` — **update it when
`supported` changes**. The checkout is `~/dev/moodle-checklist`, the GitHub repository
`uaiblaine/moodle-checklist`, mounted into m503 and m503b at `mod/checklist` (see
`~/dev/moodle-dev/plugins.conf`); development happens on m503.

This is a **fork** of `davosmith/moodle-checklist` by Davo Smith (remote `upstream`, branch `master`),
forked at 776907f (version 2026092500). Default branch here (planned): `MOODLE_503_STABLE`. Sync with
`git merge upstream/master`, keeping our `.github/workflows/ci.yml` (and upstream's `moodle-ci.yml`
deleted), `README.md` (upstream edits `README.txt`), the `version.php` range and fork fixes. Keep the
diff upstream-friendly: fix defects where they live, leave upstream's structure, names and comments
alone unless a comment is wrong or fails a gate (fork-mode comment audit). Keep the credits in the
README.

## Agent orchestration budget (fleet rule, repeated here on purpose)

Section 6 of `~/dev/CLAUDE.md` (`moodle-dev/CLAUDE.fleet.md`) is the authority and says why.
This short copy reaches sessions that do not load that file: cloud sessions and checkouts
outside `~/dev`. Every subagent gets the model and effort of its role from its agent
definition, and none runs on the session model.

| Role | model | effort | agent |
|---|---|---|---|
| Mechanical sweeps, greps, renames, counts, log reading | `haiku` | `medium` | `fleet-sweeper` |
| Checklists against evidence (handoff counts, spec lines against a sweep log, lang lockstep) | `haiku` | `high` | `fleet-checker` |
| Readers, measurers, graders | `sonnet` | `medium` | `fleet-reader` |
| Refuters and verifiers of a blocking finding | `sonnet` | `high` | `fleet-verifier` |
| Well-scoped implementation (established cause, settled design, written recipe) | `sonnet` | `medium` | `fleet-fixer` |
| Non-trivial implementation (open design, several files, long tasks) | `opus` | `medium`, `high` for tier 3 | `fleet-implementer` |
| Consolidators, critics, estimators, ADR and documentation drafters | `opus` | `medium` | `fleet-synthesist` |

- Launch the `Agent` tool with `subagent_type: "fleet-*"`; the definition carries the role's
  model and effort (`mdl claude-setup` installs them). Where they are not installed, pass
  `model` and `effort`. Aliases only; never `fable`; raise an implementer to `high` for a tier-3
  change (SQL, upgrade steps, privacy, web services, authentication, capabilities, file serving),
  to `xhigh` only for a long-horizon task whose prompt says why; never `xhigh`/`max` on Sonnet or
  Haiku.
- No long command inside a subagent: `mdl ci --matrix`, `mdl mutate` and Behat run from the
  main session in a background Bash command; a subagent runs the fast gate its prompt names and
  reports the command with its counts.
- Workflows only on the user's opt-in, every `agent()` with `agentType: 'fleet-*'`, under 10
  agents. Advisor off by default.
- Check once, in proportion: the tests of what you changed once, the tier's gate once on the
  final head, no benchmark or re-run of a passing test unless asked. Checks a rule requires
  (refusal tests, mutation sweep) stay, and a tier-3 change or a bug that is hard to reproduce
  gets as much checking as it needs.
- Do what was asked; list other work worth doing at the end and leave it alone. The same defect
  at a sibling is part of the fix.
- Think independently: another agent's finding or objection is a claim to check against the
  source, not an order, and only the owner authorises a commit, a push or a merge.

## Commands

```sh
mdl ci moodle-checklist --matrix --behat      # tier-3 gate (5.3 x PHP x DB)
mdl phpunit m503 mod_checklist                # targeted tests
mdl behat m503 @mod_checklist                 # Behat tests
mdl grunt m503 mod/checklist                  # rebuild amd/build (commit with src)
mdl purge m503                                # after PHP changes that affect output
```

In a Claude Code cloud session none of `mdl`, the stacks or `~/dev/CLAUDE.md` exist; use `mpci` (see
`moodle-dev/cloud/README.md`). It cannot run Behat, PHP 8.4 or MariaDB, so the owner runs the gate the
change's tier asks before merging.

## Code layout

```
lib.php                    module callbacks, grades and the completion email, reset, calendar refresh
locallib.php               checklist_class: page logic, item edit/mark actions, report HTML, progress
renderer.php               HTML of the teacher's list of one student, the edit list and the old progress bars
view.php edit.php report.php import.php export.php index.php   pages
updatechecks.php           AJAX tick saving used by amd/src/student_page.js, answers in JSON
autoupdate.php             functions that tick items from completion and course completion
db/events.php              observer on every event ('*') -> classes/local/autoupdate.php
classes/local/             checklist_item, _check, _comment, _comment_student, autoupdate,
                           output_status (what the list shows), progress_info, previous_completions, duplicate_checks
classes/external/          update_item_state (web + app), update_student_comment (web)
classes/output/student_page.php + templates/student_*.mustache   the student's page, the preview and the activity report
classes/output/mobile.php + templates/mobile_view_checklist_{latest,ionic5} + mobileapp/mobile.js
classes/completion/, classes/courseformat/overview.php, classes/task/ (ad hoc grade updates)
backup/moodle2/            backup/restore
yui/                       link selector of the edit page (still YUI)
```

## Versions

`$plugin->version` follows upstream's date numbers; a fork bump takes the current date (`YYYYMMDD00`).
On a `version.php` conflict in an upstream sync keep the higher number. Upgrade steps added by the fork
need an idempotent body, because an upstream step dated below the fork's version is skipped on a fork
site, and a site that comes from upstream stands above the fork's earlier steps.

## Architecture gotchas

- `checklist_item.userid = 0` is a teacher's item; any other value is that student's private item.
  Grades and progress count only the teacher's, required, visible ones.
- Which mark counts follows `teacheredit`: student only reads `checklist_check.usertimestamp > 0`,
  otherwise `teachermark = CHECKLIST_TEACHERMARK_YES`.
- An item with a `groupingid` exists only for members of that grouping: filter it wherever items or
  totals are computed (page, grades, report, app).
- Ticks arrive by three routes (`updatechecks.php`, the page's POST and `update_item_state`): a rule
  added to one must hold on all.
- What the student's page says about an item (done, waiting, left) is decided in `student_page.php` only.
  The script asks the server after each save and never counts by itself, so the rules have one place.
- The student's page is `.mod_checklist-page` in `styles.css`: its rules read only `--mod_checklist-*`
  tokens, declared once from `--dimensions-*`, then `--bs-*`, then a literal (fleet Design System).
- The autoupdate observer runs on every event of the site: return early and cheaply.
- Much HTML is string concatenation in `renderer.php` and `locallib.php` (upstream's); the report's
  markup is in `locallib.php`, so its styles are scoped by `.path-mod-checklist`.
- `styles.css` scopes selectors with `:where()` to keep upstream's specificity; `renderer.php` puts
  `mod_checklist` on its outermost wrappers.
- The Moodle App templates use `<% %>` delimiters and are excluded from the Mustache lint in
  `.moodle-plugin-ci.yml`; the handler picks the `latest` or `ionic5` template by app version.

## Testing notes

- PHPUnit is in `tests/*_test.php`; `tests/generator/lib.php` creates instances. Behat
  (`tests/behat`) has its own steps for items and ticks in `behat_mod_checklist.php`.
- `tests/marketplace_readiness_test.php` pins the plugins directory rules.

## When in doubt

Follow the patterns in existing files.
