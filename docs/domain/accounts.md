# Accounts

An organization using Prospecter, and the members working in it. Code: `packages/core/src/Accounts`.

## The wall

![Accounts' event storming wall](../event-storming/accounts/wall.svg)

Each lane alone: [Account](../event-storming/accounts/account.svg), [Member](../event-storming/accounts/member.svg), [Platforms](../event-storming/accounts/platforms.svg), [Reminders](../event-storming/accounts/reminders.svg), [Sales calendar](../event-storming/accounts/sales-calendar.svg), [Sign-up](../event-storming/accounts/sign-up.svg). The wall is drawn from the code (`make event-storming`, `docs/architecture/event-storming.md`). Its interactive page is served under `/docs/event-storming/accounts/`: https://prospecter.localhost/docs/event-storming/accounts/ locally, the same path on an instance that serves the documents.

## Language

- **Account** (`Account`): an organization using Prospecter. It has a legal identity, a logo and an address; the address is where the routes to the organizations it prospects start. Its members manage it.
- **Member** (`Member`): a person working in an account, with their own profile in PersonalData (a `ProfileId`) and their roles. Signing in with a login email belongs to authentication, outside the core (ADR 0011, 0052).
- **Removed member**: a member an administrator removed from the account. They keep their id, so what they did keeps its author, but they no longer sign in and leave the team (ADR 0075).
- **Roles** (`Role`):
  - `ROLE_USER`: the right to sign in; every member has it;
  - `ROLE_PROSPECTOR`: the right to prospect;
  - `ROLE_PERSONAL_DATA`: the right to manage personal data;
  - `ROLE_ADMIN`: the right to administer the account; it holds all the others.
- **Founder**: the member who opens an account.
- **Sign-up** (`SignUp`): a person's request to open an account for their organization, made alone from the sign-in screen. It names the organization and keeps the id of the account it will open once accepted. It awaits the confirmation of the person's email (`awaitingConfirmation`), then a super administrator's validation (`awaitingValidation`). The super administrator accepts it (`accepted`), refuses it (`refused`) or freezes it (`frozen`). It keeps how many times the person signed up.
- **Super administrator**: a member who validates the sign-ups, above the accounts. As a last resort, they take a member's place to recover their account, and see Prospecter as that member. Who they are belongs to authentication (`docs/architecture/auth.md`, ADR 0262), and none of a member's roles makes one.
- **Platforms** (`Platforms`, `Platform`): the web addresses of the platforms a member prospects on (LinkedIn, Malt, Collective.work, Free-Work…), in the member's order. The member alone reads them, and opens each one from the sidebar (ADR 0247).
- **Reminders** (`Reminders`): whether a member is reminded of the exchanges they planned, and how long before (`ReminderDelay`: on time, 5, 10, 15, 30 or 60 minutes). They belong to the member, whatever the device, and the application shows them while it is open (`docs/architecture/front.md`).
- **Sales calendar**: what the account's region makes of the days for selling: its public holidays (`PublicHoliday`) and its likely bridges. The region's public holidays are its `HolidayCalendar`: national, or Alsace-Moselle. It also shows France's school holidays (`SchoolHoliday`): a break (`SchoolBreak`: All Saints', Christmas, winter, spring, the Ascension bridge, summer) in a zone (`SchoolZone`: A, B or C), from its first day until the day school starts again.

## Rules

- The founder opens an account, from the console or through an accepted sign-up. The founder registers themselves with every role, like any member, and gets their own profile, with the email they sign in with (`OpenAccount`, `RegisterTheFounder`; ADR 0064, 0239), which they complete at their first sign-in (ADR 0100).
- A person signs their organization up alone, with its corporate name (`SignUpWithoutCorporateName` otherwise). The sign-up awaits the confirmation of their email (`SignUpMyOrganization`, `SignUp::start()`, `OrganizationSignedUp`). Once confirmed, it awaits a super administrator's validation, and no account is open yet (`ConfirmMySignUp`, `SignUp::confirm()`, `SignUpConfirmed`). Confirming again changes nothing, and an unknown sign-up is refused (`UnknownSignUp`). The email, its code and the person's password belong to authentication (`docs/architecture/auth.md`, ADR 0262).
- A super administrator lists the sign-ups to validate, frozen ones included, oldest first, and the refused ones apart (`ListTheSignUps`, `SignUpList`). They view one (`ViewASignUp`). They count the sign-ups that await their decision: confirmed, and neither frozen nor decided (`CountTheSignUpsAwaitingValidation`). No sign-up is ever deleted.
- A super administrator accepts a sign-up that awaits its validation or is frozen (`AcceptASignUp`, `SignUp::accept()`, `SignUpAccepted`). Its account opens with the corporate name and form the sign-up holds, and the person who signed up founds it, with every role (`OpenTheAcceptedAccountPolicy`, `OpenTheSignedUpAccount`, `RegisterTheFounder`).
- A super administrator attaches a sign-up that awaits its validation or is frozen to an account that already uses Prospecter, instead of opening one (`AttachASignUp`, `SignUp::attachTo()`, `SignUpAttached`). They choose the account among all the accounts, newest first (`ListTheAccounts`, `ListedAccount`, `AccountPage`), and the roles the person works with there. A member needs at least one of prospector, personal data or administrator (`WorkingRole`, `MemberWithoutRole`), and an unknown account is refused (`UnknownAccount`). The sign-up is then accepted, and the person who signed up joins that account with those roles and their own profile, with the email they signed up with (`RegisterTheAttachedMemberPolicy`, `RegisterTheAttachedMember`, `Member::registerFromSignUp()`, `MemberRegistered`).
- A super administrator refuses a sign-up that awaits its validation or is frozen (`RefuseASignUp`, `SignUp::refuse()`, `SignUpRefused`), or freezes one that awaits its validation, to decide later (`FreezeASignUp`, `SignUp::freeze()`, `SignUpFrozen`). Any other decision is refused (`SignUpIntentNotOffered`, `SignUpPossibilities`).
- A person whose sign-up was refused signs up again: the same sign-up awaits the confirmation of their email once more, with one more attempt (`SignUpAgain`, `SignUp::signUpAgain()`, `OrganizationSignedUpAgain`).
- An administrator of the account registers a member, with their own profile and at least one role among prospector, personal data and administrator. Every member signs in (`RegisterAMember`, `Member::registerBy()`; ADR 0075) and completes their profile at their first sign-in (ADR 0100). Their profile starts with the email they sign in with (PersonalData, `LoginEmails`). The aggregate decides who has the right to register. The administrator invites the member from « Réglages › Équipe », with the email the member signs in with, or from the console.
- Inviting is one intent, whoever signs in with the email (`RegisterAMember`; ADR 0075). Accounts asks authentication who signs in with it (the port `LoginEmailHolders`):
  - nobody, or the newcomer the invitation names: the member is registered as above;
  - a member removed from the administrator's account: they come back, under their own id, with the roles given (`Member::reinstateBy()`, `MemberReinstated`). Their history is theirs again. Their contacts to attach stay with the administrator, their booking page stays closed and they connect Google again;
  - anyone else, an active member or a member of another account, removed or not: refused on the email (`LoginEmailTaken`), so the answer tells nothing about another account.
- A member asks to sign in with another email (`RequestMyEmailChange`; ADR 0032, amended). Accounts refuses an email another member signs in with, by the same rule (`LoginEmailHolders`, `LoginEmailTaken`), and the one they already sign in with (`SameLoginEmail`). Otherwise authentication sends a code to the new email (the port `LoginEmailVerifications`). The member still signs in with the old one until they give the code, and their profile then takes the new one (PersonalData, `GiveTheProfileItsLoginEmail`).

  The administrator is checked first, then the email, then the roles.
- An administrator removes a member from the account (`RemoveAMember`, `Member::removeBy()`, `MemberRemoved`; ADR 0075). The member leaves the team and no longer signs in. What they did stays, under their name. Any other member is refused (`AdministratorsOnly`), a member of another account or one removed already is unknown (`UnknownMember`), and an administrator cannot remove themselves: they own the account (`OwnRemoval`). Every later intent on a removed member is refused as unknown. The other contexts end what was the member's alone, as "What it publishes" says. Before removing them, the administrator reads what the member still has in progress, which Prospecting counts (`ConsultWorkInProgress`). Nothing is cancelled for them.
- An administrator of the account changes the roles a member works with, their own included (`ChangeAMembersRoles`, `Member::changeRolesBy()`, `MemberRolesChanged`). The member keeps at least one role among prospector, personal data and administrator (`MemberWithoutRole`). Any other member is refused (`AdministratorsOnly`), and a member of another account is unknown (`UnknownMember`). The account keeps an administrator: the last one cannot give up the role (`AccountAdministrators`, `LastAdministrator`; ADR 0039). The team offers the change on each member to an administrator alone, and the removal on each member but the administrator (`TeamPossibilities`). The other contexts read the roles when they need them, so the change reaches them at once.
- A member may revise their own account's identity and relocate it, and change nothing in another account: other accounts are unknown to them (`AccountPossibilities`; ADR 0088).
- Only an administrator of the account changes or removes its organization's logo. Any other member is refused with `AdministratorsOnly` (`AccountPossibilities`, `Member::administers()`; ADR 0257).
- An administrator removes their organization's logo while it has one, and `NoLogoToRemove` refuses it otherwise (`RemoveMyOrganizationLogo`, `Account::removeLogo()`, `AccountLogoRemoved`). Once the removal is written, `DiscardRemovedAccountLogoPolicy` sends `DiscardRemovedAccountLogo`, which takes the file out of the storage. A removal that fails keeps the file (ADR 0101).
- A member sees their team: their account's members, in the order they were registered, with their roles. Their names and e-mails come from their profiles in PersonalData, which every member of the account reads unmasked (ADR 0129, amended). Only an administrator is offered to register a member (`ConsultMyTeam`, `TeamPossibilities`).
- A member reads and manages personal data if they have the right to, or as an administrator (`PersonalDataRight`; ADR 0031).
- An administrator administers their account: they register its members, change their roles, remove them, change or remove its logo, and configure its clients with the providers (`AdministrationRight`; ADR 0125; Connectors keeps the clients themselves).
- A member chooses their own reminders:
  - ten minutes before by default;
  - one of the offered delays, `ReminderDelayNotOffered` otherwise;
  - turned off without losing the chosen delay.

  `ChangeMyReminders` and `Member::changeReminders()` change them; `ConsultMyReminders` reads them.
- A member keeps their prospecting platforms (ADR 0247):
  - none by default;
  - any web address, a site's home page or a search included. An address without a scheme opens over `https://`. Anything else is refused (`NotAWebAddress`, on `platforms`);
  - each address once, at its first place;
  - in the member's order, with no maximum.

  `ChangeMyPlatforms` and `Member::changePlatforms()` replace the whole list, so adding, ordering and removing are one intent (`PlatformsChanged`). `ConsultMyPlatforms` reads them through `MyPlatformsRetriever`, with each platform's domain name. The member's contact details' links are not their platforms: other members read those (ADR 0247).

- A member reads their account's sales calendar over a year or a month (`ConsultMySalesCalendar`, ADR 0248):
  - the account's postal code gives its region: 57, 67 and 68 are Alsace-Moselle, which adds Good Friday and Saint Stephen's Day to France's eleven public holidays. An account without a postal code observes the national ones (`HolidayCalendar`);
  - every public holiday counts, a weekend one included. Easter comes from Meeus's algorithm, with no table to update (`PublicHolidays`);
  - a likely bridge is the Monday before a public holiday on a Tuesday, or the Friday after one on a Thursday. A public holiday is never a bridge. The next year's New Year's Day on a Tuesday makes a bridge of the year's last day (`LikelyBridges`);
  - the school holidays of every zone that overlap the period. They belong to the platform, not to an account: every account reads the same ones.
- The school holidays come from the National Education (`SynchronizeSchoolHolidays`, ADR 0248). A synchronization replaces them all with those it publishes. When the National Education does not answer, the synchronization fails and the last holidays stay (`SchoolCalendarUnavailable`). The daily schedule takes them again once the last ones are six months old (`RenewSchoolHolidays`, `SchoolHolidaysRenewal`). The super administrator takes them at once, after the National Education publishes a new school year; the core knows no super administrator, so the API refuses anyone else.

## What it publishes

- The service `ConsultMembersService`, which Prospecting, PersonalData, Connectors and Booking ask (ADR 0089, 0125, 0127, 0153). It tells who the members are:
  - their account and their profile;
  - their right to personal data;
  - whether they administer their account (`AdministrationRight`);
  - how long before their planned exchanges they are reminded, none when they turned their reminders off;
  - their account's corporate name and logo.
- The service `ConsultPublicHolidaysService`, which Booking asks (ADR 0248): a year's public holidays in a member's account's region, a weekend one included. A member Accounts does not know has none.
- The service `ListAccountsService` (the accounts' identities, by slice), for a context that counts by account and needs to know which accounts exist (ADR 0099).
- The integration events `AccountOpened`, `MemberRegistered` and `MemberRemoved` (ADR 0046). PersonalData collects every member's profile on `MemberRegistered`, the founder's included. The event names who registered the member: an administrator, or the founder themselves (ADR 0239). `MemberRemoved` names the member and the administrator who removed them (ADR 0075). Prospecting hands the contacts to attach the member held to that administrator, Booking closes the member's booking page, and Connectors cuts their connections.

## Features

`ouvrir-un-compte`, `s-inscrire-en-autonomie`, `inscrire-un-membre`, `changer-les-roles-d-un-membre`, `retirer-un-membre`, `consulter-mon-compte`, `reviser-l-identite-de-mon-organisation`, `changer-le-logo-de-mon-organisation`, `retirer-le-logo-de-mon-organisation`, `demenager-mon-organisation`, `regler-mes-rappels`, `mes-plateformes`, `mon-calendrier-de-vente`, `les-vacances-scolaires`, `voir-mon-equipe`, and the questions in `langage-publie`.

## In the code

`src/Accounts/{Domain,Application}`:

- An organization using Prospecter (`Account`) and its members (`Member`: account, person id, `Role`). Signing in with a login email belongs to authentication, outside the core.
- The account intents, among them `RelocateMyOrganization` (its address, where the routes to the organizations it prospects start).
- `OpenAccount` opens an account with its founder. When an account opens, `RegisterTheFounderPolicy` sends `RegisterTheFounder`, which registers the founder with every role (`Member::registerTheFounder()`, ADR 0203). The founder's member records `MemberRegistered`, by the founder, as a colleague's registration does (ADR 0239). The integration event `AccountOpened` announces the account to the other contexts (ADR 0064).
- `SignUpMyOrganization` starts a sign-up (`SignUp`, kept by `SignUpRepository`) and `ConfirmMySignUp` confirms it. `ConsultMySignUp` reads it through `MySignUpRetriever`. Neither opens an account. `AcceptASignUp`, `AttachASignUp`, `RefuseASignUp` and `FreezeASignUp` decide on it, and `SignUpAgain` restarts a refused one. `ListTheSignUps`, `ViewASignUp` and `CountTheSignUpsAwaitingValidation` read them through `ListedSignUpRetriever` (`ListedSignUp`, `SignUpPage`). When a sign-up is accepted, `OpenTheAcceptedAccountPolicy` sends `OpenTheSignedUpAccount`, which opens its account. When one is attached, `RegisterTheAttachedMemberPolicy` sends `RegisterTheAttachedMember`, which registers its person in the account. `ListTheAccounts` reads the accounts through `ListedAccountRetriever`.
- `RegisterAMember` registers a member in the acting administrator's account. The member gets at least one role among prospector, personal data and administrator. The use case calls `Member::registerBy()` with the administrator, who stands for the `Gesture`, and a `Newcomer`: the member, their profile and their roles. The aggregate decides who has the right to register (ADR 0193). `MemberRegistered` announces it (ADR 0075). The use case first asks the port `LoginEmailHolders` who signs in with the email. A member removed from the account is reinstated instead (`Member::reinstateBy()`, `MemberReinstated`, which stays in Accounts); anyone else is refused (`LoginEmailTaken`). The API implements the port over Cognito. `PublishMemberRegistered` publishes every `MemberRegistered`, the founder's included, with the member who registered them (`registeredBy`, ADR 0239).
- `ChangeAMembersRoles` changes a member's roles. The use case calls `Member::changeRolesBy()` with the administrator, then the domain service `AccountAdministrators`, which asks `MemberRepository::isAdministeredByAnotherThan()` when the member no longer administers the account. `MemberRolesChanged` stays in Accounts.
- `RemoveAMember` removes a member: `Member::removeBy()` keeps the removal's moment. `MemberRepository` keeps the member, out of their account's team, and a removal moves the account's roles as a role change does (ADR 0039). `PublishMemberRemoved` publishes `MemberRemoved`. `MyAccountRetriever` no longer knows a removed member, so they no longer sign in; `ConsultMembers` still does, for the history.
- `ChangeMyReminders` changes the acting member's reminders (`RemindersChanged`). `ConsultMyReminders` reads them through `MyRemindersRetriever`, with the defaults for a member who never changed them.
- `ChangeMyPlatforms` replaces the acting member's platforms (`PlatformsChanged`). `ConsultMyPlatforms` reads them through `MyPlatformsRetriever`, none for a member who never added one.
- `ConsultMySalesCalendar` reads the acting member's account's postal code through `MyAccountRetriever`, then asks the rules `PublicHolidays` and `LikelyBridges` over its `SalesPeriod`. It reads the school holidays that overlap the period through `SynchronizedSchoolHolidays`. `SynchronizeSchoolHolidays` and `RenewSchoolHolidays` read the National Education's through the port `SchoolCalendar`, and keep them through `SynchronizedSchoolHolidays` with the moment of their synchronization. `ConsultPublicHolidays`, the published service, reads the same postal code for any member and asks `PublicHolidays` for a year.
- `src/Accounts/Application` groups its use cases in six modules (ADR 0206):
  - `Account`, the organization using Prospecter: `OpenAccount`, `OpenTheSignedUpAccount`, `ConsultMyAccount` (`MyAccount`), `ReviseMyOrganizationIdentity`, `RelocateMyOrganization`, `ChangeMyOrganizationLogo`, `RemoveMyOrganizationLogo`, `DiscardRemovedAccountLogo`, `ListAccounts` (a published service) and `PublishAccountOpened` (its translator);
  - `Member`, who belongs to an account and with which roles: `RegisterTheFounder`, `RegisterAMember`, `ChangeAMembersRoles`, `RemoveAMember`, `ConsultMyTeam` (`MyTeam`, read through `MyTeamRetriever`), `ConsultMembers` (a published service), `PublishMemberRegistered` and `PublishMemberRemoved` (its translators);
  - `Reminders`, a member's reminders: `ChangeMyReminders` and `ConsultMyReminders` (`MyReminders`);
  - `Platforms`, a member's prospecting platforms: `ChangeMyPlatforms` and `ConsultMyPlatforms` (`MyPlatforms`);
  - `SalesCalendar`, the public holidays and likely bridges of the account's region, and the school holidays: `ConsultMySalesCalendar` (`MySalesCalendar`), `ConsultPublicHolidays` (a published service), `SynchronizeSchoolHolidays` and `RenewSchoolHolidays`;
  - `SignUp`, a person's request to open an account: `SignUpMyOrganization`, `ConfirmMySignUp`, `ConsultMySignUp` (`MySignUp`), `SignUpAgain`, `ListTheSignUps`, `ViewASignUp`, `CountTheSignUpsAwaitingValidation`, `AcceptASignUp`, `AttachASignUp`, `RefuseASignUp` and `FreezeASignUp`;
  - at the application's root, the ports (`Port/`; the domain's ports `LoginEmailHolders` and `LoginEmailVerifications` are in `Domain/Port`) and the policies (`Policy/RegisterTheFounderPolicy`, `Policy/OpenTheAcceptedAccountPolicy`, `Policy/RegisterTheAttachedMemberPolicy`, `Policy/DiscardRemovedAccountLogoPolicy`).
