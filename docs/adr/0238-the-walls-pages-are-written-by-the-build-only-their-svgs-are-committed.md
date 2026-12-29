# 0238. The walls' pages are written by the build, only their SVGs are committed

- Date: 2026-11-30
- Type: architecture
- Status: Accepted
- Supersedes: for the check that fails when any committed wall file differs from the code, [0214](0214-every-context-has-its-wall-generated-from-the-whole-code-and-checked-in-the-ci.md) and [0227](0227-the-event-storming-generator-is-checked-apart-from-the-spa.md); for the front's code version, a digest of the app's own files only, [0063](0063-the-cd-packages-an-app-and-its-terraform-deploys-it.md)
- Implemented by: `apps/front/.gitignore`, `Makefile` (`install`, `check-event-storming`, `mutation-event-storming`, `package-front`, `CHANGED_APPS`), `make/aws.mk` (`code-version`), `make/changed-checks.sh`, `.github/workflows/ci.yml`, `docs/architecture/event-storming.md`; the documents' deployment by `make/changed-documents.sh`, `apps/front/script/documents`, the `release-documents` and `changed-documents` targets, the `documents` job of `.github/workflows/terraform-apply-dev.yml`

## Context

Every pull request that changed the core or the API committed the walls again: each context's `model.json` and `index.html`, and the overview, under `apps/front/public/docs/event-storming/`. Two pull requests in parallel then conflicted on these files, even when their changes did not overlap. They were merged one at a time, each rebased and its walls written again after the previous merge. The pages are read only where the front's release serves them. The repository's documents show the SVGs (`docs/event-storming/<context>/`), which GitHub draws as images.

## Decision

- The pages leave git: each context's `model.json` and `index.html`, and the overview. `apps/front/.gitignore` ignores the folder. The SVGs stay committed, and so does the index of the records.
- `make check-event-storming` writes every wall again and fails only when an SVG differs from the committed one, or is new.
- `make package-front` installs the API's dependencies, writes the walls (`make event-storming`), then builds the release. The release holds the pages as before.
- The front's code version also digests its walls' sources: the core with its features, which title the use cases, the API, and the analysis (`packages/phpstan-rules/EventStorming`). `make changed-apps` lists the front when one of them changes. Otherwise a change to the core alone would leave an instance's walls stale.
- The generator's tests read the models: `make mutation-event-storming` writes the walls first, and the CI's job for that part gets the PHP image and the API's dependencies. `make install` writes them for the local dev server.

Amended on 2026-12-29: writing the walls took over three and a half minutes of each front deployment, prod included, which does not serve them. `make package-front` now builds the SPA only. The front's code version no longer digests the walls' sources, which undoes, for the front, this record's supersession of ADR 0063: a change to the core or the API alone no longer makes a new front release. The walls are written by a `documents` job of the dev apply only, beside the apps' applies, which never wait for it. The job runs when `make changed-documents` says the pushed range changes the walls' sources, their generator, or a file every deployment reads (`DOCUMENTS_SOURCES` in the `Makefile`, matched by `make/changed-documents.sh`). The git range was chosen over a cache keyed by the sources' digest: the range already decides what the workflow applies, and a cache adds a store and a key to keep true. `make release-documents` puts the pages under the `docs/` folder of the front's bucket, outside the SPA's build, and removes those the code no longer generates. The prod apply never writes them. This amendment is the maintainer's decision, in the same exception to ADR 0090 that ADR 0048 and 0103 make.

## Consequences

- Two pull requests that change different contexts no longer conflict on the walls. Two that change the same context may still conflict on its SVGs, which `make event-storming` writes again.
- Every change to the core or the API makes a new release of the front, under a new `releases/<version>/`. Browsers then download the SPA's files again after almost every merge.
- The front's release builds the PHP image and runs the analysis: about a minute and a half more on the apply.
- The PHP image (`docker/php`) stays out of the digest: two generations of the same code give the same files.
- A fresh checkout has no pages until `make install` or `make event-storming`. The generator's tests fail without them.

## Alternatives considered

The maintainer weighed leaving the SVGs and the index of the records out of git too. The SVGs stay, because the documents on GitHub show them. The index stays, because its conflicts are solved by `make adr-index`.

## Revisit when

The release's time on the apply grows too long, or the SVGs conflict as often as the pages did.
