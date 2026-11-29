# 0237. The SPA's mutation takes a shard per 50 added lines

- Date: 2026-11-29
- Type: architecture
- Status: Accepted
- Supersedes: for the SPA's shard size (one shard per 300 added lines, at most 3), [0222](0222-the-ci-mutates-a-part-in-shards-and-the-scenarios-stay-a-test-per-feature.md)
- Implemented by: `apps/front/Makefile` (`mutation-spa-shards`), `make/mutation.mk`, `docs/architecture/workflow.md`, `docs/architecture/tests.md`, `docs/architecture/commands.md`

## Context

ADR 0222 mutates a part in shards: one per 300 lines the pull request adds, at most 3, the same for every part. A mutant of the SPA costs far more than a mutant of the core. It runs the tests that render the SPA, and every one of them crosses a line of the shell (`app/layout`). The sidebar's pull request (#385) added 233 lines to the SPA. It stayed under 300 lines, so it ran in one job of 25 minutes. The CI gives a mutation job 45 minutes (`.github/workflows/ci.yml`), and a shard once reached that limit.

Three changes have already made the SPA's mutation cheaper. Its run uses the `spa` project's tests only (ADR 0233). It leaves the class names out (ADR 0236). A table is built inside the function that reads it, so it gives no static mutants (ADR 0218, PR #440). On dev `328a8bec5`, with all three, the sidebar's lines still took 23 min 38 s in one job.

## Decision

- The SPA takes a shard per 50 added lines, at most 6, and never more shards than its files. The core and the event storming's generator keep 0222's 300 lines and 3 shards.
- Each part's shards target sets its own values (`MUTATION_LINES_PER_SHARD`, `MUTATION_MAX_SHARDS`). `make/mutation.mk` keeps 300 and 3 as the defaults.
- The files are still dealt by the lines the branch adds to them, and the summary still scores all the shards' mutants (ADR 0222).
- The SPA reaches 6 shards at 300 added lines. Beyond that, its shards grow: about 100 lines each at 600 lines.

## Consequences

- The measure covered the 233 lines of the sidebar's pull request that dev `328a8bec5` still holds, on that commit's code and tooling, in the CI (12 files, 128 mutants):

  | | Jobs | Longest job | From `changes` to the summary | Score |
  |---|---|---|---|---|
  | One job | 1 | 23 min 38 s (first run of the tests 5 min 34 s) | 23 min 56 s | 92.13 % |
  | A shard per 50 lines | 5 | 6 min 50 s (the others 6 min 18 s to 6 min 48 s) | 7 min 22 s | 92.13 % |

  The counts did not change: 82 killed, 7 survived, 39 ignored.
- Each shard of the SPA runs its first test run only on the tests related to its files: 358 tests for a shard of small files, all 2,364 for a shard holding the shell. An SPA shard takes about 6 minutes at the very least.
- The SPA's mutation uses more runners: 5 jobs and a summary for 233 lines, instead of one job. The repository is public, so its standard runners cost nothing. With 6 SPA shards, 3 core shards and the checks, a pull request that touches every part uses about 20 jobs at once.
- A file is still the smallest share. One busy file sets the length of its shard. Stryker mutates only the nodes that lie wholly inside a range, so splitting a hunk would drop the mutants that cross the cut.

## Alternatives considered

- Dealing the hunks instead of the files. A simulation on the sidebar's report gave no shorter longest shard: most of the breadcrumb's mutants sit in one 36-line hunk.

## Revisit when

A shard of the SPA nears 15 minutes, or the tests that render the SPA stop crossing the shell.
