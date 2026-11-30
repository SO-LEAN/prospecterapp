# 0242. A calendar entry records each step of its push, and a refusal carries its reason

- Date: 2026-11-30
- Type: architecture
- Status: Accepted
- Implemented by: `packages/core/src/Connectors/Domain/Model/CalendarEntry.php`, `packages/core/src/Connectors/Domain/Event/{CalendarEntryCreated,ExchangePushed,PushRefused,PushPostponed,CalendarEntryForgotten}.php`, `packages/core/src/Connectors/Application/Calendar/CalendarPusher.php`, `apps/api/src/Shared/Messaging/DomainEventTypes.php`, `packages/core/features/enregistrer-les-evenements-de-connectors.feature`, `docs/architecture/core.md`, `docs/architecture/messaging.md`, `docs/domain/connectors.md`

## Context

A calendar entry keeps its exchange's push state: synced, failed with the provider's reason, or pending until the connection is reconnected (ADR 0133). That record said nothing about events. The wall that ADR 0216 draws showed the gap: *Push exchange*, *Push upcoming exchanges* and *Retry push* changed the entry under a "No event recorded" hotspot. The entry now records each step of the push, and the pusher publishes the events. `PushRefused` still dropped the reason that the entry keeps.

core.md said that an event carries identities only, apart from the file that a reaction must remove. The code already had unwritten exceptions: `ExchangeErased::$withItsOrganization` (ADR 0155) and `VideoCallLinkCreated::$link`.

## Decision

- A calendar entry records each step of its push. Its creation records `CalendarEntryCreated`. A push that reaches the calendar records `ExchangePushed`. A push that the provider refuses for good records `PushRefused`. A push that reaches nothing records `PushPostponed`. Forgetting the entry records `CalendarEntryForgotten`. They are Connectors' domain events: no other context reads them yet.
- `PushRefused` carries the reason that the entry keeps (`calendarRefusedThePush`), a code and never personal data. `ExchangePushed` and `PushPostponed` carry nothing more, because the state they set has no reason. A domain event may carry such a code of the state that its intention sets (core.md).
- `PushRefused` is written as `.v2`. `.v1` is still read while an outbox or a failure queue on an instance may hold it (messaging.md). It is read back without a reason: the event's reason is `?string`, null only for a `.v1`. `ExchangeErased` reads its contact and campaign the same way (ADR 0152).

## Consequences

- The wall leads each push command to the entry's events, and the hotspot is gone.
- A reader of `PushRefused` must accept a null reason until no `.v1` is left on any instance.

## Alternatives considered

- A record saying that a sync state records nothing, with the hotspot removed from the wall. The ticket offered it. The maintainer chose the events, with the reason.
- A default reason, `calendarRefusedThePush`, for a `.v1` read back. It is true for every `.v1`, since that was the only reason. But the event would then repeat a code that the pusher owns, and the two could drift apart.

## Revisit when

A context reacts to a push's events, or the provider gives more than one reason for a refusal.
