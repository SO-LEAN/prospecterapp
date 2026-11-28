# 0231. A domain event names a member only when a member did it

- Date: 2026-11-29
- Type: architecture
- Status: Accepted
- Supersedes: for the member that every event carried, [0043](0043-a-domain-event-per-intention-and-an-activity-journal.md)
- Implemented by: `packages/core/src/SharedKernel/Domain/Event/DomainEvent.php`, the events that the reactions, the schedule and the operations record (`CampaignErased`, `RecipientForgotten`, `AppointmentForgotten`, `CalendarEntryCreated`…), `docs/architecture/core.md`, `docs/architecture/tests.md`, `packages/core/features/enregistrer-les-evenements-de-*.feature`

## Context

[ADR 0228](0228-the-event-storming-shows-the-aggregates-a-factory-creates-or-a-repository-removes.md) made a creation by a named constructor and a removal into intentions that record their event. Some of them have no member behind them: a reaction to another context's facts (`ProcessRecipientOfCampaignExchange`, `ForgetTagsOfUnprospectedOrganization`), or the operations erasing a campaign (`app:campaign:erase`). A `DomainEvent` required a member, so such an event would have had to borrow one, the aggregate's author or holder, as `LocatedAgain` and `VideoCallLinkReceived` already do. `OrganizationFactsChanged` names no member, and a `Tagging` keeps none, so even borrowing fails there.

## Decision

- A `DomainEvent`'s `by` is optional. An event names the member who did it only when a member really acted. A reaction of the system, a schedule or the operations leave it empty. They never borrow the aggregate's author or holder.
- `DomainEvent` is generic in its member (`@template-covariant TBy of MemberId|null = MemberId`). An event that a member always causes declares nothing and reads its `by` as a `MemberId`. An event that no member may cause declares `@extends DomainEvent<null>`, or `<MemberId|null>` when it depends on the gesture. So PHPStan refuses a policy that reads the member of an event without one.
- The messages' codec carries an empty member as `null`, as it carries any optional field: the envelope does not change.
- The scenarios check that each intention records its event through the events its gesture publishes (`docs/architecture/tests.md`). Nothing else observes an event that no context reads yet.

## Consequences

- A reaction that needs the member who acted can rely only on an event that names one.
- `LocatedAgain`, `VideoCallLinkReceived` and the erasure of a contact left unattached still borrow a member. They are left as they are, and may follow this rule when their code is touched.

## Alternatives considered

The maintainer weighed two other ways to give these events a member: a member added to `OrganizationFactsChanged`, or a `Tagging` that keeps the member who created it. Both would name a member who did nothing at that moment, so the maintainer chose an optional member.

## Revisit when

A reader of the events needs to know who caused a change that no member made, for an audit for instance (ADR 0096).
