# 0063. The continuous deployment packages an app, its Terraform deploys the package

- Date: 2026-10-17
- Status: Accepted, the packaging script generalized by [0065](0065-the-files-on-aws-behind-cloudfront.md) (`tools/package/lambda`), the address of the api by [0067](0067-the-apps-behind-an-edge.md), the scripts made recipes of make by [0083](0083-the-scripts-of-tools-become-recipes-of-their-project.md)
- Implemented by: `tools/package/api`, `apps/api/src/Kernel.php`, `tools/ci/code-version`, `tools/ci/infra-changed-apps`, the `package-api` target and `TF_VAR_code_version` of the `Makefile`, `apps/api/infra/{lambda,http-api,parameters}.tf`, the workflows `terraform-*.yml`, `apps/api/config/services.yaml`; the data migrations by `apps/api/infra/migrations.tf`, `apps/api/src/Shared/Migration`, `apps/api/src/Shared/Persistence/MigrationRegistry.php`, the `migrate` target of `apps/api/Makefile`, `make/invoke-migrations.sh`

## Context

The api is to run on AWS in a Lambda with the PHP layer of Bref behind an HTTP API (0053, 0055), its tables being there already (0059). Its code must reach the function by the same road as its infrastructure: planned on the pull request, applied to `dev` after the merge, to `prod` after the approval (0060 to 0062). The plans and their logs are public.

## Decision

- `make package-<app>` packages an app in `build/<app>.zip`, in the php container: its code without what only develops or tests it, its dependencies without those of development, the core copied in (`COMPOSER_MIRROR_PATH_REPOS`), the cache of the prod environment warmed.
- The Terraform of the app deploys the package with its function. The version of its code, a digest of the tracked files of the app (and of the core when it requires it) without its infrastructure and its tests, decides a redeployment: the package is built only to apply, a plan needs none.
- The workflows of 0060 to 0062 run on a change of the code of an app or of the core too; an app with a package is packaged before its apply.
- The secrets of an app are SSM parameters read by the function at its start (`bref-ssm:`), never values of its variables, which a plan prints. Its roles carry the permissions boundary the values of the instance name, when there is one.
- The SDK of AWS takes the session token of the credentials of the function, and no endpoint when the MiniStack one is empty.
- The function runs its package read-only: the kernel of the api extends the `BrefKernel` of `bref/symfony-bridge`, which moves the cache and the logs to `/tmp` and copies there the cache warmed in the package, only when the project cannot be written (the local Lambdas and the command line, on the images of Bref too, keep the shared cache of 0053); the share dir is compiled to `/tmp`, and the router is compiled at the first request, its routes being bound to the host of the instance.

Amended on 2026-12-29: each apply of the api then runs its pending data migrations. A data migration is a class in the context whose table it changes. Its version, which is its date, orders it. It calls the core. Each instance keeps the migrations it ran as one item per migration, `MIGRATION` / `<version>`, in the migration's context table, with no table shared by the contexts. Once Terraform deployed the new code, the workflow invokes the function `prospecter-<instance>-api-migrations` with `app:migrations:run`. The function runs that command on Bref's console runtime, which fails the invocation when the command fails, and so the deployment. The role that applies only invokes the function, and only the function's role reaches the data. Locally, `make db` and `make start` run the command. The catch-up commands that came before stay commands, to repair an instance by hand. Running the command from the runner with the role that applies was weighed: it would have given that role the data. This amendment is the maintainer's decision, in the same exception to ADR 0090 that ADR 0048 and 0103 make.

Amended on 2026-12-30: a data migration that only rewrites stored values, with no rule behind them, such as names written in another language, rewrites the items through its context's persistence and does not call the core. This amendment is the maintainer's decision, in the same exception to ADR 0090.

## Consequences

- A pull request changing `apps/api/src` shows in its plan that the function changes; once merged, `dev` runs it within minutes.
- An apply of the api builds its package first: a few minutes more than the infrastructure alone.
- Until Cognito, the storage and the domain are on AWS, the api answers on the address of its HTTP API, without signing in.

## Alternatives considered

- Terraform for the function only, the code sent apart (`aws lambda update-function-code`): two roads to production, and a plan that never shows a deployment of code coming.
- The digest of the package as its version: the package is not reproducible (dates, the cache), it would redeploy at every apply.

## Revisit when

The package outgrows the limits of Lambda (50 MB zipped sent directly, 250 MB unzipped with the layer), or another app gets a function.
