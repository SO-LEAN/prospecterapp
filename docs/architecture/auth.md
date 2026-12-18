# Authentication

This document states the rules in force. The decision records (`docs/adr`) explain why: read them only for that, or before changing a rule (ADR 0090).

Members sign in with a Cognito user pool (ADR 0052). Locally, MiniStack emulates it (the `ministack` service). The SPA (`apps/front`) keeps its own sign-in screen and signs in with SRP, so the password never leaves the browser. The API (`apps/api`) is a resource server: it checks access tokens against the pool's public keys, and it manages a member's sign-in credentials through the Cognito admin API.

```
SPA (prospecter.localhost)                                   API (api.prospecter.localhost, apps/api)
 1. GET /api/user-pool ─────────────────────────────────────▶  {region, userPoolId, clientId, endpoint}
                                                                (the pool and its client found by name)
                                                            Cognito (MiniStack, through /cognito/ locally)
 2. InitiateAuth USER_SRP_AUTH (email, SRP_A) ──────────────▶  PASSWORD_VERIFIER challenge (salt, SRP_B…)
 3. RespondToAuthChallenge (proof of the password) ─────────▶  access token (1 h, username = member id),
                                                                id token, refresh token
                                                            API
 4. GET /api/me  Authorization: Bearer <access token> ──────▶  signature (JWKS key of the kid), issuer,
                                                                client, token_use, expiry; member loaded by id
 5. expired, or 401: GetTokensFromRefreshToken ────────────▶  (Cognito) a new access token, the request sent again
```

## User pool

- The pool is `prospecter-dev` (`prospecter-test` in the tests). It has three clients:
  - `prospecter-front`: SRP and refresh for the SPA, plus `ADMIN_USER_PASSWORD_AUTH` for the API tests alone (it needs the AWS credentials);
  - `prospecter-mcp`, for the AIs (ADR 0157): confidential, authorization code with PKCE on the pool's sign-in page, callback `<api>/oauth/callback`, refresh;
  - `prospecter-sign-up`, for the API alone: confidential, no sign-in flow. The API signs a person up and confirms their email through it, with its secret (`SignUp`, `ConfirmSignUp`, `SignIn\SignUps`). It hides who is a member (`PreventUserExistenceErrors`).

  Password policy: 8 characters, nothing else.
- A member may add a code from an authenticator app (TOTP) to their password (ADR 0260). The pool's MFA is optional, with TOTP alone, on the Lite tier (`mfa_configuration` and `software_token_mfa_configuration` in `cognito.tf`; `UserPool` sets the same on MiniStack with `SetUserPoolMfaConfig`). A member without the app signs in with their password alone. The member enrols the app on the pool with their own access token (`AssociateSoftwareToken`, then `VerifySoftwareToken` with a first code, then `SetUserMFAPreference`).
- A member who forgot their password recovers it by their verified login email (`AccountRecoverySetting`, `account_recovery_setting` in `cognito.tf`). Cognito emails them a code, in French (`VerificationMessageTemplate`), then sets the new password they choose with it. The client hides who is a member (`PreventUserExistenceErrors`): an unknown email gets the same answer as a member's. On AWS, the sender is an instance value (`infra.md`).
- An administrator invites a member (`POST /api/me/team/members`, `api.md`). When nobody signs in with the login email, `Credentials::prepareTheInvitation()` creates the user with it, verified, and a random password that nobody knows, before the core registers the member: PersonalData then starts the member's profile with that email (`LoginEmails`, ADR 0032, amended). When someone does, the API creates no user: the core brings back a member removed from the account, or refuses the email (ADR 0075). Accounts asks who signs in with it through its port `LoginEmailHolders`, which `SignIn\CognitoLoginEmailHolders` implements. Once the core accepted, `Credentials::letSignInAgain()` enables the user (`AdminEnableUser`, nothing for a new one), and `Credentials::sendTheInvitation()` resets the password (`AdminResetUserPassword`). A refused registration withdraws only the user the API created (`Credentials::withdraw()`). Cognito resets only a confirmed user's password, hence the random one. The reset emails the member a recovery code, as for a forgotten password. The member then chooses their password from « Mot de passe oublié ? ». Until then, signing in is refused. MiniStack marks the user `RESET_REQUIRED`, which the API tests read.
- A person signs their organization up alone (`docs/domain/accounts.md`). The pool lets them (`AllowAdminCreateUserOnly: false`, `allow_admin_create_user_only` in `cognito.tf`) and verifies their email by a code (`AutoVerifiedAttributes: email`). The SPA never calls `SignUp` itself: the API does, so that the core records the sign-up first (ADR 0262).
  - `POST /api/sign-ups` (`SignUpMyOrganizationController`) records the sign-up in the core, then signs the person up on Cognito under the sign-up's id, which emails them a code. It answers 202 with that id. An email that a confirmed user already signs in with (a member, or a confirmed sign-up) gets the same answer with a fresh id, and nothing is created: an anonymous caller learns nothing. An unconfirmed user does not hold the email, so a person who lost their code signs up again.
  - `POST /api/sign-ups/{id}/confirmation` (`ConfirmMySignUpController`) has Cognito check the code before anything reads who holds the email, so a wrong code is always told as such. It then disables the user (`AdminDisableUser`) and confirms the sign-up in the core. It answers 204. A wrong code, or an id Cognito does not know, is refused as `codeMismatch`, an expired code as `codeExpired`, both on the `code` field (`SignIn\SignUpCodeRefused`). An email that another user confirmed meanwhile gets the same 204, and the sign-up stays unconfirmed.
  - While the sign-up awaits its validation, or stays frozen, the user stays disabled: signing in is refused (`NotAuthorizedException`, `User is disabled.`), and the sign-in screen says the account is not open yet.
  - Once the super administrator accepts or refuses the sign-up, the API enables the user (`AdminEnableUser`, `SignUps::letSignIn()`). An accepted person signs in as the founder of their new account. A refused person signs in too, and names no member: `MemberProvider` then finds their sign-up refused (`SignIn\RefusedSignUps`), and the API answers 403 with the reason `signUpRefused` (`Security\SignUpRefused`). The sign-in screen reads `/api/me` once the pool signs them in, signs them out and tells them (ADR 0262).
  - A refused person who signs up again with the same email gets their sign-up back: the API deletes their user (`AdminDeleteUser`) and signs them up again under the same id, and the core counts one more attempt (`SignUpAgain`). Any other known email keeps the answer above.
  - Both routes are public (firewall `sign_ups`). They answer without a resource and are sent without a link, since no one is signed in (ADR 0224, 0262).
  - MiniStack checks no code and does not verify the email on `ConfirmSignUp`: the API marks it verified (`AdminUpdateUserAttributes`), as Cognito does by itself.
- The super administrator validates the sign-ups (ADR 0262). They are a member in the pool's group `super_administrators`, which Terraform creates (`aws_cognito_user_group` in `cognito.tf`) and `UserPool` creates on MiniStack. `bin/console app:super-administrator:appoint <email>` adds the member who signs in with that email (`SignIn\SuperAdministrators`, `AdminAddUserToGroup`). Their access token then names the group in `cognito:groups`, and the API gives them `ROLE_SUPER_ADMIN` on top of their member's roles. No document of the repository names an installation's super administrator.
- An administrator removes a member (`DELETE /api/me/team/members/{member}`, `api.md`). Once the core removed them, `Credentials::revoke()` disables their user (`AdminDisableUser`) and signs them out everywhere (`AdminUserGlobalSignOut`): no new token, and no refresh. An access token they still hold is refused at the next call, since `MyAccountRetriever` no longer knows them and `MemberProvider` answers 401, on `/api` and `/mcp` (ADR 0075). The user keeps their email, so the member can be invited back with it.
- A member is a Cognito user named by their member id. They sign in with their email alias (`AliasAttributes: email`). The access token's `username` is therefore the member id. The login email is an access identifier, distinct from the profile's contact email, which PersonalData keeps (ADR 0032). A member's profile starts with the login email: PersonalData reads it through its port `LoginEmails`, which `SignIn\CognitoLoginEmails` implements (ADR 0032, amended).
- `App\SignIn\UserPool` finds the pool and its clients by name, and recreates them (`bin/console app:user-pool:recreate [--demo]`, which `make db` runs). Cognito generates their ids and the `prospecter-mcp` secret, which are then cached. `--demo` registers `prospector@solean-it.io`, `assistant@solean-it.io`, `newcomer@solean-it.io` and `super-administrator@solean-it.io`, the demonstration's super administrator in the group, with the password `password`, under the member ids of `Demo\DemoData` (`Demo\DemoCredentials`). `bin/console app:user:set-password <login email>` sets a password by hand.
- Configuration (`apps/api/.env`):
  - `COGNITO_ENDPOINT`: MiniStack for the API; empty on AWS;
  - `COGNITO_USER_POOL_NAME`;
  - `COGNITO_KEYS_URL`: the JWKS, `%s` standing for the pool id;
  - `COGNITO_PUBLIC_ENDPOINT`: where the SPA reaches Cognito; empty on AWS;
  - `COGNITO_SIGN_IN_URL` and `COGNITO_OAUTH_URL`: the sign-in page where the browser of an AI's member is sent, and the token endpoint that the API calls (the pool's domain on AWS, MiniStack locally);
  - `OAUTH_SEAL_KEY`: the key that seals the AIs' requests (`mcp.md`);
  - the `AWS_*` credentials (dev values for MiniStack).

## Resource server: `apps/api`

- The `api` firewall (`^/api/`, stateless) uses Symfony's `access_token` authenticator. `Security\AccessTokenHandler` checks the JWT without calling Cognito:
  - RS256 signature with the key its `kid` names (`SignIn\SigningKeys` reads the JWKS once and caches it. It reads it again for an unknown key. `SignIn\RsaPublicKey` turns the key's modulus and exponent into a PEM);
  - issuer `https://cognito-idp.<region>.amazonaws.com/<pool id>` (the same on MiniStack);
  - `client_id` of the SPA;
  - `token_use=access` (an id token is refused);
  - expiry (`Security\Expires` and `LooseValidAt`: a Cognito token has no "not before").

  `Security\MemberProvider` loads the member named by the `username`, with their identities and roles, through the `ConsultMyAccount` query (ADR 0040). `AccessTokenHandler` passes it the token's groups, and a member of `super_administrators` holds `ROLE_SUPER_ADMIN` (`Security\User::SUPER_ADMIN`). A missing or refused token gets a 401 `application/problem+json` (`Security\ApiAuthenticationEntryPoint`, the firewall's entry point and its failure handler). Its challenge is `WWW-Authenticate: Bearer`, with `error="invalid_token"` for a refused token (RFC 6750). Without the failure handler, Symfony 8.2 would answer a refused token in plain text.
- `GET /api/user-pool` is public (firewall `user_pool`): the SPA calls it before anyone signs in. Two booking endpoints are public too:
  - `GET /api/booking-pages/{code}` (firewall `booking_page`, whatever the code). A truncated code, or one that the API did not generate, leads to no page, like an unknown one. It is the page a public booking link leads to. Anyone holding the link can read it. It says who the host is and lists their slots, free or taken, or returns nothing for a link that offers none. It is rate limited by the link's code (ADR 0151, 0153).
  - `POST /api/booking-pages/{code}/appointments`, behind the same firewall: anyone holding the link books a slot, also rate limited by its code (ADR 0164).
- `GET /booking/{code}`, the page that link preview robots read on a public booking link, lies outside `/api/` and every firewall (ADR 0259). It shows what the public booking page shows of its host, and is rate limited by the link's code too.
- `POST /api/accounts/{account}/gmail-notifications` has its own firewall (`gmail_notifications`, ADR 0154). Pub/Sub pushes Gmail notifications there, with a token that Google signed for the service account of the account's subscription. `Connectors\Google\GmailPushAuthenticator` checks it without calling Google, except to fetch its keys (`Connectors\Google\GoogleSigningKeys`, `GOOGLE_CERTS_URL`, cached like Cognito's):
  - RS256 with the key its `kid` names;
  - issuer `https://accounts.google.com` or `accounts.google.com`;
  - audience: the account's endpoint (`DEFAULT_URI` followed by its path, `Connectors\GmailNotificationEndpoint`);
  - `email`: the service account that the account's topic names (`ConsultMailboxPusher`), verified;
  - expiry, on the controllers' clock.

  Anything else, including an account without a topic, gets a 401, which Pub/Sub retries until its retention ends. The pusher holds `ROLE_GMAIL_PUSHER` and is not a member. The firewall's `access_control` and the controller's `#[IsGranted(GmailPusher::ROLE)]` both require it.
- `GET /api/me/sign-in` and `PATCH /api/me/sign-in/login-email` (422 when another member already signs in with that email) manage my login email (`SignIn\Credentials`, through Cognito admin calls). The API offers no password change: an admin call would set the password without the current one. The SPA changes it on the user pool, which checks the current one first ([ADR 0232](../adr/0232-the-spa-changes-a-members-password-on-the-user-pool.md)). The API checks that a login email is free before writing it (`ListUsers`). On AWS, Cognito also refuses a second holder of an alias as a safety net (`AliasExistsException`). MiniStack does not, so locally the API's check is what protects it.
- A token stays valid until it expires, even after the member signs out: that is the price of not calling Cognito on every request.
- `#[IsGranted]` checks the roles (403 problem+json from `Security\ApiAccessDeniedHandler`, with the `reason` `roleNotAllowed`). The voters check whether this member may reach a Prospecting resource, and the aggregate checks whether its state allows the intent (ADR 0081, 0088). The core knows no password.

## The AIs

An AI reaches the API's MCP server as the member who signed it in on Cognito, with exactly that member's rights (ADR 0156, 0157, `mcp.md`):

- The `mcp` firewall (`^/mcp$`, stateless) checks Cognito access tokens the way the `api` firewall does, with `Security\AccessTokenHandler` (`app.mcp_token_handler`). `/mcp` accepts tokens from `prospecter-front` and `prospecter-mcp`. `/api/` accepts only those from `prospecter-front` (`Security\IssuedForOneOf`). Without a valid token, it answers 401 with `WWW-Authenticate: Bearer resource_metadata="<api>/.well-known/oauth-protected-resource/mcp"`, and adds `error="invalid_token"` with its `error_description` for a refused token (`tests/Api/McpApiTest`). Symfony answers both and serves the metadata they point to, from the firewall's `resource_metadata` option (`mcp.md`).

- The member signs in on Cognito's sign-in page (its hosted UI, on a pool domain, or MiniStack locally), never on the SPA's screen. To the AIs, the API is the authorization server: a facade over Cognito that stores nothing (`src/SignIn/OAuth`: the RFC 8414 metadata, `/oauth/authorize`, `/oauth/callback`, `/oauth/token`, the request sealed inside the redirects, `mcp.md`).
- Signing out of the SPA revokes only its own refresh token (`RevokeToken`), so the member's AIs stay signed in. « Se déconnecter partout » (in the account menu) is the global sign-out: it also revokes the refresh tokens of the member's AIs. As for the SPA, an access token stays valid until it expires.

## SPA side

- `src/shared/auth/session.ts` (`aws-amplify` v6, its `auth` category, ADR 0130):
  - `signIn`: signs in with SRP, after ending the tab's previous session. A Cognito refusal is returned as its code, a required new password as `NewPasswordRequired`, and the authenticator app's code that Cognito asks for (`CONFIRM_SIGN_IN_WITH_TOTP_CODE`) as `CodeRequired`. Any other step that Cognito asks for (a password to reset) is refused by that step's name, and the form says the sign-in failed.
  - `signInWithCode`: answers the TOTP challenge with the code (`RespondToAuthChallenge`, Amplify's `confirmSignIn`). A wrong code is refused as `CodeMismatchException`, and Amplify keeps the challenge's session, so the member tries another code. An expired session is refused as `NotAuthorizedException`. Any other step that Cognito still asks for is refused by that step's name, as in `signIn`.
  - `requestPasswordReset`: asks Cognito to email a code (`ForgotPassword`).
  - `resetPassword`: sets the new password with the code (`ConfirmForgotPassword`), then signs in with it.
  - `changePassword`: changes the signed-in member's password, given the current one (`ChangePassword`, Amplify's `updatePassword`).
  - `authenticatorAppIsOn`: whether the member's sign-in asks for an authenticator app's code (`GetUser`, Amplify's `fetchMFAPreference`).
  - `associateAuthenticatorApp`: starts adding an app (`AssociateSoftwareToken`, Amplify's `setUpTOTP`). It returns the secret and the `otpauth://` address that the QR code holds, named after Prospecter and the login email.
  - `turnAuthenticatorAppOn`: checks the app's first code (`VerifySoftwareToken`), then makes TOTP the preferred factor (`SetUserMFAPreference`). MiniStack already turns it on at the first call; AWS needs the second. MiniStack refuses a wrong code as `EnableSoftwareTokenMFAException`. AWS refuses it as `CodeMismatchException`.
  - `turnAuthenticatorAppOff`: disables TOTP (`SetUserMFAPreference`). Cognito checks no code outside the sign-in, so the access token is enough.
  - A refusal is returned as its code (`shared/auth/user-pool-refusal.ts`). The password policy's rule lives in `shared/auth/password-rule.ts`.
  - `signOut`: revokes its own refresh token (`RevokeToken`), then forgets the tab's tokens.
  - `signOutEverywhere`: global sign-out, which also revokes the refresh tokens of the member's AIs (ADR 0157).
  - `accessToken`: the access token, renewed with the refresh token once it expires.
  - `renewedAccessToken`: forces a renewal.

  The pool comes from `GET /api/user-pool`. Amplify is configured once with it, using its `endpoint` as `userPoolEndpoint` when the API names one (MiniStack). `cognitoUserPoolsTokenProvider` keeps the tokens in Amplify's `sessionStorage`.
- The tokens live in `sessionStorage`. So they are kept per tab, gone when the tab closes, and readable by the page's scripts. Keep the Content Security Policy strict in production.
- `routes/_app.tsx` guards every page: without an access token, it redirects to `/auth/sign-in?returnTo=<the page>`. `routes/auth/sign-in.tsx` (`features/sign-in`) signs in, then goes back to `returnTo` (only a path of the SPA, `shared/auth/sign-in-page.ts`). The form tells a wrong email or password (`NotAuthorizedException`, `UserNotFoundException`) apart from too many attempts. A member who turned their authenticator app on is then asked for its code (`SignInCodeForm`). The form checks the six digits before it calls the pool. A wrong code is told, and the field is emptied for another one. An expired sign-in goes back to the password and says why. A person whose sign-up awaits its validation (`NotAuthorizedException`, `User is disabled.`) is told that their account is not open yet. The sign-in form's « Mot de passe oublié ? » link opens `routes/auth/forgotten-password.tsx`, with the same `returnTo`. There the member gets a code, then chooses a new password and goes to `returnTo`, signed in. The screen reports a wrong or expired code (`CodeMismatchException`, `ExpiredCodeException`) and offers another one. It asks for the authenticator app's code the same way once the new password is set, and an expired sign-in there leads to the sign-in screen. A password the pool refuses (`InvalidPasswordException`) recalls the rule on its field, and the code entered stays.
- The sign-in screen's « Créer un compte » link opens `routes/auth/sign-up.tsx` (`features/sign-up`). The person names their organization, gives their email and types their password twice, then the code that Cognito emailed. The screen then says that their sign-up awaits its validation. A wrong or expired code is told on its field, which keeps it.
- Both screens that choose a new password ask for it twice (`confirmedTwice` in `shared/auth/password-rule.ts`). Two different entries are refused on the confirmation's field before the pool is called, and the code or the current password stays. Each password field has a button that shows what was typed, then hides it again (`shared/ui/password-input.tsx`). The button's accessible name says its effect and the field it acts on.
- « Réglages › Connexion » (`PasswordSection` in `features/account`) changes the password with the current one and the new one. A wrong current password (`NotAuthorizedException`) shows on its field, and a new one the pool refuses recalls the rule on the new password's field. Too many attempts and any other failure show above the form. Every member signed in may change their password, so the section reads no link.
- « Réglages › Connexion » also holds « Double authentification » (`AuthenticatorAppSection` in `features/account`), which reads its state from the pool (`authenticatorAppQuery`). While it is off, « Activer » shows the QR code drawn in the browser and the secret to type by hand, then asks for the app's first code. The form checks the six digits (`shared/auth/authenticator-code.ts`, shared with the sign-in screen) before it calls the pool. A wrong code shows on its field, which is emptied for another one, and the same secret stays. Too many attempts and any other failure show above the form. « Annuler » gives up. While it is on, « Désactiver » turns it off after a confirmation, without a code: the pool checks none outside the sign-in. Every member signed in may do this, so the section reads no link.
- `shared/api/client.ts`: `api` adds the access token. On a 401, it renews the token once and sends the request again, or sends the member to the sign-in screen.
- Locally, the SPA is served over HTTPS and reaches MiniStack through nginx: `https://api.prospecter.localhost/cognito/` passes only Cognito calls (`X-Amz-Target: AWSCognitoIdentityProviderService.*` and the preflights), never DynamoDB or S3 (`docker/nginx/templates/api.conf.template`).

## Tests

- API:
  - `ApiTestCase` starts each test from the test pool with the demo members. They are recreated once per test process and restored after each test without an authenticator app (`Base/MembersOfTheDemonstration`, `Demo\DemoMembers`, ADR 0180). `login()` really signs in (`ADMIN_USER_PASSWORD_AUTH`).
  - `tests/Api/AccessTokenTest`: no token, a token expired by moving the `app.token_clock` clock, another client, an id token, a forged signature, a user who names no member, the super administrators' group.
  - `tests/Api/SignInTest`: the pool for the SPA, the links, a login email changed then used to sign in, its uniqueness, no password change through the API, the recovery by the verified email and its French code email, the optional authenticator app (TOTP).
  - `tests/Api/SignUpApiTest`: the pool and its sign-up client, a person signed up then confirmed and disabled, a known email answered as a first sign-up, a lost code, a missing corporate name, a short password, a wrong code, two sign-ups of one email, a sign-up made on Cognito without the API.
  - `tests/Api/SignUpReviewApiTest`: the super administrator lists, views, accepts, attaches, refuses and freezes the sign-ups, the refused person reads their refusal and signs up again, the accepted person administers their account, the attached person signs in to the account with the chosen roles, and only the super administrator reaches the routes.
  - `tests/SignIn/AppointSuperAdministratorCommandTest`: a member appointed by their email, an email nobody signs in with.
  - `tests/SignIn/SignUpsTest`: Cognito's refusals of a code, scripted since MiniStack checks none.
  - `tests/SignIn/RsaPublicKeyTest`.
  - `tests/Api/SignInOfTheAIsApiTest`: an AI signed in through the facade on MiniStack's sign-in page (`mcp.md`).
- Front:
  - `features/sign-in/components/sign-in-form.test.tsx`: a refusal shows under the form, in the danger color, with an icon beside its text;
  - `app/sign-in-screen.test.tsx`: the screen's title and its subtitle, and a wrong password told under the form alone, without a toast. Then the authenticator app's code: asked after the password, a wrong code, an expired sign-in, too many attempts, the pool out of reach, and no code asked without the app. A person whose sign-up was refused reads it after their password or their code, and is signed out;
  - `app/super-administrator-mode.test.tsx`: the button beside « Nouveau » for the super administrator alone, the mode's banner, menu and way back, its screens kept from any other member, the sign-ups to validate and the refused ones, each decision its links offer, the attachment to an account with its roles;
  - `app/sign-up-screen.test.tsx`: the links to and from the sign-in screen, the sign-up then its code, the sign-up awaiting its validation, a wrong or expired code, the password typed twice, the API out of reach;
  - `app/forgotten-password-screen.test.tsx`: the link from the sign-in screen, the code asked for, the email and code checks, an unknown email answered as a member's, a wrong or expired code, a password too short, too many requests, the authenticator app's code asked once the new password is set;
  - `app/password-change.test.tsx`: the password changed in the settings, a wrong current password, too many attempts, a password the pool refuses or too short, a missing current password, the pool out of reach;
  - `app/authenticator-app.test.tsx`: the authenticator app's state in the settings, its QR code and secret, turned on with a first code, a wrong or short code, too many attempts, the pool out of reach, giving up, then turned off after a confirmation;
  - `shared/auth/session.test.ts`: signing in by SRP, the authenticator app's code asked then answered, asking for a code and setting a new password with it, changing the password given the current one, reading, adding, turning on and turning off the authenticator app, signing out of the app alone, signing out everywhere;
  - `app/signed-in.test.tsx`: « Se déconnecter partout » from the account menu;
  - `e2e/journey.spec.ts` signs in through the real screen and SRP, then signs out;
  - `e2e/sign-in-screen.spec.ts` checks a wrong password, a forgotten password recovered on MiniStack's pool (as `newcomer@solean-it.io`, whose password it then puts back with the call the settings make, `ChangePassword`), and the Filon's colors in both themes: the logo's petrol tile, the paper, the petrol button. The newcomer also enrols an authenticator app without a screen, with the calls the settings make (`AssociateSoftwareToken`, then `VerifySoftwareToken` with a code computed from the secret), signs in with a wrong code, then with the right one, and turns the app off again. The newcomer has no profile yet, so they cannot reach the settings. Vitest tests that screen. Never with `AdminSetUserMFAPreference` alone: MiniStack would then accept any code.

## In the API code

- The `api` firewall (`^/api/`, stateless, `access_token` with `Security\AccessTokenHandler`) checks the JWT against the published key that its `kid` names (`SignIn\SigningKeys`, cached), and checks its issuer, its client, `token_use=access` and its expiry (`app.token_clock`). Its `username` is the member id: `Security\MemberProvider` loads it into `App\Security\User`, which a controller receives as `#[CurrentUser] User $user`. The `User`'s ids go into every command and query. The voters decide access to a Prospecting resource (ADR 0081). PersonalData and Accounts decide the rest (ADR 0026, 0075).
- `src/SignIn` holds:
  - the user pool, known by name (`UserPool`, ids cached, `COGNITO_*` variables);
  - a member's sign-in credentials (`Credentials`: a login email unique across the platform, a password, through Cognito admin calls);
  - `GET /api/user-pool` (public, where the SPA signs in) and `/api/me/sign-in`;
  - the commands `app:user-pool:recreate [--demo]`, `app:user:set-password`, `app:account:open` (an account and its founder, ADR 0064) and `app:member:register` (a member in an administrator's account, ADR 0075), run on AWS through `make console`.
- The demo members sign in with `Demo\DemoCredentials`, under the member ids `DemoData::PROSPECTOR` and `DemoData::ASSISTANT`.
