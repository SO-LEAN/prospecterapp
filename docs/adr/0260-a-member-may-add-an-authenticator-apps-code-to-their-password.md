# 0260. A member may add an authenticator app's code to their password, which the SPA asks for on its own screen

- Date: 2026-12-08
- Type: architecture
- Status: Accepted
- Implemented by: `apps/api/infra/cognito.tf`, `apps/api/src/SignIn/UserPool.php`, `apps/api/src/Demo/DemoMembers.php`, `apps/front/src/shared/auth/session.ts` (`signIn`, `signInWithCode`), `apps/front/src/features/sign-in/components/sign-in-code-form.tsx`, `apps/front/src/routes/auth/sign-in.tsx`, `apps/front/src/routes/auth/forgotten-password.tsx`

## Context

The UI/UX audit asked for two-factor authentication. The user pool's MFA was off, and the SPA refused every sign-in step other than a new password. An investigation (on the Prospecter backlog) found that the Lite tier allows TOTP at no extra cost. It also found what MiniStack 1.5.27 emulates: the `SOFTWARE_TOKEN_MFA` challenge, a wrong code refused (`CodeMismatchException`), and the right one accepted. Two gaps remain: an app turned on by `AdminSetUserMFAPreference` alone gets any code accepted, and MiniStack's hosted sign-in page asks for no code. The sign-in comes first. A member who turned the app on before the screen could ask for its code would no longer be able to sign in.

## Decision

- The pool's MFA is optional, with TOTP alone, on the Lite tier. Terraform sets it on AWS (`mfa_configuration`, `software_token_mfa_configuration`). `UserPool` sets the same on MiniStack when it creates the pool (`SetUserPoolMfaConfig`). A member without the app signs in with their password alone.
- The SPA asks for the code on its own screen, after the password, as it signs in by SRP (0052). `session.signIn` stays a command: it refuses with `CodeRequired` when Cognito asks for the code. `session.signInWithCode` answers the challenge with Amplify's `confirmSignIn` (0130). A wrong code is told, and the challenge's session stays for another try. An expired session goes back to the password.
- The demonstration's restore gives each member back with the app turned off. A journey that stops after enrolling one leaves nothing behind.
- A test enrols the app the way a member does (`AssociateSoftwareToken`, then `VerifySoftwareToken` with a code computed from the secret), never with `AdminSetUserMFAPreference` alone.

## Consequences

- The core does not change: the second factor lives in Cognito, and the API only reads its tokens.
- A journey computes the code from the real clock, which MiniStack's pool checks against its own (a named exception to the rule that no test reads the real clock).
- The AIs sign in on the hosted UI. On AWS it asks for the code. MiniStack's does not, so that path is checked on `dev` only.
- Turning the app on and off from the settings is the next step. Requiring it for a whole account, and recovering from a lost app, are left for later.

## Alternatives considered

None. The investigation settled the tier and MiniStack's support, and the maintainer decided the configuration in the ticket.

## Revisit when

An account must require the second factor, or a member loses their app: the pool's MFA and the recovery then change.
