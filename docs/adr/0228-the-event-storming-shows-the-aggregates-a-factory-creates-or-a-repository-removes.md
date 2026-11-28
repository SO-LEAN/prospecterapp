# 0228. The event storming shows the aggregates a factory creates or a repository removes

- Date: 2026-11-28
- Type: architecture
- Status: Accepted
- Implemented by: `packages/phpstan-rules/EventStorming` (`CallsCollector`, `EventStormingFactsRule`, `Call`, `Facts`, `Reached`, `ClassName`, `ContextStorming`), `apps/front/event-storming` (`wall.ts`, `lettering.ts`, `story.ts`, `model.ts`), `docs/architecture/event-storming.md`, `docs/architecture/core.md`, the walls

## Context

[ADR 0216](0216-the-event-storming-wall-reads-row-by-row-left-to-right.md) links an aggregate to a command through an intention that records an event, or through a public method that returns nothing and writes a property. Two kinds of change escaped it, so their steps showed no aggregate and no "No event recorded":

- A named constructor whose result the use case saves, without an event: `Member::register()` (Register the founder), `Person::collect()` (Collect the founder profile, Collect the member profile).
- A removal through the repository: `campaigns->remove()` (Erase campaign), `appointments->remove()` (Forget appointment of erased exchange), `taggings->remove()` (the two Forget tags… steps).

[ADR 0043](0043-a-domain-event-per-intention-and-an-activity-journal.md) already says that a named constructor used by a use case records its creation. The maintainer extended that rule to removals: you may want to react to a creation or to a removal. This record completes both.

## Decision

- A creation by a named constructor and a removal are intentions, like the intention methods. ADR 0043's rule covers them: each one records its event in the past tense, which carries the moment of the command (`at:`, from `executedAt`). A removal goes through an intention that records its event before the repository's `remove()` (`Exchange::erase()`, `Person::forget()`).
- The wall shows each named constructor that the use case saves as a link to its aggregate, through that constructor ("Calendar entry · of()"). It shows it even when an intention of the same use case already changes that aggregate. A named constructor is a call on a class of `Domain/Model` whose result is of that class. The use case saves it when it hands that class to a `save()` of its context's repositories: no repository saves a value object.
- The wall shows each `remove()` of the context's repositories as a link to the class it takes, through no method ("Campaign · removed"). A removal that follows an intention of the same use case on that aggregate is told by that intention and is not shown separately.
- Either one gets "No event recorded" when it records no event: a real hotspot, which the follow-up ticket closes by adding the events.
- To read them, the analysis keeps, for each call, the classes of its result and of its arguments.

## Consequences

- New hotspots stand on the walls of Accounts, Booking, Campaigns, Connectors and Personal data. Every Booking page command sets its page up (`BookingPage::setUpFor()`) before it changes it.
- A step may show the same aggregate twice, through its named constructor and through an intention. The hotspot of a change without event now stands right of its aggregate, clear of the events of its step.
- The analysis follows no data flow. A named constructor counts as saved when the use case saves its class anywhere, even another object of that class.

## Alternatives considered

- The architect asked whether the exception for removals should cover named constructors too. That would show each aggregate once per step, and hide a creation without event when an intention of the same use case records one. The maintainer chose to show every saved named constructor: its missing event is a real gap.
- An explicit flag on each link for a removal, instead of a link without a method. It changes every link of every model and the front's types for one case.

## Revisit when

A removal or a creation goes through something other than a repository's `remove()` or `save()`, or a link without a method comes to mean something else.
