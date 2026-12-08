# 0262. A person signs up through the API, and stays disabled until their sign-up is validated

- Date: 2026-12-08
- Type: architecture
- Status: Accepted
- Implemented by: `packages/core/src/Accounts/Domain/Model/SignUp.php`, `packages/core/src/Accounts/Application/SignUp`, `packages/core/features/s-inscrire-en-autonomie.feature`, `apps/api/src/Accounts/Persistence/DynamoSignUpRepository.php`, `apps/api/src/SignIn/{SignUps,UserPool,SignUpCodeRefused}.php`, `apps/api/src/SignIn/Controller/{SignUpMyOrganization,ConfirmMySignUp}Controller.php`, `apps/api/config/packages/security.yaml`, `apps/api/infra/cognito.tf`, `apps/api/infra/lambda.tf`, `apps/front/src/routes/auth/sign-up.tsx`, `apps/front/src/features/sign-up`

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

## Consequences

- The core records every sign-up with authority, before Cognito sends any email.
- The API needs `AdminDisableUser`, and the pool allows sign-ups and verifies emails by a code (`cognito.tf`).
- MiniStack checks no code and does not verify the email on `ConfirmSignUp`: the API marks it verified, as Cognito does by itself.
- Until a PreSignUp trigger exists, anyone can create unconfirmed Cognito users through the public client. Those users have no sign-up, no member and no access.

## Alternatives considered

- The SPA calls Cognito's `SignUp` and `ConfirmSignUp` itself, through Amplify, as it does for the forgotten password. Weighed while planning the ticket. Rejected: the core would learn the sign-up from the browser alone, and the API could not check the email before Cognito sends its code.
- A PreSignUp trigger, a Lambda refusing every client but the API's. Weighed while planning the ticket. Deferred: it adds a Lambda to the pool, for a gap that gives access to nothing.

## Revisit when

Abusive unconfirmed users appear in the pool, or Cognito lets a client refuse `SignUp`.
