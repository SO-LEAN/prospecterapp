# 0229. The event storming draws no translator: its two events become one published post-it

- Date: 2026-11-28
- Type: architecture
- Status: Accepted
- Implemented by: `packages/phpstan-rules/EventStorming/ContextStorming.php` (`stickTheTranslations`), `packages/phpstan-rules/EventStorming/Board.php` (`translate`), `apps/front/event-storming/wall.ts` (`hearersOf`, `isACopy`, `ROWS_UNDER_A_HOTSPOT`), `docs/architecture/event-storming.md` ("Event" and "Policy" rows)

## Context

In ADR 0203, a policy turns an event into a command. ADR 0203 also leaves the translators (`Publish…Handler`) as the only event handlers. A translator turns no event into a command: it restates a domain event in the published language. The wall still drew every `EventHandler` as a policy. So 12 lilac post-its stood between a domain event and the integration event it publishes. Each one added a step and an arrow that told no business fact.

## Decision

- A translator is no post-it. The integration event it publishes takes the place of the domain event it hears. That post-it is the integration event's: its class, its `published:X` slug, its label and its `PUBLISHED` stamp. So the other walls' links and the overview do not change.
- Every arrow into the domain event and out of it moves to the published event: the aggregate that records it, and a policy of the same context that hears it. An arrow into it leads there for sure only when the translator publishes for sure.
- A translator that hears an abstract event (`PersonEvent`, `ExchangeEvent`, `OrganizationEvent`) leaves its facts event with no arrow into it, as the abstract event had none. In the code, every child of the abstract event leads to it. The wall does not draw that inheritance.
- A published event now stands under each aggregate that records it, in every step. The other contexts' policies that hear it stand beside its first copy only, as this wall's policies already wait for an event's first copy (ADR 0216). Each copy keeps its pictograms to them. Drawn beside every copy, they covered one another and the lanes' arrows.
- The row after a "No event recorded" hotspot stands a quarter row lower. Otherwise the hotspot covers the stamp of a published event under it.

## Consequences

- The walls lose 12 policies and their domain events. Booking's lanes no longer hear each other and follow the modules' order.
- The domain event's class is no longer on the wall. The card and the search name the integration event's class only.
- A published event an aggregate records in several steps shows who hears it once.

## Alternatives considered

- Keeping the domain event's post-it and stamping it. The ticket's title said so, but the other walls' links, the subscriptions' arrows and the overview name the integration event's slug: they would all have changed. The developer chose the integration event's post-it, and the architect agreed.

## Revisit when

A translator does more than restate one event in the published language, or a published event's hearers need to stand beside each copy.
