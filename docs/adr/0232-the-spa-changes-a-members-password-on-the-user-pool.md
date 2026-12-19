# 0232. The SPA changes a member's password on the user pool, which checks the current one; the API offers no password change

- Date: 2026-11-29
- Type: architecture
- Status: Accepted
- Supersedes: for the password change through the API (`PATCH /api/me/sign-in/password`), [0052](0052-cognito-signs-the-members-in.md)
- Implemented by: `apps/front/src/shared/auth/session.ts` (`changePassword`), `apps/front/src/features/account/components/account-sections.tsx` (`PasswordSection`), the removal of `apps/api/src/SignIn/Controller/ChangeMyPasswordController.php`, `apps/api/src/SignIn/Controller/{SetMyPassword,TurnMyAuthenticatorAppOff,SignMeOutEverywhere}Controller.php`, `apps/api/src/SignIn/Credentials.php`, `apps/front/src/features/account/components/{account-sections,authenticator-app-section}.tsx`, `apps/front/src/app/layout/sign-out.tsx`

## Context

ADR 0052 moved what a member signs in with to the API, through Cognito's admin calls. `PATCH /api/me/sign-in/password` set the password with `AdminSetUserPassword`, which needs no current password. Anyone holding a member's open session could change their password. The UI/UX audit asked for the current password, as everywhere else, and proposed to remove that endpoint.

## Decision

- The SPA changes the password on the user pool with the member's access token (Cognito's `ChangePassword`, Amplify's `updatePassword`). Cognito checks the current password before it changes anything.
- The API no longer offers a password change. `GET /api/me/sign-in` keeps no `changeMyPassword` link: every signed-in member may change their password.
- The login email still changes through the API (0052), which checks that it is unique on the platform.
- The console commands and the demonstration keep setting passwords through the admin calls (`Credentials::changePassword`).

Amended on 2026-12-19: the super administrator recovers a member's sign-in in their place (ADR 0262). This amendment is a deliberate exception to ADR 0090, which keeps the records immutable: it was chosen over a new record.

- **In a member's place, the user pool's gestures would act on the super administrator**, whose token the SPA holds. So setting the password, turning the authenticator app off and signing out everywhere go through the API, which acts on the member's user with Cognito's admin calls: `PUT /api/me/sign-in/password` (`AdminSetUserPassword`, no current password), `DELETE /api/me/sign-in/authenticator-app` (`AdminSetUserMFAPreference`) and `POST /api/me/sign-in/global-sign-out` (`AdminUserGlobalSignOut`). The login email changes through the API too: without a code in a member's place, with a code for the member themselves (ADR 0032).
- **Only the super administrator in the member's place calls them** (`IS_IMPERSONATOR`). The member themselves keeps the user pool's gestures, which check the current password: they get a 403 from these routes, like any other caller. `GET /api/me/sign-in` links them only in a member's place, and says whether the member's authenticator app is on. Turning it on needs the member's phone, so no route does it.
- No AI reaches these routes.

## Consequences

- The password never reaches the API, as at sign-in.
- The settings tell Cognito's refusals themselves: a wrong current password, the password policy, too many attempts.
- MiniStack's `ChangePassword` does not check the current password. Locally a wrong one is accepted. The Vitest tests prove the refusal against a doubled user pool, and Cognito proves it on AWS.

## Alternatives considered

None. The audit proposed this change, and the maintainer accepted it in the ticket.

## Revisit when

The API must act when a password changes (an audit trail, a notification): it would then need to see the change.
