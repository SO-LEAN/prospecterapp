# Commands

This document states the rules in force. The decision records (`docs/adr`) explain why: read them only for that, or before changing a rule (ADR 0090).

Everything runs in Docker: MiniStack with the Lambdas, Node 24, nginx, and the Lambdas' PHP 8.5 for the command line (ADR 0056). You only need Docker and make on the host. Each project has its own `Makefile`. You run it from the project's directory (`cd apps/api && make test`). It includes only the fragments of `make/`. The root `Makefile` is the façade: it runs the projects' targets and holds only what spans several of them (ADR 0080). A command that belongs to one project goes in that project's Makefile, and then in the façade under its former name.

Run these from the repository root. `make` alone lists the commands. A new target gets a `## description` on its line.

## Setting up and running the stack

- `make install`: builds the images, installs the Composer and pnpm dependencies, and creates the API's DynamoDB tables and Cognito user pool and the storage's S3 bucket in MiniStack, with the demonstration data and members. It then writes the event storming's walls, which the dev server serves (`make event-storming`).
- `make hooks`, run by `make install`: installs the repository's Git hooks (`core.hooksPath`). `pre-commit` refuses staged changes that hold a secret or an identifier of an AWS installation (gitleaks, ADR 0059). `commit-msg` refuses a subject without a conventional type (`feat`, `fix`, `refactor`, `chore`, `docs`, `test`, then `: `), not in the imperative or over 72 characters, and a message without a body, and says which rule it breaks. It lets through a merge, a revert, and a `fixup!`, `squash!` or `amend!` commit.
- `make start` / `make stop`: start or stop the checkout's stack. The API and the storage are deployed in their Lambdas on MiniStack (ADR 0055). `make start` then runs the pending data migrations on the tables kept (`make -C apps/api migrate`). A new worktree runs `make db` before its first `make start`, since a migration needs its table.
  - A worktree runs its own stack, on its own port, which `make start` prints (for instance https://prospecter.localhost:8444). Its containers run within the budget that `make agents-slice` sets.
  - `make down` removes a worktree's stack once you are done with the worktree, keeping the caches the checkouts share (ADR 0116).
  - `make logs-save`: writes the logs of the stack in `e2e-logs/` (`E2E_LOGS=` another folder), one file per service and per container of a function its MiniStack runs. The merge queue keeps them after journeys that failed (ADR 0220).
  - `make images-prune` removes the images no checkout expects any more.
  - `make stacks-prune` removes the stacks of the checkouts that `git worktree list` no longer lists, or lists but whose directory no longer exists: a worktree removed without `make down`. It removes their containers, functions, networks and volumes, and the empty networks that no container uses and no live checkout owns. It keeps the volumes of a project with no container left, and names them. It says how many stacks and empty networks it removed. `DRY_RUN=1` lists them without removing anything (`local-stack.md`).
  - `make images-env` prints the tags make expects of the PHP and Node images. `make image-load IMAGE=<php|node> ARCHIVE=<file>` loads an image from its archive, or builds it and writes the archive. The CI keeps these archives in its cache, keyed by the tags (ADR 0221).
  - https://prospecter.localhost serves the SPA. Sign in as:
    - `prospector@solean-it.io` / `password`;
    - `assistant@solean-it.io` / `password`, a prospector without the right to manage personal data;
    - `newcomer@solean-it.io` / `password`, a prospector with an empty profile, completed at sign-in.
    - `super-administrator@solean-it.io` / `password`, a prospector who is also the demonstration's super administrator: the button beside « Nouveau » opens the sign-ups to validate (ADR 0262).
  - https://api.prospecter.localhost/api/doc serves the API doc.
- `make db`: recreates the dev tables, the API's user pool and the storage's bucket in MiniStack. **This destroys local data.** It also:
  - empties the relay's and the worker's failure queues, whose messages refer to the destroyed data;
  - counts the demonstration's figures once it is loaded (`app:tables:recreate --demo`, a few seconds, ADR 0209);
  - deploys the worker, the subscription rules and the outbox relay again, on the new tables' streams (ADR 0098, 0101);
  - rebuilds the contacts' tags (`app:tags:rebuild`, ADR 0141);
  - keeps Sales' exchange facts again (`app:sales:exchange-facts:rebuild`, ADR 0217);
  - rebuilds the organizations' and the contacts' follow-ups (`app:follow-ups:rebuild`, ADR 0103);
  - runs the pending data migrations (`app:migrations:run`).

## Checks

- `make ci`: runs what the CI runs. It runs the checks that the changes since `origin/dev` need, and `ALL=1` runs every one (ADR 0110). It builds the images, installs the dependencies and checks the contract. Then it runs each project's lint and tests together and builds the front (ADR 0109). It needs no stack: the API and storage tests run on the checkout's own MiniStack. It stops at the first failure. It does not run the journeys (ADR 0121).
- `make check-e2e`: runs the journeys in a worktree once development is done, and in the merge queue (the job `e2e`, on a stack started from nothing on the runner, ADR 0220). It refuses to run in the main checkout. On the worktree's running stack, it first deploys the API and the storage again, recycles the relay and the worker, and gives the tables and the user pool the demonstration back (`make -C apps/api restore`). It starts from nothing when `FRESH=1` is set, when no stack runs, or when what defines the stack changed since it was made. The stack is then started again, deployed and its data recreated. Each step prints how long it took (`Time/<step>: <n> s`). Only one checkout at a time runs them, and the first failure stops them (ADR 0117, 0121, 0205).
- `make check-<secrets|infra|core|api|storage|front|contract|event-storming|e2e>`: runs one check. `make -j` runs its steps together.
  - `make check-secrets` scans the branch's commits for secrets (`make secrets-branch`), checks their subjects (`make commit-subjects`, below), the references to the records and their index.
  - `make check-front` lints the whole front (Biome, TypeScript), runs the tests of the Vitest projects `spa` and `tools`, then builds the SPA. The event storming generator's tests are not among them.
  - `make check-event-storming` lints the generator alone (Biome, and TypeScript with `apps/front/event-storming/tsconfig.json`). It writes every wall again and fails when one of its SVGs differs from the committed files (ADR 0238). Then it runs the generator's tests, the Vitest project `event-storming`. It runs neither the SPA's tests nor its build (`docs/architecture/event-storming.md`).
- `make commit-subjects`: fails when a commit in neither `dev` nor `main` has a subject without a conventional type (`feat`, `fix`, `refactor`, `chore`, `docs`, `test`, then `: `), not in the imperative or over 72 characters, or has no body. It names each commit and the rule it breaks. The `commit-msg` hook runs the same script (`make/commit-subject.sh`) on each commit's message ([`workflow.md`](workflow.md)).
- `make test`: runs the core's scenarios and unit tests, then the API, storage and front tests.
- `make test-core`: runs the business rules only.
- `make test-<core|api|storage|front> FILTER=<name>`: runs only the matching scenarios and tests, or the front's matching test files.
  - `make test`, `make test-api` and `make check-api` leave out the API tests that re-test a core rule (the `core-rule` group, ADR 0204). `ALL=1` runs them too, and so does `make ci ALL=1`. A test named by `FILTER` runs whatever its group.
  - `SHARD=<i>/<n>` makes `make test-api` run the i-th of n shares of the test files, dealt in turn. The CI runs each share in a job of its own (`make check-api-tests-<i>-of-<n>`, its lint in `make check-api-lint`, ADR 0221).
  - `FAILED=1` reruns what failed last. `FAIL_FAST=1` stops at the first failure. Both also work with `make e2e`.
  - `CLOCK_SHIFT=+365d` runs the core, the storage and the front on a clock one year ahead. The API stays on the real clock (ADR 0150).
  - `make test-core`, `make test-api` and `make test-storage` first regenerate the project's autoload when its `composer.json` or its `composer.lock` is newer than its `vendor/autoload.php` (`make/refresh-autoload.sh`). So a class mapped since the last `make vendor` is found. They never install a dependency. Without a `vendor`, they stop and ask for `make vendor`.
  - `make test-front FILTER=…` reads the current code of every module, never Vitest's module cache (`docs/architecture/tests.md`, "Front tests").
  - `TEST_WORKERS=<n or n%>` sets how many Vitest workers `make test-front` runs. By default, Vitest runs one worker fewer than the container has processors (`docs/architecture/tests.md`, "Front tests").
- `make e2e`: runs Playwright on the checkout's running stack, once every part of it answers and its functions are warm. It uses doubles of the services outside the stack (ADR 0092).
- `make mutation`: mutates the lines a branch adds since `origin/dev` in the core, the front and the event storming's generator, and lists the mutants its tests let survive (ADR 0091). `MUTATION_WORKERS=<n>` runs the front's in `n` test runners, and `INFECTION_THREADS=<n>` the core's in `n` threads; in a worktree, the container gets as many processors (`docs/architecture/tests.md`). The definition of done holds them to a threshold of 80 % per project (ADR 0202). It prints the number of mutants the core skipped, and fails before the front runs when there is one (ADR 0196). `make mutation-api` does the same for the API, on demand only: it takes minutes per mutant.
  - `make mutation-core`, `mutation-front` and `mutation-event-storming` mutate one part each. The CI of a pull request runs each one in a job of its own, for the parts the pull request adds lines to (ADR 0219). `SHARD=<i>/<n>` mutates only the i-th of n shares of the part's files, as the CI does when the pull request adds many lines to a part (ADR 0222).
  - `make mutation-shards PART=<part>` prints how many shards the CI mutates a part in, never more than its files: one per 300 lines the branch adds to the core or to the event storming's generator, at most 3, and one per 50 lines it adds to the SPA, at most 6.
  - `make mutation-summary PART=<core|front|event-storming>` prints a part's summary in Markdown, from its tool's last JSON report: its score, its counts, and each survivor and each mutant no test covers, by its file, its line and its mutator. `REPORTS=<files>` sums up the reports of a run in shards instead.
  - `make mutation-artifact PART=<part> DIR=<folder>` writes that summary (`summary.md`) and the JSON report in the folder. The CI publishes the folder as the artifact `mutation-<part>`, or as a shard's artifact.
  - `make mutation-merge PART=<part> SHARDS=<folder> DIR=<folder>` writes in `DIR` the summary of a part's shards, from their artifacts, each in a folder of its own under `SHARDS`, and keeps those folders. The CI publishes it as the artifact `mutation-<part>`.
- `make lint`: `FILTER=<paths from the root>` lints only those paths, each with its project's tools. The PHP lint caches live in each project's `var/cache/` and take a few seconds once warm (`docs/architecture/monorepo.md`).
- `make fix`: fixes what the linters can fix, the spaces of the French labels included (`docs/architecture/front.md`). `FILTER=<paths from the root>` fixes only those paths, each with its project's tools and the rules that `make lint` checks. Without it, `make fix` fixes every project.

## Decision records and the API contract

- `make adr-index`: after you add a decision record or change its status, it writes the record's line in the index `docs/adr/README.md` from the record's header. `make ci` fails while they differ. Two branches that each add a record merge their lines without a conflict (ADR 0128). After you rebase a branch that touches the index, run it again before pushing: the union replays the lines the branch changed (`docs/architecture/workflow.md`). Commit the index when it changed.
- `make api-doc`: after you change an endpoint, it regenerates `apps/api/openapi.json` and the front's API types. `make test` fails while the committed contract differs from the code.
- `make event-storming`: after you change the core or the API, it reads the whole code once and writes every context's wall: its model and its page in `apps/front/public/docs/event-storming/<context>/`, its SVGs in `docs/event-storming/<context>/`, and the overview of the contexts in `apps/front/public/docs/event-storming/index.html` (`docs/architecture/event-storming.md`). It prints the use cases no feature names and the features that name none. `CONTEXT=<its name in the code>` (`Booking`) writes only that context's wall. Commit the SVGs only: git ignores the models, the pages and the overview, and `make check-event-storming` fails while an SVG differs from the code (ADR 0238). The local dev server serves the pages it last wrote.

## Infrastructure on AWS

- `make infra-plan APP=<api|storage|front> INSTANCE=<dev|prod|...>` / `make infra-apply …`: plan or apply an app's Terraform on AWS (`apps/<app>/infra`, ADR 0059, `docs/architecture/infra.md`). The instance's values live in `envs/<instance>.{tfvars,tfbackend,env}` of `INFRA_CONFIG`, outside the repository. `INFRA_CONFIG` defaults to `../prospecterapp-infra` next to the main clone, even from a worktree.
- `make package-api` / `make package-storage`: package the app for its Lambda (`build/<app>.zip`, ADR 0063). The package is built before an apply.
- `make package-front`: packages the SPA (`build/front`). `make release-front INSTANCE=<instance>` puts it at the root of the instance's bucket, which serves it at once. It tags the files the new build does not use, which the bucket removes 30 days later (ADR 0066).
- `make release-documents INSTANCE=<instance>`: puts the documents that `make event-storming` wrote under the `docs/` folder of the instance's front bucket (ADR 0238).
- `make changed-apps RANGE=<range>`: prints as JSON the apps whose deployment a git range may change. `make changed-documents RANGE=<range>`: prints `true` when the range changes what the documents generated from the code read, `false` otherwise.
- `make infra-lint`: lints the Terraform (part of `make lint`).

## Console commands

`make console CMD="..." [INSTANCE=<instance>]` runs an API command on MiniStack. With `INSTANCE`, it runs it on an AWS instance, with the credentials of that instance's AWS profile. It refuses to run while the local code lacks changes that the instance has deployed (`origin/dev`, or `origin/main` for prod); `FORCE=1` runs it anyway.

A change to an instance's data that every instance needs is a data migration (`app:migrations:run`, below). The catch-up commands below (`app:follow-ups:rebuild`, `app:sales:exchange-facts:rebuild`, `app:tags:rebuild`, `app:keys:rebuild`, `app:organizations:locate-again`) stay, to repair an instance by hand.

Each of the following commands runs one use case. A member completes their profile at their first sign-in (ADR 0100).

- `app:account:open <corporate name> <login email>`: opens an account and its founder (ADR 0064). It registers the founder's credentials first, so that their profile starts with their login email, and withdraws them when the core refuses the opening.
- `app:super-administrator:appoint <login email>`: puts the member who signs in with that email in the user pool's group `super_administrators`, so they validate the sign-ups (ADR 0262). It fails when nobody signs in with it.
- `app:member:register <login email of an administrator> <login email>`: registers a member in the administrator's account, as a prospector unless `--personal-data` or `--admin` is given (ADR 0075).
- `app:campaign:erase <account> <id>`: erases an account's campaign whatever its status, to clean up after a test or to answer a person's request. The exchanges logged for it forget it (ADR 0235).
- `app:demo:restore`: gives the local tables and user pool the demonstration back without recreating them. It empties the tables, loads the demonstration again and gives its members back. It deletes the users and the clients added since. It then counts the demonstration's figures without waiting for the worker, which only a retry after a conflict does (ADR 0209). `make check-e2e` runs it through `make -C apps/api restore`. **This destroys local data.**
- `app:follow-ups:rebuild`: recomputes the follow-up of every organization, in every account, from its exchanges and its to-dos: its last and next exchanges and its open to-dos, which the organizations list shows and orders by. It then recomputes the follow-up of every contact an account exchanged with or knows: their last exchange held, which the contacts list shows, and where they stand in it, by which the list is arranged by temperature (`RebuildFollowUps`, ADR 0103). Run it on an instance once it keeps the follow-ups, and whenever one lags behind. `make db` and `make -C apps/api restore` run it.
- `app:integration:redrive`: hands the events in the failure queue back to the worker (ADR 0101).
- `app:profiles:give-login-emails`: a one-time command. It gives every member's profile the email the member signs in with, which Cognito keeps, in place of any other one, so that a member has one email. A member without credentials keeps their profile as it is (`GiveTheProfileItsLoginEmail`, ADR 0032, amended). Run it on each instance once after the deployment that gives a member one email (ADR 0032, amended). Run again, it changes nothing. It reports a member whose profile cannot receive the email, goes on with the others, and then fails.
- `app:migrations:run`: runs the data migrations the instance has not run yet, in the order of their versions, and names each one it ran, or says that none was pending (`persistence.md`, the data migrations). It stops at the first migration that fails, and fails. Each deployment of the api runs it on its instance, in the function `prospecter-<instance>-api-migrations` (`infra.md`). `make -C apps/api migrate INSTANCE=<instance>` invokes that function by hand, and `make console INSTANCE=<instance> CMD="app:migrations:run"` runs the command from the machine, beyond a function's 15 minutes.
- `app:organizations:locate-again`: a one-time command. It geocodes again the organizations that were located before their municipality was stored. Then run `app:tags:rebuild` to give them their geographic tags (ADR 0142).
- `app:reporting:rebuild`: recounts every account's figures and says how many accounts it counted, after five minutes of waiting for the worker's recordings (ADR 0106, 0182). The demonstration's commands count without this wait (ADR 0209). Run it on an instance where Reporting is new, after `app:keys:rebuild` (ADR 0104).
- `app:tags:rebuild [--account=<id>]`: records again the facts that the contacts' tags derive from, without waiting (ADR 0141). Run it on an instance once Campaigns derives them.
- `app:sales:exchange-facts:rebuild [--account=<id>]`: keeps each exchange's fact in Sales again, as Prospecting gives it (`RebuildExchangeFacts`, ADR 0217). A fact kept meanwhile at a higher revision stays. Run it on an instance once Sales keeps the facts. `make db` and `make -C apps/api restore` run it.
- `app:scheduled-tasks:run`: runs every scheduled task, one after the other. This is what an instance's daily schedule does; run it by hand locally (ADR 0161). Each task can also run alone:
  - `app:contacts:erase-unattached`: erases the contacts to attach that nobody attached within 30 days of their last meeting (ADR 0146, 0147);
  - `app:gmail:renew-watches`: renews the mailbox watch of each active Gmail import (ADR 0154);
  - the task `renew-school-holidays` takes the school holidays from the National Education again once the last ones are six months old (ADR 0248). It has no command of its own: `app:school-holidays:synchronize` takes them at once, whatever their age. Run it once the National Education publishes a new school year. It fails when the National Education does not answer, and the last holidays stay.
- `app:consistency:check [--account=<id>]`: a read-only check. It checks the figures, the tags' facts, the reactions between contexts, and the keys that list the accounts and the exchanges against the tables. It also checks contacts that record the same link, the upcoming exchanges in the calendars of their holders connected to a provider (ADR 0133), and the failure queues. It lists each discrepancy with the command that corrects it, and fails when there is one (ADR 0105). The reactions between contexts should leave each account with at least one member, its registered founder, and each member with their profile in PersonalData. Each collected contact is attached to organizations, and no forgotten contact still is. No organization that is no longer prospected keeps subsidiaries, exchanges or tags. No campaign keeps a forgotten contact among its recipients. A contact to attach is attached to no organization, and their exchanges are kept for none, until the day of their erasure (ADR 0146).
- `app:follow-ups:measure`: a read-only measure, to decide whether a materialized view should serve the follow-ups. It gives the number of accounts, then the organizations and follow-ups of the largest account (the one with the most follow-ups), their median across the accounts and their total. It counts them without reading them. Then, for the largest account, it measures the read of its follow-ups and of the lists that load them all: the organizations by last exchange, those to follow up and what is to process. It reads the lists as one of the account's members. It gives each read's duration, its DynamoDB requests and the capacity units they consumed. It shows only counts and measures. Without a member, it measures the follow-ups alone.

### Rebuilding the keys

`bin/console app:keys:rebuild` writes again the keys that the tables derive from the aggregates:

- the search keys of organizations and persons (ADR 0071), including a person's first name (ADR 0149; run once on each instance for the contacts stored before it);
- the keys that list accounts, and exchanges by account (ADR 0099);
- the keys that list each account's members, and the sign-ups by where they stand;
- the links of exchanges and to-dos in their holders' calendars (ADR 0115, 0134);
- the reservations of the contacts' links (ADR 0159, ADR 0165; run once on each instance for the LinkedIn profiles and pages stored before links existed, which are taken as links);
- the reservations of the organizations' links and website domains (ADR 0160);
- the links of the organizations' resemblance keys (ADR 0162; run once on each instance for the organizations stored before it, and again after a change to the legal forms that a name's key ignores);
- the links of the contacts' resemblance keys (ADR 0170; run once on each instance for the contacts stored before it);
- the links of the organizations to locate, those without a geo point (ADR 0241; run once on each instance for the organizations stored before it);
- the registry of the exchanges' fingerprints (ADR 0166; run once on each instance where e-mails were imported before it).

## Other commands

- `docker compose run --rm --no-deps php <cmd>`: a PHP command, in `apps/api`. Add `-w /var/www/src/apps/storage` or `-w /var/www/src/packages/core` for the other projects.
- `docker compose run --rm --no-deps node <cmd>`: a Node command, in `apps/front`.
