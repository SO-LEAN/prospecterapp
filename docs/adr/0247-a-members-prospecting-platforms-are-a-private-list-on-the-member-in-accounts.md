# 0247. A member's prospecting platforms are a private list on the member in Accounts

- Date: 2026-12-01
- Type: domain
- Status: Accepted
- Implemented by: `packages/core/src/Accounts/Domain/Model/Platform.php`, `Platforms.php`, `Member.php`, `Accounts/Application/Platforms/`, `SharedKernel/Domain/Link/WebAddress.php`, `features/mes-plateformes.feature`, `apps/api/src/Me/` (`GET` and `PATCH /api/me/platforms`), `apps/api/src/Accounts/Persistence/PlatformsDocument.php`, `apps/front/src/features/platforms/`, `apps/front/src/app/layout/navigation.tsx`

## Context

A member wants to keep links to the platforms they prospect on (LinkedIn, Malt, Collective.work, Free-Work…) and open them in one click from the sidebar. The member already has links in their contact details (`contactDetails.links`, PersonalData). The ticket asked whether those links were enough.

They are not:

- The contact details' links are personal data. Other members of the account read them, masked or not. A member's platforms are theirs alone.
- A contact link designates a person (`ExternalReference` with `Designated::Person`). A platform's home page designates nobody: `https://www.malt.fr/` is refused there as a page of Malt's site that is not a profile.
- A platform is a preference of the member, like their reminders, which Accounts keeps on the member and reads whatever the device.

A platform's address can still be the member's own profile page (`linkedin.com/in/<name>`). The maintainer decided that a platform's address is not personal data: PersonalData lists it as an exception.

## Decision

- The member (`Member`, Accounts) holds their platforms (`Platforms`): a list of web addresses, in the member's order. The member alone reads it, through `ConsultMyPlatforms` and `MyPlatformsRetriever`.
- `ChangeMyPlatforms` replaces the whole list. Adding, ordering and removing a platform are this one intent, and record `PlatformsChanged`.
- A platform is any web address (`WebAddress`, extracted from `ExternalReference` into the shared kernel). An address without a scheme opens over `https://`. Anything else is refused with `NotAWebAddress`, on the `platforms` field.
- An address given twice is kept once, at its first place, without a refusal.
- The list has no maximum: the ticket sets none.
- The read gives each platform's domain name without `www.`. The front shows a known platform's mark and name, and the domain name otherwise.
- PersonalData lists the platforms as an exception to its rule that no other context keeps personal data.

## Consequences

- The platforms never show to another member, and never pass through PersonalData's masking.
- A forgotten member's platforms stay with the member in Accounts, like their reminders.
- The sidebar reads the platforms on every page: the shell makes one more API call per page.

## Alternatives considered

- The contact details' links (`contactDetails.links`): refused for the reasons above.
- Treating a platform's address as personal data, either by refusing a page that a known source recognizes as a person's profile, or by keeping the list in PersonalData on the member's profile as links only the person reads. The maintainer chose neither: the list is the member's own shortcuts, not data about a person.

## Revisit when

A member's platforms must be shared with their account, or a platform must point to a person or an organization Prospecter knows.
