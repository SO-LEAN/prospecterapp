# Self-hosting

This guide explains how to host Prospecter on your own AWS account. It gives the steps in order. The rules behind each step live in [`architecture/infra.md`](architecture/infra.md), and the commands in [`architecture/commands.md`](architecture/commands.md). [`architecture/local-vs-aws.md`](architecture/local-vs-aws.md) lists how an instance on AWS differs from the local stack.

The repository describes the platform, never an installation of it (ADR 0059). Your installation's values (account id, region, state bucket, domains, addresses) stay in a directory of your own, outside your clone. Never commit them.

## Prerequisites

### On your machine

- Docker, with the Compose plugin, and make. Terraform, tflint, the AWS CLI, PHP and Node all run in their images, so you install none of them. The Terraform version is pinned in `.terraform-version` (1.16.6), and the providers in each root's `versions.tf` (`hashicorp/aws` 6.75.0, `hashicorp/random` 3.9.1) and `.terraform.lock.hcl`.
- A clone of this repository. Run `make hooks` once in it: its `pre-commit` hook refuses a commit that holds an AWS identifier or a secret.
- An AWS profile in `~/.aws` that reaches your account. The make targets mount `~/.aws` in the containers that call AWS.

### On AWS

- An AWS account for the instance. An instance is a whole installation with a short lowercase name, such as `prod` ([`infra.md`, "Instances"](architecture/infra.md#instances)). Terraform refuses credentials for any other account.
- Credentials that may create every resource listed below, IAM roles and policies included. If your account requires a permissions boundary on every role, give its ARN in `permissions_boundary`. That boundary must allow what [`infra.md`, "An app's code"](architecture/infra.md#an-apps-code) lists.
- An S3 bucket for the Terraform states, versioned. Terraform locks a state with a lock file in the bucket (`use_lockfile`), so you need no DynamoDB table for the lock. Each app keeps its state under the key `<app>/<instance>.tfstate`.
- A region where Bref publishes its PHP layers. The default region is `eu-west-3`. The Bref layers come from Bref's public AWS accounts (`apps/*/infra/lambda.tf`), in the instance's region.

### The services the platform uses

| Service | What for | Where |
|---|---|---|
| Lambda | the API, the storage, the outbox relay, the worker and the scheduled tasks, all on Bref's PHP 8.5 layer | `apps/api/infra/lambda.tf`, `messaging.tf`, `schedule.tf`, `apps/storage/infra/lambda.tf` |
| API Gateway (HTTP API) | the API's entry, with a custom domain once your edge gives one | `apps/api/infra/http-api.tf` |
| Lambda function URL | the storage's internal entry, which answers only signed requests | `apps/storage/infra/function-url.tf` |
| DynamoDB | one table per bounded context, with streams on the tables that publish events | `apps/api/infra/tables.tf` |
| Cognito | the user pool the members sign in to, its clients and the sign-in page of the AI assistants | `apps/api/infra/cognito.tf` |
| EventBridge | the bus between the contexts, one rule per subscription | `apps/api/infra/messaging.tf` |
| EventBridge Scheduler | the daily run of the scheduled tasks | `apps/api/infra/schedule.tf` |
| SQS | the queues that keep the relay's and the worker's failures | `apps/api/infra/messaging.tf` |
| SNS and CloudWatch | the alarms and the topic that e-mails them, the functions' logs | `apps/api/infra/alerting.tf`, `apps/storage/infra/alerting.tf` |
| S3 | the SPA's releases, the uploaded files, the private files | `apps/front/infra/bucket.tf`, `apps/storage/infra/bucket.tf`, `private-bucket.tf` |
| CloudFront | the SPA and the files, each with a CloudFront Function | `apps/front/infra/cloudfront.tf`, `apps/storage/infra/cloudfront.tf` |
| SSM Parameter Store | the apps' secrets (`SecureString`) and what each app publishes for the others | `apps/*/infra/parameters.tf` |
| ACM | the certificates of your domains, when you have an edge | read from SSM, see [Domains](#domains) |
| SES (optional) | a sender for the user pool's codes beyond Cognito's own daily quota | `cognito_email_source_arn` |

### Domains

Without a domain, each app answers on its AWS address (the HTTP API's, the CloudFront distributions'). To serve the apps on your own domains, you need:

- a domain for each app: the front (the SPA), the API and the storage (the files), for example `app.<your-domain>`, `api.<your-domain>` and `static.<your-domain>`;
- an edge in front of them: a proxy such as Cloudflare that terminates your domains and adds a secret header to each request it passes on ([`infra.md`, "An instance's domains"](architecture/infra.md#an-instances-domains));
- a certificate in ACM for each domain. The front's and the storage's must be in `us-east-1`, since CloudFront reads its certificates only there. The API's must be in the instance's region, since its custom domain is regional.

## Your installation's values

Create a configuration directory outside your clone, with an `envs/` folder. Point make at it with `INFRA_CONFIG=<path>` on each command, or in your environment. For an instance named `<instance>`, the directory holds three files ([`infra.md`, "Instance values"](architecture/infra.md#instance-values)):

| File | What | Example to copy |
|---|---|---|
| `envs/<instance>.tfvars` | the Terraform variables below, for the three apps | `apps/*/infra/instance.tfvars.example` |
| `envs/<instance>.tfbackend` | the state bucket, its region, `use_lockfile = true`, `encrypt = true` | `apps/*/infra/instance.tfbackend.example` |
| `envs/<instance>.env` | the AWS SDK environment, such as `AWS_PROFILE=<your-profile>` | `apps/*/infra/instance.env.example` |

The three apps read the same `.tfvars` file. Terraform warns about a variable that an app does not declare, and goes on.

### Terraform variables

Every variable is declared in its app's `infra/variables.tf`, with its description. Only `instance` and `aws_account_id` are required. make sets `code_version` itself: never put it in the file.

The API (`apps/api/infra`):

| Variable | Role | Required or default |
|---|---|---|
| `instance` | the instance's name, which names every resource `prospecter-<instance>-api-<resource>` | required |
| `aws_account_id` | the account Terraform accepts to run against | required |
| `region` | the region of the resources | `eu-west-3` |
| `code_version` | the digest of the API's code: a new one redeploys `build/api.zip` | set by make |
| `permissions_boundary` | the boundary every role of the API carries, when the account requires one | none |
| `integration_events_delivery` | how the API delivers its events; `sync` is for the API's tests only | `outbox` |
| `worker_concurrency` | the worker's reserved concurrency; set it once your account's Lambda quota allows it | none |
| `public_booking_rate_limit`, `public_booking_burst_limit` | the HTTP API's cap on the public booking pages, per second and at once | 10, 20 |
| `public_booking_book_rate_limit`, `public_booking_book_burst_limit` | the HTTP API's cap on the bookings made through a public link | 2, 5 |
| `cognito_domain_prefix` | the prefix of the user pool's sign-in domain, unique in the region across every AWS account | `prospecter-<instance>-api` |
| `cognito_email_source_arn` | the SES identity the user pool sends its codes from (sensitive) | Cognito's own sender |
| `cognito_email_from` | the sender those codes show, an address of that identity (sensitive) | the identity's address |
| `oauth_rate_limit`, `oauth_burst_limit` | the HTTP API's cap on each route of the MCP server and the AI assistants' sign-in | 10, 20 |
| `alert_emails` | the addresses the alarms e-mail (sensitive) | none |
| `function_errors_threshold` | the errors in 5 minutes tolerated before a function's alarm | 0 |
| `function_throttles_threshold` | the throttled invocations in 5 minutes tolerated before a function's alarm | 0 |
| `http_5xx_threshold` | the 5xx answers in 5 minutes tolerated before the HTTP API's alarm | 5 |

Set `cognito_domain_prefix` to a prefix of your own. The default depends only on the instance's name, so another installation may already hold it, and the apply then fails.

The storage (`apps/storage/infra`):

| Variable | Role | Required or default |
|---|---|---|
| `instance` | the instance's name, which names every resource `prospecter-<instance>-storage-<resource>` | required |
| `aws_account_id` | the account Terraform accepts to run against | required |
| `region` | the region of the resources | `eu-west-3` |
| `code_version` | the digest of the storage's code: a new one redeploys `build/storage.zip` | set by make |
| `permissions_boundary` | the boundary every role of the storage carries, when the account requires one | none |
| `function_errors_threshold` | the errors in 5 minutes tolerated before the function's alarm | 0 |
| `function_throttles_threshold` | the throttled invocations in 5 minutes tolerated before the function's alarm | 0 |
| `http_5xx_threshold` | the 5xx answers of the function URL in 5 minutes tolerated before its alarm | 5 |

The front (`apps/front/infra`):

| Variable | Role | Required or default |
|---|---|---|
| `instance` | the instance's name, which names every resource `prospecter-<instance>-front-<resource>` | required |
| `aws_account_id` | the account Terraform accepts to run against | required |
| `region` | the region of the bucket | `eu-west-3` |
| `serves_the_documents` | whether the SPA serves the documents generated from the code under `/docs/` (the event storming); otherwise `/docs/` answers 404 | `false` |
| `permissions_boundary` | the boundary the front's roles will carry; the front has no role yet | none |

### SSM parameters

Terraform creates the apps' secrets itself, with random values: Symfony's secret of each app, the storage's token, and the key that seals the AI assistants' sign-in requests. You set none of them by hand.

The only parameters you write are your edge's, under `/prospecter/<instance>/edge/`, and only if you have an edge:

| Parameter | Type | Role |
|---|---|---|
| `api-domain`, `front-domain`, `storage-domain` | `String` | each app's domain |
| `api-certificate` | `String` | the ARN of the API domain's certificate, in the instance's region |
| `front-certificate`, `storage-certificate` | `String` | the ARNs of the front's and the storage's certificates, in `us-east-1` |
| `origin-secret` | `SecureString` | the secret your edge adds to each request in the `X-Origin-Verify` header |

Each app publishes what the others read under `/prospecter/<instance>/<app>/`. Among them, `/prospecter/<instance>/<app>/edge-target` tells your edge where to send each domain's requests.

## Deploying

Run every command from the root of your clone, with `INFRA_CONFIG` pointing at your configuration directory. `APP` and `INSTANCE` go on the command line. An apply asks for confirmation.

1. **Prepare the account.** Create the state bucket and the AWS profile, then the three files of `envs/`. `make infra-plan APP=api INSTANCE=<instance>` checks that Terraform reaches the state and the right account.
2. **Package the apps.** `make package-api` and `make package-storage` write `build/api.zip` and `build/storage.zip`. `make package-front` writes the SPA's build in `build/front`. Package an app again after each change to its code, before its apply.
3. **Apply the three apps a first time.** The apps read each other's addresses in SSM, and an address not published yet reads empty (ADR 0069). So the order does not matter, and a new instance needs two applies:

   ```bash
   make infra-apply APP=api INSTANCE=<instance>
   make infra-apply APP=storage INSTANCE=<instance>
   make release-front INSTANCE=<instance>   # skipped while the front has no bucket yet
   make infra-apply APP=front INSTANCE=<instance>
   ```

4. **Apply the three apps a second time,** in the same way. Each app now gets the others' addresses. `make release-front` now finds the front's bucket and puts the build at its root, which serves it at once. Until this second run, the SPA does not reach its API, nor the API its storage.
5. **Set up the edge, if you have one.** Create the certificates, write the parameters of [SSM parameters](#ssm-parameters), then apply the three apps again. In your DNS, point each domain at your edge, and have your edge send each domain's requests to the address in its app's `edge-target` parameter, with the `X-Origin-Verify` header. From then on, the apps' AWS addresses refuse a request without that header, and the API's AWS address is closed.
6. **Confirm the alarms' e-mails.** AWS e-mails a confirmation to each address of `alert_emails`. An alarm reaches an address only once it is confirmed.
7. **Open the first account.** `make console INSTANCE=<instance> CMD="app:account:open '<Company name>' <your-email>"` opens it and its founder, and asks for the password without echoing it. To validate the people who sign up, appoint a super administrator: `CMD="app:super-administrator:appoint <your-email>"`. An administrator then registers colleagues with `CMD="app:member:register <administrator-email> <colleague-email>"` ([`infra.md`, "Commands on an instance"](architecture/infra.md#commands-on-an-instance), [`commands.md`, "Console commands"](architecture/commands.md#console-commands)).
8. **Load the school holidays, if you want them at once.** The daily schedule takes them on its next run. `make console INSTANCE=<instance> CMD="app:school-holidays:synchronize"` takes them now.

A new instance holds no data, so it needs neither `app:keys:rebuild` nor `app:reporting:rebuild`: its figures start at zero. Run them, then `app:consistency:check`, when an upgrade's notes say so ([`infra.md`, "The apps on AWS"](architecture/infra.md#the-apps-on-aws)).

`make console INSTANCE=<instance>` runs your local code on the instance's data. It refuses to run while your local code lacks changes from the branch the instance deploys: `origin/main` for an instance named `prod`, `origin/dev` for any other. `FORCE=1` runs it anyway.

### Updating an instance

Pull the new code, then package the apps again, put the front's build, then apply each app. The code version tells Terraform which functions to redeploy. To serve the documents generated from the code on an instance that opens them, run `make event-storming`, then `make release-documents INSTANCE=<instance>`. After the api's apply, run its pending data migrations: `make -C apps/api migrate INSTANCE=<instance>`. The apply workflows run them themselves. A new instance runs them too, on empty tables, where they change nothing.

### From GitHub Actions

A fork can plan and apply from its own GitHub Actions instead of a terminal. The workflows read the instance's values from repository secrets, and assume roles in your account through GitHub's OIDC provider. [`infra.md`, "Pull request plans, `dev` and `main` applies"](architecture/infra.md#pull-request-plans-dev-and-main-applies) lists the secrets, the roles and the instances the workflows name. Give each role that applies a maximum session duration of at least 2 hours: the apply jobs assume it for that long.

## After the deployment

- Each account's administrator configures the account's Google client in the SPA, to connect Google Calendar and Gmail: [`google-client.md`](google-client.md).
- The AI assistants reach the MCP server at `<api address>/mcp` and sign in on the user pool's sign-in page ([`architecture/mcp.md`](architecture/mcp.md)).
- Prospecter geocodes addresses with the French State's service, and looks companies up in the French public directory of companies. Both cover France only.
