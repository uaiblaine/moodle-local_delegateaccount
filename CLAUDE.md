# Claude instructions for `local_delegateaccount`

This file is auto-loaded as context whenever Claude works in this plugin's
directory tree. **Fleet-wide standards live in `~/dev/CLAUDE.md`** (coding
style, CI gates, lang-string rules, the `mdl` environment, git rules) — do not
repeat them here. This file keeps only what is true for this plugin, as rules
with a one-line reason each; keep it under ~250 lines, because every session
and every subagent pays for it on every cache write. Measurements, incidents
and the long version of a gotcha go to `docs/` (export-ignored) with a pointer
from the rule.

Plugin context: a Moodle **local** plugin ("Delegate account") that lets chosen people open chosen
accounts through core's **Log in as**, only while an administrator-created, time-bound delegation is
active, and re-checks that delegation on every page of the delegated session. It owns three tables,
`local_delegateaccount` (the delegations: authorised user, delegated account, start, end, revocation,
who did each, the last use and, once edited, the span of the earlier periods), `local_delegateaccount_caps` (capability overrides applied to delegated
sessions, global or per delegation) and `local_delegateaccount_sess` (the open delegated sessions, ended on
revocation and on uninstall), one MUC application cache (`overrides`), message providers for the
notifications, events for every change and 18 external functions. No dependency on
other plugins. The UI is React (`js/esm/src`, built by core 5.3's `grunt esm`) with SCSS compiled
into `styles.css` by `tools/build-styles.mjs`. Supports Moodle **5.3 only**
(`$plugin->requires = 2026100500`, `$plugin->supported = [503, 503]`). CI is the
moodle-an-hochschulen reusable workflow (through `uaiblaine/moodle-workflows`), one job, `ci-503`,
in `.github/workflows/ci.yml` — **update it when `supported` changes**. Development happens on
m503; this repo is mounted into m503, m503b and the mini cluster at `local/delegateaccount` (see
`~/dev/moodle-dev/plugins.conf`).

This is a **fork** of `didactika/moodle-local_delegateaccount` (remote `upstream`, branch `main`;
upstream also keeps `MOODLE_405_STABLE` for 4.5-5.2). Here `main` mirrors upstream and the fork's
line is `MOODLE_503_STABLE`. Sync with `git merge upstream/main` in a worktree
(`~/dev/wt-delegateaccount-<topic>`), keeping our `version.php` numbers and release string, our
`.github/workflows/ci.yml` (it replaces upstream's file of the same name), the removal of upstream's
`release.yml` (it tags on every `version.php` change: no tag without the owner's word),
`docs-notify.yml` and `dependabot.yml`, `lang/pt_br`, and the fork's fixes. The comments were
audited in own mode: upstream comment hunks conflict on sync, take ours unless upstream changed the
code under them. Releases are named `<upstream release>+uai.<N>`; `$plugin->version` is date-based
and above upstream's: an upstream upgrade step numbered below our last release would never run on our
sites, so renumber it above both sides, keep it idempotent and extend `tests/upgrade_test.php`.
Upstream 1.3.7 removed the setting `realusercourseaccess`; the fork keeps it (owner's decision), and a
merge drops its check in `session_capabilities::apply_real_user_course_access()` without a conflict.
CSS is scoped to `local-delegateaccount` where upstream uses `lda`. The plugin is not on the CAMP registry (forks never are).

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
mdl ci moodle-local_delegateaccount --branch MOODLE_503_STABLE --php 8.4   # one full leg
mdl phpunit m503 local_delegateaccount                                     # targeted tests
mdl behat m503 @local_delegateaccount                                      # Behat smoke tests
mdl grunt m503 local/delegateaccount                                       # rebuild js/esm/build (commit with src)
mdl purge m503                                                             # after PHP changes that affect output
```

`styles.css` is generated: edit `styles.scss` and `scss/`, then run
`node tools/build-styles.mjs <a 5.3 core checkout with node_modules>` (`--check` compares only).
From a worktree, `MDL_GRUNT_SRC=<worktree> mdl grunt m503 local/delegateaccount` builds its sources. No
gate runs the Jest tests of `js/esm/tests`: run `npx jest public/local/delegateaccount` in a 5.3 core
checkout with the plugin in place.

In a Claude Code cloud session none of `mdl`, the stacks or `~/dev/CLAUDE.md` exist. The cloud
environment's setup script (`moodle-dev/cloud/setup.sh`) installs `moodle-plugin-ci` and the `mpci`
runner instead: `mpci` runs every gate on the highest branch in `ci.yml`, `mpci --branch <branch>`
another one, `mpci --reuse --only phpunit --filter <test>` iterates. It cannot run Behat, PHP 8.4 or
MariaDB, so the owner runs the gate the change's tier asks (fleet `CLAUDE.md` section 4; the
matrix, `mdl ci moodle-local_delegateaccount --matrix --behat`, for a tier-3 change) before merging.

## Code layout

```
classes/manager.php              delegation lifecycle and every access decision
classes/permission.php           who may manage, create, update, revoke, view
classes/session_capabilities.php capability overrides of a delegated session
classes/environment.php          whether the tables exist, and whether the plugin is ready for a request
classes/hook/                    after_config (per-page re-check), user menu, top-of-body banner
classes/external/                18 external functions (db/services.php)
classes/local/listing.php        list queries behind the React tables
classes/notification_manager.php notifications and their per-language templates
pages/                           entry scripts (loginas.php starts a delegated session)
js/esm/src/                      React UI; js/esm/build is committed
scss/, styles.scss, styles.css   component styles; styles.css is generated
tours/                           user tours imported on install and upgrade (lib.php)
```

## Architecture gotchas

- Access is decided on the delegation row and `$USER->realuser`, on every page, not only when the
  session starts: a check added to one door must be added to the per-page re-check in
  `classes/hook/after_config.php` too.
- A delegated session keeps nothing for the person after it: a capability whose effect lasts goes to
  `session_capabilities::ALWAYS_PROHIBITED`; enrolling stays the account's ordinary work, and only the real person is
  refused (`require_not_real_person()`, asked by the enrolment hooks and `observer::user_enrolled()`). A task the session
  queues runs without its mark, so those do nothing there: what core defers (a restore, a course copy) is held by a capability.
- The enrolment hook throws only at a request that asks for the enrolment. Inside an operation of core that enrols on its way (a
  restore from the recycle bin, the category sync of a created or moved course) a throw leaves half a course: the observers take
  the row and the role back and the operation goes on.
- `timestart` and `timeend` are overwritten by an edit. What the delegation did is bounded by
  `manager::get_activity_period()`, and every writer of the dates calls `keep_past_period()` first.
- "Can be edited or revoked" is `manager::is_open()`, never the status: a renewed delegation is expired and closed.
- What protects (revoking on deletion) asks `environment::has_tables()`, never `ready()` or
  `installed()`: those are false during an upgrade, and the delegation would stay open.

## When in doubt

Follow the patterns in existing files. The codebase is internally
consistent — if a new file feels like it matches no existing shape,
re-examine the approach.
