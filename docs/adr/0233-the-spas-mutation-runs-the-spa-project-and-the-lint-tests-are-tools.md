# 0233. The SPA's mutation runs the `spa` project, and the lint rules' tests are tools

- Date: 2026-11-29
- Type: architecture
- Status: Accepted
- Supersedes: for how Stryker chooses the SPA's tests (`vitest.dir`), [0210](0210-the-front-tools-tests-run-in-forks.md); for the folders of the `spa` and `tools` projects, [0227](0227-the-event-storming-generator-is-checked-apart-from-the-spa.md)
- Implemented by: `apps/front/vite.config.ts` (`test.projects`), `apps/front/mutation/vitest-spa.config.ts`, `apps/front/stryker.config.json` (`vitest.configFile`), `apps/front/mutation/vitest-spa.config.test.ts`

## Context

ADR 0210 says that Stryker looks for the SPA's tests in `src/` only, through Vitest's `dir`, and runs no test of `lint/`. Vitest's `dir` does not reach its projects: Stryker ran every project's tests. The SPA's mutation was then given its own configuration, `mutation/vitest-spa.config.ts`, with the `spa` project only. That project still included `lint/**/*.test.ts`. So the five lint rule tests ran in Stryker's first run and against each static mutant, though they cover no line of the SPA. One of them type-checks a copy of the whole front.

## Decision

- Stryker runs the SPA's tests through `mutation/vitest-spa.config.ts` (`vitest.configFile`), the front's configuration with the `spa` project only. Vitest's `dir` plays no part.
- The `spa` project holds the tests of `src/` only. The lint rules' tests (`lint/`) join the `tools` project, in the `forks` pool.
- A test lists the files Vitest finds with each configuration: none of `lint/` for the mutation, all of them for the front.

## Consequences

- The SPA's mutation runs no test of `lint/`. `make test-front` and `make check-front` still run them, in the `tools` project.
- Each lint test runs in its own process. `lint/labels-headroom.test.ts` gives back the memory of its type check when it ends, instead of leaving it in a VM worker beside the SPA's tests.

## Alternatives considered

No other option was weighed: the ticket asked that the mutation run no test of `lint/`, and the `tools` project already holds the tests of the code beside the SPA.

## Revisit when

A test outside `src/` comes to cover lines of the SPA.
