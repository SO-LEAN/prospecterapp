# 0239. The founder registers themselves, and one policy collects every member's profile

- Date: 2026-11-30
- Type: architecture
- Status: Accepted
- Supersedes: for the founder's profile collected on `AccountOpened` (`CollectTheFounderProfile`), [0064](0064-an-account-is-opened-by-its-founder.md); for the administrator that `MemberRegistered` names, [0075](0075-a-member-is-registered-by-an-administrator-of-the-account.md)
- Implemented by: `Member::registerTheFounder()`, `packages/core/src/Accounts/Contract/Event/MemberRegistered.php`, `PersonalData/Application/Policy/CollectTheMemberProfilePolicy.php`, `PersonalData/Application/Profile/CollectTheMemberProfile`, `apps/api/src/Shared/Messaging/{EventTypes,IntegrationEventTypes,EventCodec}.php`, `apps/api/config/subscriptions.json`, `packages/core/features/ouvrir-un-compte.feature`, `packages/core/features/enregistrer-les-evenements-des-membres.feature`

## Context

An administrator who registers a colleague records `MemberRegistered`, and PersonalData collects the colleague's empty profile from it (ADR 0075). The founder's registration recorded `FounderRegistered`, which nobody read and which never left Accounts. PersonalData collected the founder's profile from `AccountOpened` instead, with a second policy and a second use case that did the same thing (ADR 0064).

`MemberRegistered` named the administrator who registers (`administratorId`). Nobody registers the founder but themselves. `CollectTheMemberProfile` needs a member as the gesture's author.

## Decision

- The founder registers themselves like any member: `Member::registerTheFounder()` records `MemberRegistered`, by the founder, for the founder. `FounderRegistered` goes.
- The integration event `MemberRegistered` names the member who registered the newcomer, `registeredBy`: the administrator, or the founder themselves. The field is never empty. The payload changed, so the contract becomes `MemberRegistered.v2`.
- `MemberRegistered.v1` stays readable while an outbox or a failure queue may hold it. A renamed field is listed in the API's `FORMER_FIELDS` (`EventTypes`), by source and former detail-type. The codec reads the former name as the current one: `administratorId` as `registeredBy`.
- One policy, `CollectTheMemberProfilePolicy`, collects every member's profile from `MemberRegistered`. `CollectTheFounderProfilePolicy`, `CollectTheFounderProfile` and the subscription `personal-data-collect-founder-profile` go.
- `CollectTheMemberProfile` does nothing when the profile already exists. It reads the state again, as messaging.md allows a reaction to stay idempotent.

## Consequences

- The event storming shows *Register the founder* leading to *Member registered*, and one policy on PersonalData's wall.
- An account opened before keeps its founder's profile. No event is published again for it. A founder whose profile the former policy collected, and whose `MemberRegistered` comes after the deployment, keeps the profile they filled in.
- An `AccountOpened` that waits in `personal-data-collect-founder-profile`'s queue when the subscription goes is lost. Its founder's profile then exists only if the founder's `MemberRegistered` comes after the deployment. Accounts are opened from the console: deploy when no account is being opened.
- `AccountOpened` is still published, though no other context listens to it any longer.

## Alternatives considered

The maintainer weighed an optional registering member in `MemberRegistered`, empty for the founder. `CollectTheMemberProfile` needs a member as the gesture's author, and the founder acts for their account, so the maintainer chose the founder themselves and no optional field.

## Revisit when

A member opens their own account from the SPA, or a reader of `MemberRegistered` needs to tell the founder from a registered colleague.
