# 0032. Members sign in with an email kept by authentication

- Date: 2026-10-15
- Status: Accepted, where the login email is kept superseded by [0052](0052-cognito-signs-the-members-in.md)
- Implemented by: `apps/api/src/Auth/{Credentials,LoginEmails}.php`, `apps/api/src/Security/ProspecterUserProvider.php`, `apps/api/src/Me/Controller/ChangeMyLoginEmail.php`

## Context

Members signed in with a user name kept by `Member` (Accounts), changed through `PATCH /api/me/user-name`. The user wanted the email as login, "much easier". The email of a member is personal data kept by PersonalData (0031), which no other context copies; but a login identifier must be found at every sign-in, and authentication is meant to move to a dedicated server (0012).

## Decision

- A member signs in with an email, unique on the whole platform: it tells which member, of which account, signs in.
- Authentication keeps it with the password (`Auth\Credentials`, `Auth\LoginEmails`): an access identifier, not a copy of the profile. The contact email of the profile, in PersonalData, is another thing and may differ.
- `Member` loses its user name; `PATCH /api/me/user-name` becomes `PATCH /api/me/login-email` (422 when another member signs in with the email); the token subject is the login email, and changing it means signing in again.

## Consequences

- Signing in does not depend on PersonalData; a dedicated authorization server will take `Credentials` as is.
- Two emails per member: the login one and the contact one. The anonymization of a person (step 4) must also reach authentication.
- A member without credentials cannot sign in: registering a member assigns its login email, then its password.

## Alternatives considered

- Authentication reading the email from PersonalData at every sign-in: no copy at all, but the future authorization server would depend on PersonalData; the user chose to keep the login email in authentication.

## Revisit when

The dedicated authorization server comes (0012), or a member needs to sign in to several accounts with the same email.

## Amendment of 2026-12-17

This accepted record is amended by the maintainer's decision, as an exception to the immutable journal of ADR 0090, rather than superseded by a new record.

- A member's profile starts with their login email. PersonalData asks authentication for it through its port `LoginEmails`, which the API implements over Cognito (`SignIn\CognitoLoginEmails`). Authentication still keeps the login email. PersonalData keeps the copy in the profile, as it keeps any contact email, and the member may change it.
- `CollectTheMemberProfile` collects the profile with the login email when the member already has credentials, and without an email otherwise. So an invitation, `app:member:register` and `app:account:open` create the member's Cognito user before the core registers them. The invitation emails its code only once the core registered the member, and a refused registration withdraws the user. A profile does not take a login email that another member profile of the account holds (ADR 0031).
- `GiveTheProfileItsLoginEmail` gives a profile without an email the login email. A profile that has an email keeps it. `app:profiles:give-login-emails` runs it for every member, once, for the profiles collected before.
- The consequence "Two emails per member" still holds: the member may give their profile another email. The team (« Réglages › Équipe ») shows the profile's email, so it can tell apart two members who have not completed their profiles.
- Implemented by: `packages/core/src/PersonalData/Domain/Port/LoginEmails.php`, `Person::receiveTheLoginEmail()`, `PersonalData/Application/Profile/{CollectTheMemberProfile,GiveTheProfileItsLoginEmail}`, `features/inscrire-un-membre.feature`, `features/rattacher-une-inscription.feature`, `features/donner-au-profil-d-un-membre-son-e-mail-de-connexion.feature`, `apps/api/src/SignIn/{CognitoLoginEmails,Credentials}.php`, `RegisterAMemberController`, `SignIn\Command\{RegisterMemberCommand,GiveProfilesTheirLoginEmailsCommand}`.

## Amendment of 2026-12-19

The maintainer amends this record again, under the exception ADR 0090 allows, rather than superseding it.

- A member has one email: the one they sign in with is the one their colleagues see. The consequence "Two emails per member" no longer holds.
- Authentication still keeps the login email, and the member's profile holds the same one. A member's contact details keep their email: another one is refused (`MemberEmailVerifiedFirst`).
- A member asks to sign in with another email (`RequestMyEmailChange`, in Accounts). Accounts refuses an email another member signs in with, by the invitation's rule (ADR 0075), then has authentication send a code to the new email (the port `LoginEmailVerifications`). The user pool keeps the old email until the code is given (`AttributesRequireVerificationBeforeUpdate`). The member gives the code through `POST /api/me/sign-in/email-change` and its `confirmation`.
- In a member's place, the super administrator changes the member's email without a code, to recover an account whose old email is lost: `PATCH /api/me/sign-in/login-email` stays, reserved for them (`IS_IMPERSONATOR`, ADR 0262), and also gives the member's profile the new email. There, Cognito would check a code with the super administrator's own token, so the request and its confirmation are neither linked nor allowed (403, `MemberThemselvesVoter`). The member themselves gets the code-based change only.
- Once the code is given, `GiveTheProfileItsLoginEmail` gives the profile the new email, in place of any other one. `app:profiles:give-login-emails` does the same for every member, once.
- Implemented by: `packages/core/src/Accounts/Application/Member/RequestMyEmailChange`, `Accounts/Domain/Port/LoginEmailVerifications.php`, `Person::{receiveTheLoginEmail,changeContactDetails}()`, `features/demander-a-changer-mon-e-mail.feature`, `apps/api/src/SignIn/{CognitoLoginEmailVerifications,Credentials,UserPool}.php`, `apps/api/infra/cognito.tf`, `RequestMyEmailChangeController`, `ConfirmMyEmailChangeController`, `ChangeMyLoginEmailController`, `apps/api/src/Security/MemberThemselvesVoter.php`, `apps/front/src/features/account/components/account-sections.tsx` (`EmailSection`).
