# 0066. On AWS, the SPA is served by CloudFront in releases kept 30 days after they are replaced

- Date: 2026-10-17
- Status: Accepted, the order of the applies superseded by [0069](0069-a-new-instance-converges-in-two-applies.md)
- Implemented by: `apps/front/infra/{bucket,cloudfront,parameters}.tf`, `apps/front/infra/functions/release.js.tftpl`, `apps/front/src/shared/config/env.ts`, `apps/front/public/config.js`, `tools/deploy/front`, the `package-front` and `release-front` targets of the `Makefile`, the workflows `terraform-apply-*.yml`; the files at the bucket's root by `apps/front/script/release`, `apps/front/infra/bucket.tf` (its lifecycle rule)

## Context

The SPA is to run on AWS like the api and the storage (0063, 0065). Vite fixes its configuration, the address of the api, at the build. Its files are named after their content and loaded on demand: a page still open on a former build asks for files a new build no longer has.

## Decision

- One build for every instance: the SPA reads its configuration from `/config.js`, loaded by `index.html` before it, else from the variables of its build (`.env`, locally).
- Each build is a release under `releases/<version>/` of a private bucket, read by CloudFront only; its files are cached for a year, its `index.html` revalidated.
- A CloudFront Function, written by Terraform with the version and the configuration of the instance (the address of the api read in SSM), serves a page of the SPA from the current release and answers `config.js`; deploying is changing the version there.
- The continuous deployment puts the files of a release with the AWS CLI before the apply, then marks the former releases superseded and removes those superseded for more than 30 days.

Amended on 2026-12-29: the front's files sit at the root of its bucket. Vite names each file of `assets/` after its content, so two builds never write the same name with different contents, and a folder per build would only add calls and storage. A deployment puts the new build's files and replaces `index.html`. The CloudFront Function holds no version: it answers a page by the `index.html` at the root. The bucket keeps the list of the files in use (`deployed-files`), written with the new build's files added before they go live, so a run cut on the way leaves no file unlisted. Each listed file the new build does not hold is copied onto itself with the tag `superseded=true` and a `superseded` date in its metadata: the copy restarts its age, and a lifecycle rule removes the tagged files 30 days later. S3 does the removal, so a deployment's calls depend on the files it replaces, never on the number of deployments. S3 copies an object onto itself only when its metadata changes, hence the date. A page left open on the previous build finds its files for those 30 days. A rollback deploys the previous build again: its files are put again without the tag. `index.html` and `config.js` are `no-cache`, so a deployment is seen at the next load. The hashed files are `public, max-age=31536000, immutable`, since their name changes with their content. The public files that keep their name are `public, max-age=86400, stale-while-revalidate=604800`, as they rarely change. This amendment is the maintainer's decision, in the same exception to ADR 0090 that ADR 0048 and 0103 make.

## Consequences

- A page opened on a former release keeps working for 30 days after its replacement.
- The files of a release reach the bucket outside Terraform; its plan shows the release that will be served.
- The api must allow the address of the SPA, which it reads in SSM: the front of an instance is applied before the api allows it.

## Alternatives considered

- A build per instance, the address of the api read in SSM before the build: a package per instance, a build that depends on AWS (weighed by the user).
- The files of a release as objects of its Terraform: it would remove the files of the former release a page still needs.

## Revisit when

The domain of the platform comes, or the SPA needs a configuration a CloudFront Function cannot hold.
