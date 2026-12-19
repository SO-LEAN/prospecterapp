# 0262. A person signs up through the API, and stays disabled until their sign-up is validated

- Date: 2026-12-08
- Type: architecture
- Status: Accepted
- Implemented by: `packages/core/src/Accounts/Domain/Model/SignUp.php`, `packages/core/src/Accounts/Application/SignUp`, `packages/core/features/s-inscrire-en-autonomie.feature`, `apps/api/src/Accounts/Persistence/DynamoSignUpRepository.php`, `apps/api/src/SignIn/{SignUps,UserPool,SignUpCodeRefused}.php`, `apps/api/src/SignIn/Controller/{SignUpMyOrganization,ConfirmMySignUp}Controller.php`, `apps/api/config/packages/security.yaml`, `apps/api/infra/cognito.tf`, `apps/api/infra/lambda.tf`, `apps/front/src/routes/auth/sign-up.tsx`, `apps/front/src/features/sign-up`, `packages/core/src/Accounts/Application/Policy/OpenTheAcceptedAccountPolicy.php`, `apps/api/src/Accounts`, `apps/api/src/SignIn/{SuperAdministrators,RefusedSignUps}.php`, `apps/api/src/SignIn/Command/AppointSuperAdministratorCommand.php`, `apps/api/src/Security/{AccessTokenHandler,MemberProvider,SignUpRefused}.php`, `apps/front/src/routes/super-admin`, `apps/front/src/features/sign-ups`, `apps/front/src/app/layout/super-administrator-shell.tsx`, `apps/api/src/SignIn/Controller/FindAMemberByLoginEmailController.php`, `apps/front/src/shared/auth/impersonation.ts`, `apps/front/src/features/impersonation`

## Context

Until now, an account opened only from the console (`OpenAccount`, ADR 0064). A person now signs their organization up alone from the sign-in screen, confirms their email with a code, and their sign-up then awaits a super administrator's validation. No account opens before that validation, and the person cannot sign in meanwhile. An anonymous caller must learn nothing from the answers, not even whether an email is a member's. The login emails, the passwords and the codes belong to Cognito, outside the core (ADR 0011, 0052).

## Decision

- **The sign-up goes through the API.** `POST /api/sign-ups` has the core record the sign-up (`SignUpMyOrganization`), then calls Cognito's `SignUp`. `POST /api/sign-ups/{id}/confirmation` calls `ConfirmSignUp`, then the core confirms the sign-up (`ConfirmMySignUp`). The password passes through the API to Cognito and is never kept, as with `app:account:open`.
- **The API calls Cognito through its own confidential client**, `prospecter-sign-up`, which has no sign-in flow and whose secret only the API reads. Cognito has no switch per client for `SignUp`, so the public `prospecter-front` client can still call it. Such a sign-up creates nothing in the core and no member: the API refuses its tokens, and only the mailbox's owner can confirm it. A PreSignUp trigger that refuses every other client would close this gap. It is left to a later change.
- **The Cognito user is named by the sign-up's id.** The validation will open the account with the founder's member id equal to it, so the person signs in with the password they chose.
- **A confirmed sign-up's user is disabled** (`AdminDisableUser`) until its validation enables it. Cognito itself refuses the sign-in, to the SPA and to an AI.
- **A known email gets the same answers.** An email that a confirmed user signs in with gets the same 202 and a fresh id, and nothing is created. That id then confirms as a wrong code. An email that another user confirmed meanwhile gets the same 204, and its sign-up stays unconfirmed. The rule lives in the API (`SignIn\SignUps`), since the login emails stay outside the core.
- **Both routes answer without a resource** (202 with the id, 204), and the SPA sends them without a link: an exception to the rule that an intent answers its resource and is offered by a link (ADR 0224), for anonymous gestures that must reveal nothing.
- **The API has no rate limit on these routes.** The protection against mass sign-ups belongs to each installation's edge.

Amended on 2026-12-14: the super administrator validates the sign-ups. This amendment is a deliberate exception to ADR 0090, which keeps the records immutable: it was chosen over a new record.

- **The super administrator is a member in the user pool's group `super_administrators`.** Terraform creates the group, and `app:super-administrator:appoint <email>` adds a member to it. No account names them: the group stands above the accounts and doubles none of a member's roles. Their access token names the group, and the firewall then gives them `ROLE_SUPER_ADMIN`. Locally, the demonstration's super administrator is a dedicated member of the demonstration account.
- **The API checks the role on each controller** of `/api/sign-ups` (list, view, accept, refuse, freeze), and reuses the core's use cases. My account links `signUps` for the super administrator alone. No route deletes a sign-up.
- **Accepting a sign-up opens its account**, which reads the sign-up itself (corporate name, form). The person becomes its administrator, under the member id that names their Cognito user, and the API enables that user.
- **A refused person signs in, and reads the refusal.** The API enables their user too. Their account then answers a 403 `signUpRefused`, and the sign-in screen signs them out and tells them.
- **A refused person signs up again with the same email.** The API deletes their Cognito user and signs it up again under the same id. The core restarts the same sign-up, with one more attempt, and Cognito sends a new code. So `POST /api/sign-ups` dispatches `SignUpMyOrganization` or `SignUpAgain` by what it finds for the email: an exception to [0025](0025-one-business-intent-per-use-case-and-endpoint.md), since the person means one thing, signing up, and cannot know their earlier sign-up was refused.
- **The email shown is read in Cognito**, where the login emails stay.
- **The super administrator's mode sits apart from Prospecter's shell**: its pink banner, its own menu, and a way back. A button beside « Nouveau » opens it, shown only while my account links `signUps`.

Amended on 2026-12-19: the super administrator takes a member's place. This amendment is a deliberate exception to ADR 0090, which keeps the records immutable: it was chosen over a new record.

- **It is a real impersonation**, to recover an account as a last resort. The super administrator does all that the member can do, and reads the personal data as they do. Nothing is logged, no reason is asked, and the member is not told, for now.
- **The `api` firewall's stateless `switch_user`** does it. Each call whose `X-Switch-User` header names a member's id runs as that member, and only for a caller holding `ROLE_SUPER_ADMIN`. Anyone else, and an unknown member, gets a 403. The `mcp` firewall ignores the header: an AI acts as its own member only.
- **The super administrator finds the member by their login email**, read in Cognito: `GET /api/members?loginEmail=`, linked as `members` from my account for the super administrator alone. A sign-up's email that opened no account finds no one.
- **The SPA keeps the member for the tab**, like the tokens, and sends the header on each call. A pink banner above Prospecter names the member, and its button leaves their place, back to the super administrator's mode. Signing out leaves it too.

## Consequences

- The core records every sign-up with authority, before Cognito sends any email.
- The API needs `AdminDisableUser`, `AdminEnableUser`, `AdminDeleteUser` and `AdminAddUserToGroup`, and the pool allows sign-ups and verifies emails by a code (`cognito.tf`).
- MiniStack checks no code and does not verify the email on `ConfirmSignUp`: the API marks it verified, as Cognito does by itself.
- Until a PreSignUp trigger exists, anyone can create unconfirmed Cognito users through the public client. Those users have no sign-up, no member and no access.

- Who the super administrator of an installation is stays out of the repository: an operator appoints them with the console.

## Alternatives considered

- The SPA calls Cognito's `SignUp` and `ConfirmSignUp` itself, through Amplify, as it does for the forgotten password. Weighed while planning the ticket. Rejected: the core would learn the sign-up from the browser alone, and the API could not check the email before Cognito sends its code.
- A PreSignUp trigger, a Lambda refusing every client but the API's. Weighed while planning the ticket. Deferred: it adds a Lambda to the pool, for a gap that gives access to nothing.

- For the super administrator, weighed with the maintainer while planning the validation: a list of member ids in an instance parameter, or a role on `Member` in the core. Rejected: a parameter needs a deployment to appoint someone, and a member's role belongs to one account, while the super administrator stands above them.
- For the refused person's sign-in, a PreAuthentication trigger telling the refusal. Rejected for the same reason as the PreSignUp trigger: a Lambda on the pool.
- For the accepted account's name and form, the decision's handler opening the account itself, or the event carrying them. Rejected: one command would save two aggregates, or an event would carry what its aggregate holds.

## Revisit when

Abusive unconfirmed users appear in the pool, or Cognito lets a client refuse `SignUp`.
