# 0075. A member is registered by an administrator of the account, under a profile of their own

- Date: 2026-10-20
- Status: Accepted
- Supersedes: the founder as the only member of [0064](0064-an-account-is-opened-by-its-founder.md); for the registration of a member, the roles checked by the delivery of [0026](0026-roles-in-the-api-ownership-and-state-in-the-aggregate.md)
- Implemented by: `packages/core/features/inscrire-un-membre.feature`, `Accounts\Application\{RegisterAMember,PublishMemberRegistered}`, `Member::registerBy()`, `Accounts\Contract\Event\MemberRegistered`, `PersonalData\Application\CollectTheMemberProfile`, `apps/api/src/SignIn/Command/RegisterMemberCommand.php`

## Context

Since ADR 0064 an installation gets its accounts and their founders from the console, with every role. Nothing registers a second member: a prospector without the right to manage personal data exists only in the demonstration. A member assembled by hand, out of the use cases, ended up under the profile of another member.

## Decision

- The use case `RegisterAMember` registers a member in the account of the administrator who acts, with the roles given and the right to sign in: `Member::registerBy()` refuses a member who is no administrator (`AdministratorsOnly`) and a member without a role among prospector, personal data and administrator (`MemberWithoutRole`). The right to register is decided by the aggregate, not by the delivery (unlike ADR 0026): the console, its only client, has no security.
- The integration event `MemberRegistered` lets PersonalData collect the profile of the new member, empty, under the identity the client gives (`CollectTheMemberProfile`, as `CollectTheFounderProfile`): no member shares the profile of another.
- The client fills in the profile as the new member through the use cases that exist, then registers the credentials: `bin/console app:member:register <login email of an administrator> <login email> [--first-name] [--last-name] [--personal-data] [--admin] [--password]`, a prospector by default; on an instance on AWS through `make console INSTANCE=<instance>`.

## Consequences

- The members of an account other than its founder are a command away, with only the roles they need.
- Removing a member or changing their roles has no use case yet.

## Alternatives considered

None was weighed.

## Revisit when

The members are invited from the SPA, or their roles change after their registration.

## Amendment of 2026-12-18

This accepted record is amended by the maintainer's decision, as an exception to the immutable journal of ADR 0090, rather than superseded by a new record. It answers its consequence "Removing a member has no use case yet".

- An administrator removes a member from the account (`RemoveAMember`, `Member::removeBy()`, `MemberRemoved`). The removal is soft: the member keeps their id and their item, with the moment of their removal, so that what they did keeps its author, their name and their email. They leave the team, and every later intent on them is refused as unknown (`UnknownMember`). Only an administrator removes a member (`AdministratorsOnly`), and an administrator cannot remove themselves, since they own the account (`OwnRemoval`). A removal moves the account's roles item to its next revision, as a role change does (ADR 0039, 0181).
- The removed member no longer signs in. `MyAccountRetriever` no longer knows them, so a token they still hold is refused at the next call. The API then disables their Cognito user and signs them out everywhere.
- Accounts publishes `MemberRemoved`. Prospecting hands each contact to attach the member held to the administrator who removed them. Booking closes the member's booking page. Connectors cuts each of their connections. Each reaction sends one command per aggregate (ADR 0243), and a member with nothing to end leaves nothing to do.
- Nothing is cancelled for the member. Before removing them, the administrator reads what they still have in progress: their exchanges planned from now on, booked appointments included, and their open to-dos. Prospecting counts them (`ConsultWorkInProgress`), as an exception to "A list is sliced, never counted" (`docs/architecture/core.md`): one member's lists are small. The API counts nothing.
- Inviting is one intent. `RegisterAMember` carries the email the member signs in with, and Accounts asks authentication who signs in with it (its port `LoginEmailHolders`, which the API implements over Cognito, ADR 0032). Nobody, or the newcomer the invitation names: the member is registered as before. A member removed from the administrator's account: they come back under their own id, with the roles given (`Member::reinstateBy()`, `MemberReinstated`), and get their history back. Their contacts to attach stay with the administrator, their booking page stays closed, and they connect Google again. Anyone else is refused on the email (`LoginEmailTaken`), whatever their account, so the answer tells nothing about another account. The administrator is checked first, then the email, then the roles. The API creates a Cognito user only for a newcomer, withdraws only that one on a refusal, and enables the user of a member who comes back.
- A request to erase a former member's personal data will go through PersonalData later.
- Implemented by: `packages/core/features/{retirer-un-membre,inscrire-un-membre,ce-qu-un-membre-a-en-cours,passer-les-contacts-a-rattacher-d-un-membre-retire,fermer-la-page-d-un-membre-retire,couper-les-connexions-d-un-membre-retire}.feature`, `Accounts\Application\Member\{RemoveAMember,PublishMemberRemoved,RegisterAMember}`, `Accounts\Domain\Port\LoginEmailHolders`, `Prospecting\Application\Agenda\ConsultWorkInProgress`, `Prospecting\Application\Policy\HandOverContactsOfRemovedMemberPolicy`, `Booking\Application\Policy\CloseTheRemovedHostsBookingPolicy`, `Connectors\Application\Policy\DisconnectRemovedMemberPolicy`, `apps/api/src/Me/Controller/{RemoveAMemberController,ViewAMembersRemovalController,RegisterAMemberController}.php`, `apps/api/src/SignIn/{CognitoLoginEmailHolders,Credentials}.php`, `apps/api/src/Accounts/Persistence/DynamoMemberRepository.php`.

## Amendment of 2026-12-20

This accepted record is amended by the maintainer's decision, as an exception to the immutable journal of ADR 0090, rather than superseded by a new record. A removed member who signed in read that their sign-up awaited its validation: Cognito refuses a disabled user before it checks the password, with the same answer as for a sign-up that awaits its validation (ADR 0262).

- A removed member's Cognito user stays enabled. The API signs them out everywhere (`AdminUserGlobalSignOut`), so they get no new token from a refresh token they held. It no longer disables their user.
- `MyAccountRetriever` refuses a removed member as removed (`RemovedMember`, reason `removedMember`, which names the member), rather than as unknown. The API refuses their token with a 401 that gives that reason (`Security\AccessRemoved`). A 401 sends a member removed during their session back to sign in, as before.
- The sign-in screen reads `/api/me` once the pool signs the person in. On `removedMember`, it signs them out and tells them that their access was removed and that the account's administrator can invite them again. Only someone who knows the password gets that far: an email alone tells nothing more than before.
- Members removed before this amendment keep their disabled user, and read the message of a sign-up that awaits its validation until they are invited back. No command enables them.
- Implemented by: `packages/core/src/Accounts/Domain/Exception/RemovedMember.php`, `Accounts\Application\Port\MyAccountRetriever`, `apps/api/src/Accounts/Persistence/DynamoMyAccountRetriever.php`, `apps/api/src/Security/{AccessRemoved,MemberProvider,ApiAuthenticationEntryPoint}.php`, `apps/api/src/SignIn/{Credentials,Members}.php`, `apps/front/src/features/sign-in/mutations.ts`.

Rejected while planning the ticket: a public route that tells a removed member from a sign-up by the email alone. It would tell anyone that an email was a member's.
