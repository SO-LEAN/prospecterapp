# 0230. The event storming folds into the actor the ports that only identify it

- Date: 2026-11-28
- Type: architecture
- Status: Accepted
- Supersedes: for "A step is a cluster of post-its that touch: the actors, the command, its aggregate, its event, and the external systems it asks", [0216](0216-the-event-storming-wall-reads-row-by-row-left-to-right.md), whose rule now leaves out the ports that only identify the actor.
- Implemented by: `packages/phpstan-rules/EventStorming` (`ActorPorts`, `ActorLandings`, `ContextStorming`, `ModelDocument`, `Sticky`, `Elsewhere`), `apps/front/event-storming` (`model.ts`, `wall.ts`, `story.ts`, `overview.ts`), `docs/architecture/event-storming.md`, the walls

## Context

Some ports only find who acts: the member, their account, their right. Booking's Hosts sat under 7 of its 9 commands, Campaigns' Campaigners under 11, Personal data's Readers under 12, Prospecting's Prospectors under 7 commands and 20 views. Connectors' Account members and Member first names, which its `Members` service joins (ADR 0223), sat under 18 of its 20 commands. They hid the ports that tell something about a use case, such as Book slot's Connected calendars and Host agendas.

## Decision

- **Which ports.** A list in the generator, `ActorPorts`, names them: Hosts, Campaigners, Account members, Member first names, Readers and Prospectors. A test fails when a name on the list is no longer a port of the core (`X/Domain/Port`).
- **On the wall.** No step carries such a port, and it has no post-it. Each actor post-it of a use case that asks it carries an "Identified by" pictogram, which leads to the published service that answers the port. When no published service is seen answering, it names the contexts that do. The actor's card has an "Identified by" row: each port, the context that answers it, and the use cases of the wall that ask it.
- **The links that led to the port.** The model keeps the port and its links, so the overview still draws the arrow to the context that answers it. Each link that led to the port's post-it now leads to an actor: the "Read by" pictogram of the published service, and the port's link in the overview's table. That actor is the one, other than the member's AI, that sends the first use case asking the port, in the model's link order. The link opens that actor's first post-it on the wall. The pictogram's hover still names the port.
- The maintainer chose this option for the port's card and for these links.

## Consequences

- A step shows only the ports that tell something about its use case.
- The search no longer finds such a port by its name.
- The actor a link lands on is not always the most natural one. Prospecting's Prospectors leads to the personal data manager, not to the member, because the link order puts that role first.
- A step that no actor sends (a policy's or the daily schedule's) no longer shows these ports, and nothing on the wall names them there.
- A new port that only identifies the actor stays under its steps until someone adds it to the list.

## Alternatives considered

- For the way the generator knows such a port: a marker interface in the shared kernel would change the core's ports, which the ticket left out, and put a concern of the documentation in the core. A naming rule fails, as the six names share no form. Deriving it from the adapter, one that takes Accounts' members service, fails too: Taggers, Source accounts and Host presentations take that service and tell something about their use case, and Member first names takes PersonalData's.
- For the port's card: keeping one post-it per port and per wall, outside the steps, would have kept its card and the search, at the cost of a new place on the wall. The maintainer chose the actor's card.

## Revisit when

A port that only identifies the actor is found under a step, or a link that lands on an actor misleads its reader.
