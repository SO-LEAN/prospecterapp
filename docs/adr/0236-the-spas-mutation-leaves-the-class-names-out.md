# 0236. The SPA's mutation leaves the class names out

- Date: 2026-11-29
- Type: architecture
- Status: Accepted
- Supersedes: for the class names counted as "a value shown", [0202](0202-the-definition-of-done-measures-the-mutation-of-the-added-lines-against-a-threshold.md); for the static style constants staying mutated, when they are `cva(…)` calls, [0218](0218-the-generators-tests-build-no-fixture-while-loading-and-the-mutation-keeps-its-static-mutants.md)
- Implemented by: `apps/front/mutation/style-ignorer.ts`, `apps/front/mutation/style-ignorer.test.ts`, `apps/front/stryker.config.json` (`plugins`, `ignorers`)

## Context

A pull request that changes a screen adds many Tailwind classes: a string passed to `className`, a ternary that picks one class or another, a condition passed to `cn(…)`. Stryker mutates each of them. No Vitest test can kill these mutants: jsdom computes no style (`css: false`). The journeys and the QA judge the style. On the sidebar's pull request, about 35 of the SPA's 60 survivors were class names. Each screen's pull request listed them one by one in its body, and they pulled its score under the threshold.

ADR 0202 says that a mutant changing "a value shown" is no equivalent, and stays a failed criterion until a test kills it. A class is shown, but no test of the SPA can see it change. ADR 0218 keeps the static constants mutated, a style among them, and `buttonVariants = cva(…)` is such a constant.

## Decision

- Stryker's SPA run loads the ignorer `style` (`mutation/style-ignorer.ts`). Stryker reports each mutant inside a `className` attribute, a `cn(…)` call or a `cva(…)` call as ignored, with the ignorer's reason, and does not run it.
- The summary counts these mutants as skipped, out of the score.
- A class is not "a value shown" under ADR 0202. Everything else stays mutated: a condition that renders an element, a path, a label, an `aria-*` value, another function's arguments.
- A class string held in a constant or a table outside these calls stays mutated. Recognising it would mean guessing from a name or from the string's content.
- The event storming generator's run keeps every mutant. It writes SVG, not Tailwind classes.

## Consequences

- On the sidebar pull request's code (`2e8c26579`, 145 mutants), the score went from 64.14 % to 91.51 %, with 39 mutants ignored. The run took 41 min 43 s instead of 74 min 31 s, on a busy machine.
- The 185 Vitest assertions that read a class (`toHaveClass`, mostly the calendar's) still run and still guard their classes. The mutation no longer measures them. A rule shown only through a class, such as a weekend day or a cancelled exchange, is judged by its test, not by the score.
- The front's devDependencies gain `@stryker-mutator/api` (the plugin's declaration) and `@stryker-mutator/instrumenter` (the ignorer's tests instrument a source with it). Both move with `@stryker-mutator/core`.

## Alternatives considered

None was weighed: the ticket chose an ignorer, the extension point Stryker offers for this.

## Revisit when

A Vitest environment computes the style, or a survivor in a class turns out to hide a rule that no test reads.
