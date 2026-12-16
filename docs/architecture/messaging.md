# Messaging between the contexts

This document states the rules in force. The decision records (`docs/adr`) explain why: read them only for that, or before changing a rule (ADR 0090).

This document describes how a member's gesture reaches the other aggregates and the other contexts. Each command runs in one transaction and writes its events with it in an outbox. The outbox is relayed to an EventBridge bus, which hands the events to a worker. The worker runs each reaction in its own transaction. This document gives the whole picture. The detailed rules live with their subjects:

- the event format, the subscriptions and the worker: [contexts.md](contexts.md);
- the unit of work, the outbox, the inbox and the Reporting table: [persistence.md](persistence.md);
- the API wiring: [api.md](api.md);
- the AWS resources: [infra.md](infra.md);
- the local emulation: [local-stack.md](local-stack.md) and [local-vs-aws.md](local-vs-aws.md).

## In short

1. **One transaction per command.** A command writes its aggregate and its events' outbox in one `TransactWriteItems`, or writes nothing (ADR 0095, 0098).
2. **Every reaction runs after the command.** It runs in the worker, in its own transaction, whether it stays inside a context or goes between contexts. A reaction that changes several aggregates sends one command per aggregate, each in its own transaction (ADR 0243). The command answers as soon as its own transaction is written, and never knows who reacts (ADR 0101).
3. **Nothing is lost once written.** The stream, the relay, EventBridge and Lambda retry a bounded number of times. Whatever keeps failing waits in a failure queue for 14 days; nothing is dropped (ADR 0098, 0101).
4. **At least once, in no order.** Each reaction is idempotent: through its subscription's inbox, through a fact's revision for Reporting, or through the state it reads again (ADR 0102, 0099).
5. **A domain event never leaves its context.** It travels under a `.internal` source that only its context's subscriptions listen to. The other contexts get integration events, plain data from a `Contract` (ADR 0046, 0097).
6. **No loops.** Each event carries its depth. Beyond 5, it is refused (ADR 0097).
7. **The figures are rebuilt from the state, never from stored events.** There is no event store and no archive: an event lives a week in its outbox and 14 days in a failure queue (ADR 0096, 0103).
8. **Nothing is billed while nothing happens.** There is no poller and no service billed by the hour. Lambda reads the streams, EventBridge pushes, the failure queues have no consumers, and TTL deletes the items (ADR 0098).

## The picture

```mermaid
flowchart TD
  subgraph CMD["During the command: one transaction"]
    C["Controller / console<br/>dispatches the command"] --> H["Decorators<br/>RefusalTranslating → Transactional → handler"]
    H -- "save()" --> UOW["Unit of work<br/>(DynamoUnitOfWork)"]
    H -- "publishWhatHappenedTo()" --> EV["Port Events<br/>(RoutingEvents)"]
    EV -- "domain event" --> TR["Translators on event.bus<br/>Publish…Handler → integration event, facts"]
    TR --> EV
    EV -- "every event, encoded" --> OB["CommitOutbox<br/>(OutboxDelivery)"]
    OB --> UOW
    UOW -- "outermost commit:<br/>one TransactWriteItems" --> T["Table of the context<br/>aggregate + OUTBOX#&lt;commit&gt;"]
  end
  subgraph ASYNC["After the command"]
    T -- "stream NEW_IMAGE<br/>filter: INSERT of OUTBOX#" --> RL["Lambda relay<br/>(OutboxRelay)<br/>PutEvents by 10, under 256 KB"]
    RL --> BUS["EventBridge bus<br/>…-integration"]
    BUS -- "a rule per subscription<br/>input transformer" --> WK["Lambda worker<br/>(IntegrationEventConsumer)"]
    WK -- "per command: inbox + command + its outbox<br/>one TransactWriteItems" --> T2["Table of the context<br/>of the subscription"]
    T2 -. "its own outbox:<br/>one level deeper" .-> RL
    WK -- "deterministic failure,<br/>or retries exhausted" --> FQ[("integration-failures<br/>14 days")]
    RL -- "batch failing 5 times<br/>or a day old" --> RQ[("relay-failures<br/>14 days")]
  end
  subgraph READ["Reporting and its readers"]
    WK -- "reporting-figures" --> RT["Table reporting<br/>FACTS#, FIGURES#, PROJECTION"]
    RB["app:reporting:rebuild<br/>the services List…Facts"] --> RT
    RT --> DB["GET /api/dashboard<br/>ConsultFigures"]
  end
```

During the command, nothing is written before the commit: the aggregate and the outbox are written together, or not at all. The translators are the only handlers that run within the command. They turn a domain event into what the other contexts may know (an integration event, an aggregate's facts), so that it is written in the same outbox. Everything else is asynchronous.

## A gesture, step by step

The platform's longest chain follows when a member stops prospecting an organization that has one contact and two exchanges:

```mermaid
sequenceDiagram
  autonumber
  participant SPA
  participant API as API (command)
  participant P as Table prospecting
  participant R as Relay + bus
  participant W as Worker
  participant PD as Table personal-data
  participant RP as Table reporting

  SPA->>API: DELETE /api/organizations/{id}
  API->>P: organization removed + OUTBOX# (depth 0):<br/>ProspectingStopped (.internal), ContactsLeftWithoutOrganization,<br/>OrganizationFactsChanged (terminal)
  API-->>SPA: 204, the command is over
  P->>R: stream → PutEvents
  par each subscription, its own invocation
    R->>W: prospecting-stop-keeping-exchanges
    W->>P: inbox + OUTBOX# (depth 1): an ExchangeLeftWithoutOrganization per exchange
  and
    R->>W: personal-data-forget-contacts-left-without-organization
    W->>PD: contact erased + inbox + OUTBOX# (depth 1): ContactForgotten, ContactFactsChanged
  and
    R->>W: reporting-figures (OrganizationFactsChanged)
    W->>RP: fact + ADD on the figures, in every live version
  end
  R->>W: prospecting-erase-exchange, once per exchange
  W->>P: exchange erased + inbox + OUTBOX# (depth 2): ExchangeErased, ExchangeFactsChanged
  R->>W: prospecting-discard-attachments-of-erased-exchange, reporting-figures, …
  Note over SPA: the SPA reads again the queries the reactions change<br/>once they ran (readAgainAfterTheReactions)
```

Each exchange is erased by its own reaction, so a gesture never exceeds a transaction's 100 writes, whatever the number of exchanges (ADR 0095). On AWS, a warm chain takes about 0.7 s from the API's answer to the written reaction, and about 3 s when the relay and the worker start cold (measured on dev, 2026-11-12).

## Vocabulary

| Term | Meaning |
|---|---|
| Unit of work | What a command or a reaction writes, kept in memory and sent in one `TransactWriteItems` (100 writes at most) at the outermost commit. It is the core's `UnitOfWork` port, implemented by `DynamoUnitOfWork` in the API. |
| Domain event | What happened to an aggregate, in its context's words (`ProspectingStopped`): identities, and at most the code of the state that its intention sets (core.md). It lives in its context's `Domain/Event`, never outside it. |
| Integration event | What a context promises the others (`ContactCollected`), plain data from its `Contract/Event`. |
| Facts | An integration event carrying an aggregate's snapshot and its revision rather than an intent (`OrganizationFactsChanged`). A **terminal** fact (absent, revision 0) ends the aggregate (ADR 0099). |
| Revision | A counter the repository increments at each `save()`, unknown to the aggregate. The latest snapshot has the highest. A save or a removal holds to the revision its unit of work read: an optimistic lock (ADR 0181, [persistence.md](persistence.md)). |
| Translator | A `Publish…Handler`. On the synchronous `event.bus`, within the command, it turns a domain event into an integration event or facts. |
| Policy | A reaction, as event storming means it: when an event happens, and when a condition on its data holds, a command runs. It only turns the event into the command, which the delivery sends through the command decorators (ADR 0203). When the event concerns several aggregates, it reads them through a read model port of its context, and returns one command per aggregate (ADR 0243). It runs in the worker, after the command, reached through a subscription. Every reaction is a policy. |
| Subscription | An entry in `apps/api/config/subscriptions.json`, named `<context>-<intent>`. It lists its sources, its events, its policy and its inbox. On AWS, it is a bus rule. |
| Outbox | The `OUTBOX#<commit>` item in the emitting context's table, one per commit, holding all its events. The table deletes it a week later (TTL). |
| Relay | The function that reads the publishing tables' streams and publishes the outboxes on the bus. |
| Worker | The function that runs the reactions, one invocation per event and subscription, one transaction per command. |
| Inbox | The `INBOX#<subscription>` / `<eventId>` item, or `<eventId>#<aggregateId>` for a command per aggregate, written with the command's effects: an event is applied once per subscription and aggregate. |
| Delivery | `INTEGRATION_EVENTS_DELIVERY`: `outbox` (local stack, instances) or `sync` (tests). |
| Correlation, cause, depth | In each event's envelope: the command it comes from, the event it reacts to, and how many reactions away from the command it is. |

## The envelope

Every event, domain or integration, travels as an EventBridge event:

```json
{
  "source": "prospecter.personal-data",
  "detail-type": "ContactCollected.v1",
  "detail": {
    "eventId": "0196…",
    "occurredAt": "2026-11-12T16:43:54.700000Z",
    "correlationId": "0196…",
    "causationId": null,
    "depth": 0,
    "payload": { "personId": "…", "accountId": "…", "organizationIds": ["…"] }
  }
}
```

- `source`: `prospecter.<context>` for an integration event, `prospecter.<context>.internal` for a domain event. It tells apart a domain event and an integration event with the same name (`AccountOpened`).
- `detail-type`: the class's short name, in English and in the past tense (ADR 0190), and its contract version. A payload change bumps the version once an outbox or a failure queue may hold the former shape. On the instances, that is now always the case. `ExchangeFactsChanged.v2` carries the exchange's status. `.v3` carries its contact and its campaign (ADR 0145). `.v4` carries whether an erased exchange went with its organization (ADR 0155). `.v1` to `.v3` are still read (`FORMER_TYPES`).
- One `EventCodec` encodes both kinds, with the classes listed in `DomainEventTypes` and `IntegrationEventTypes`. `EventCodecTest` fails for a class missing from them.

## The subscriptions

| Subscription | Listens to | Inbox | Effect |
|---|---|---|---|
| `accounts-register-the-founder` | `AccountOpened` (.internal) | yes | the founder becomes a member |
| `accounts-discard-removed-logo` | `AccountLogoRemoved` (.internal) | no | the file leaves the storage |
| `personal-data-collect-member-profile` | `MemberRegistered` (.v1, .v2) | yes | a member's empty profile, the founder's included (ADR 0239) |
| `personal-data-forget-contacts-left-without-organization` | `ContactsLeftWithoutOrganization` | yes | each contact no organization names is erased, one command per contact (ADR 0243) |
| `prospecting-attach-collected-contact` | `ContactCollected` | yes | the contact is attached to its organizations, one command per organization (ADR 0243) |
| `prospecting-detach-forgotten-contact` | `ContactForgotten` | yes | the contact is detached from each organization that names it, one command per organization (ADR 0243) |
| `prospecting-keep-exchanges-of-forgotten-contact` | `ContactForgotten` | yes | its exchanges are kept, to be redacted, one command per exchange (ADR 0243) |
| `prospecting-forget-fingerprints-of-forgotten-contact` | `ContactForgotten` | yes | its exchanges' fingerprints are forgotten (ADR 0166) |
| `personal-data-identify-booker` | `SlotBooked` (Booking) | yes | the booker is identified: the contact who has their e-mail, or a new contact to attach, collected for the host from what they typed (ADR 0164, 0199) |
| `prospecting-plan-booked-appointment` | `BookerIdentified` (PersonalData) | yes | the host's exchange with the booker is planned. The booker met is to be attached when nobody holds them, or handed over to the host when another member does (ADR 0164) |
| `prospecting-keep-created-video-call-link` | `VideoCallLinkCreated` (Connectors) | yes | the link Google created is kept on the video call still asking for one, which is pushed again (ADR 0137) |
| `prospecting-detach-from-holding-no-longer-prospected` | `ProspectingStopped` (.internal) | yes | the organization's subsidiaries leave it, one command per subsidiary (ADR 0243) |
| `prospecting-stop-keeping-exchanges` | `ProspectingStopped` (.internal) | yes | the organization stops keeping its exchanges, one command per exchange (ADR 0243). Each exchange no organization keeps any more publishes `ExchangeLeftWithoutOrganization` |
| `prospecting-erase-exchange` | `ExchangeLeftWithoutOrganization` (.internal) | yes | the exchange is erased |
| `prospecting-forget-erased-campaign` | `CampaignErased` (Campaigns) | yes | one `ExchangeCampaignErased` per exchange logged for the campaign (ADR 0235) |
| `prospecting-forget-campaign-of-exchange` | `ExchangeCampaignErased` (.internal) | yes | the exchange forgets the campaign and stays in its timelines (ADR 0235) |
| `prospecting-discard-removed-logo` | `LogoRemoved` (.internal) | no | the file leaves the storage |
| `prospecting-keep-imported-attachment` | `AttachmentImported` (.internal) | no | the upload of an imported e-mail's file is kept once its exchange is written. An upload already kept needs nothing (ADR 0182) |
| `prospecting-discard-removed-attachment` | `AttachmentRemoved` (.internal) | no | the file leaves the storage |
| `personal-data-discard-removed-picture` | `PersonPictureRemoved` (.internal) | no | a forgotten contact's picture leaves the storage |
| `personal-data-forget-contact-left-unattached` | `UnattachedContactErased`, `ContactLeftUnattached` (.v1) | yes | the person of a contact nobody attached in time is forgotten by their holder (ADR 0146) |
| `prospecting-erase-exchanges-of-contact-left-unattached` | `UnattachedContactErased`, `ContactLeftUnattached` (.internal, .v1) | yes | the exchanges kept for no organization go with that contact (ADR 0146), one command per exchange (ADR 0243) |
| `prospecting-discard-attachments-of-erased-exchange` | `ExchangeErased` (.internal, .v1 to .v4) | no | its files leave the storage |
| `prospecting-track-follow-up` | `ProspectingStarted`, `ProspectingStopped`, the changes to an exchange and to a to-do: noted, planned, done, missed, cancelled, moved, corrected, kept, no longer kept, erased (.internal) | no | the follow-up of each organization concerned is recomputed, one command per organization (ADR 0103). An organization no longer prospected loses it |
| `prospecting-track-contact-follow-up` | the changes to an exchange that can change its contact's last exchange held or status: noted, planned, done, missed, corrected, erased (.internal) | no | the follow-up of the exchange's contact is recomputed, and its new status published. An exchange with an organization itself concerns no contact (ADR 0103) |
| `prospecting-track-won-opportunity` | `OpportunityFactsChanged` (.v2, .v3) | no | the follow-up of the organization the opportunity deals with is recomputed: it keeps the opportunity open with its interlocutor, won or lost, and forgets it once erased. The follow-up keeps the closed and erased ones, so an opening delivered after them changes nothing (ADR 0103, 0263) |
| `reporting-figures` | `OrganizationFactsChanged`, `ExchangeFactsChanged`, `ContactFactsChanged`, `OpportunityFactsChanged` | no | Reporting's facts and figures, one command per kind of fact (`RecordFactsPolicy`) |
| `connectors-unname-forgotten-contact` | `ContactForgotten` | yes | the events of the exchanges done or missed with the contact are pushed again without their name (ADR 0127) |
| `connectors-push-upcoming-exchanges` | `Connected`, `Reconnected`, `CalendarRecreated` (.internal) | yes | the exchanges the member still has planned are pushed into their « Prospecter » calendar at Google, the 40 soonest (ADR 0133) |
| `campaigns-forget-tags-of-unprospected-organization` | `OrganizationFactsChanged`, terminal ones only (`payload`) | no | the tags of an organization no longer prospected are forgotten (ADR 0138) |
| `campaigns-forget-tags-of-forgotten-contact` | `ContactForgotten` | no | the forgotten contact's tags are forgotten (ADR 0138) |
| `campaigns-forget-recipient-of-forgotten-contact` | `ContactForgotten` | no | the forgotten contact leaves the recipients of the frozen campaigns that keep it, one command per campaign (ADR 0243). A started campaign keeps it as an erased recipient, without its name |
| `campaigns-process-recipient` | `ExchangeFactsChanged` (.v3, .v4), only for an exchange that is present, done or missed (`payload`) | no | the recipient of the campaign the exchange was logged in is processed, done or missed. The campaign ends once nobody is left to handle. Nothing happens for an exchange outside any campaign, or for a recipient already handled (ADR 0145) |
| `campaigns-reopen-recipient` | `ExchangeFactsChanged` (.v3, .v4), only for an absent exchange (`payload`) | no | the recipient processed by the exchange a member erased is to be handled again. An ended campaign starts again, and a stopped one stays stopped. Nothing happens for an exchange outside any campaign, an erased campaign, a recipient processed by another exchange (ADR 0152), or an exchange gone with its organization (ADR 0155) |
| `booking-forget-appointment-of-erased-exchange` | `ExchangeFactsChanged` (.v4), only for an absent exchange (`payload`) | no | the appointment the exchange was booked as is forgotten: its slot is free again and its booker has no upcoming appointment. Nothing happens for an exchange that did not come from a booking (ADR 0171) |
| `campaigns-record-facts` | `OrganizationFactsChanged` (.v2, .v3), `ContactFactsChanged` (.v2) | no | the facts the contacts' tags derive from, one command per kind of fact (`RecordFactsPolicy`): the contacts an organization names, how a contact can be reached (ADR 0141) |
| `campaigns-record-prospecting-status` | `OrganizationStatusChanged` (.v1), `ContactStatusChanged` (.v1) | no | the holder's current status, read again from Prospecting and kept for the tag of its status (`RecordProspectingStatusPolicy`, ADR 0138) |
| `connectors-push-exchange` | `ExchangeFactsChanged` (.v2, .v3, .v4), only for an exchange that is planned, cancelled or erased (`payload`) | yes | the exchange is read again from Prospecting, then pushed into or withdrawn from its holder's « Prospecter » calendar at Google (ADR 0127) |

A subscription goes without an inbox when applying its event twice changes nothing: a file removed again is absent, a fact with a known revision is ignored, a tagging forgotten again is not there. Two subscriptions to one event are two rules, two invocations and two inboxes: one never replays or hides the other. `ReactionsAreSubscribedTest` keeps the list and the code in step: every reaction is subscribed, every subscription names a known reaction and events its sources publish, and only its own context listens to a `.internal` source.

## When something fails

```mermaid
flowchart TD
  E["The worker receives an event"] --> D{"depth > 5?"}
  D -- yes --> REF["Refused: put in integration-failures<br/>(condition Refused), the invocation ends normally"]
  D -- no --> READ["The policy reads<br/>and returns its commands"]
  READ -- "the read fails" --> THROW
  READ --> RUN["For each command:<br/>inbox + command + commit"]
  RUN -- "AlreadyApplied (inbox)" --> OK["That command is skipped, nothing written"]
  RUN -- "ConditionFailed / TransactionConflict" --> RETRY["That command applied again from its reads<br/>3 times, random wait < 100 ms"]
  RUN --> NEXT{"Once every command ran:<br/>what failed?"}
  RETRY -- "still failing" --> NEXT
  NEXT -- "only UseCaseRefused, refusal at the commit,<br/>UnreadableEvent, UnknownSubscription" --> REF
  NEXT -- "any other exception<br/>(a fact missing, a service down…)" --> THROW["Thrown: Lambda retries twice<br/>(6 hours at most),<br/>the inbox skips what was applied"]
  THROW -- "still failing" --> FQ[("integration-failures, 14 days<br/>app:integration:redrive")]
  REF --> FQ
```

- **Deterministic failures are not retried**: another attempt would repeat them. They wait for a deployed fix, then `app:integration:redrive`.
- **When in doubt, a failure is retried**: a reaction missing an earlier fact (the order is not guaranteed) throws and comes back later.
- **A reaction with nothing left to do ends without throwing**: an exchange already erased, an organization gone.
- **A failing command does not stop the others** (ADR 0243). The worker runs every command of the policy, then fails with what failed: one failure as it was thrown, several together as `ReactionsFailed`. Several failures go to the failures queue only when each one is deterministic. Another attempt, or a redrive, skips the commands the inbox kept. Its policy reads the aggregates again, so an aggregate that has matched since the first attempt is handled too.
- **A policy's read that fails writes nothing**: the whole event is thrown, and Lambda retries it.
- **The relay** fails a whole batch when `PutEvents` refuses an entry. The mapping splits the batch, tries 5 times, keeps a record for a day at most, then sends the batch's metadata (not the events) to `relay-failures`. `app:outbox:republish --since=<moment>` republishes the outboxes that the publishing tables still keep (a week). It reads each table that `config/tables.json` declares as publishing.
- **A rule that cannot invoke the worker**: a rule that the worker throttles retries for a day, then puts the event in `integration-failures` too. A rule without its permission puts it there at once. That message holds the input the rule's target made of the event, the worker's invocation, without Lambda's envelope. Its attributes name the rule (`RULE_ARN`) and the error (`ERROR_CODE`, `ERROR_MESSAGE`). Lambda keeps an invocation beyond the worker's reserved concurrency and retries it within an event's 6 hours (ADR 0131). Locally, the rules' invocations wait in a queue until the worker has room ([local-stack.md](local-stack.md)).
- On AWS, an alarm watches each failure queue (ADR 0178). When a message is visible there within 5 minutes, the alarm e-mails the instance's addresses (`alert_emails`). The alarm's description holds the recovery command. When the queue becomes empty again, the alarm e-mails them too. `app:consistency:check` measures the gap (below). Locally there is no alarm: MiniStack does not evaluate alarms ([local-vs-aws.md](local-vs-aws.md)).

## Sync and outbox

| | `sync` | `outbox` |
|---|---|---|
| Where | the core's scenarios, the API's tests (`.env.test`) | the local stack (`apps/api/.env`), the instances (ADR 0108), the worker always |
| Reactions | in the request, once the command is written, encoded and decoded through JSON, each command in its own unit | in the worker, after the commit, each command in its own unit |
| A refusing reaction | is logged; the gesture succeeds | the gesture succeeds; the event ends up in `integration-failures` |
| Inbox | none | per subscription, and per aggregate for a command per aggregate |
| Limit | each command of a reaction has its own 100 writes | each command of a reaction has its own 100 writes |
| Delay | none: what the answer shows is complete | about a second |

The core's scenarios reproduce the asynchronous order without a bus. `SynchronousEvents` delivers to the translators within the command, then to each reaction once the command succeeded, each command of a policy in its own unit. A failure is kept (`failuresOf()`) rather than refusing the gesture, and the policy's other commands still run (ADR 0101, 0243, [tests.md](tests.md)). The API's tests keep `sync`, so that a figure or an attachment is right as soon as the response arrives. Their `SynchronousDelivery` runs the reactions the same way: after the command is written, each command in its own unit. It logs a failure rather than refusing the gesture, and the reaction's other commands still run (ADR 0243). Only the local stack, `make e2e` and the instances see eventual consistency.

## What members see

- **A command is not slower**: it stops at its commit, and no reaction runs in the request.
- **What follows from a gesture arrives about a second later**: a collected contact appears on its organization, the exchanges of an organization no longer prospected disappear, a dashboard figure moves. The SPA reads again the queries a gesture's reactions change, at once and once they ran (`readAgainAfterTheReactions`, `shared/api/reactions.ts`, [front.md](front.md)). The e2e journeys rely on Playwright's retried assertions, never on a fixed pause.
- **A member who signs in right after their registration** may find their profile not yet collected. The SPA shows « Votre profil est en cours de préparation… », reads it again with a growing delay, and after a minute shows « Réessayez plus tard »; then « Complétez votre profil » (ADR 0100).
- **A reaction's refusal no longer refuses the gesture**: it is logged with its `reason`, kept in the failures, and shown by `app:consistency:check`.

## Operations

Every command runs locally with `make console CMD="…"`. On an instance, it runs with `INSTANCE=<instance>` from the command line, with the instance's AWS profile, outside a function's 15-minute limit. It is refused while the local code lags behind the instance (ADR 0107).

| Command | What for |
|---|---|
| `app:consistency:check [--account=<id>]` | Read only. Checks the five figures recounted from the tables against Reporting, the effects of the reactions between the contexts, the facts the contacts' tags derive from against the Prospecting and PersonalData tables, the keys listing the accounts and the exchanges, and the failure queues. Lists each discrepancy and the command that corrects it. Fails when there is one (ADR 0105). |
| `app:integration:redrive` | Reads every `integration-failures` message waiting when it starts. Then it invokes the worker again with each message's `requestPayload`, and deletes the message. An event that the worker refuses again comes back under a new message, which waits for the next redrive. A message from a rule has no `requestPayload`: its body is the invocation, which the command gives the worker as it is, and the command prints the rule's error. A message in neither form stays in the queue. So does a message whose event the worker cannot read, such as an event without its detail-type: the worker would only refuse it again. The command prints why, and does not count it as given. Safe: inbox and depth. |
| `app:outbox:republish --since=<moment>` | Republishes each commit's outbox since the given moment (a week at most), from every table that `config/tables.json` declares as publishing. Safe: the reactions are idempotent. |
| `app:reporting:rebuild` | Counts every account again in a new version, then activates it: about five minutes of waiting for the recordings in flight (ADR 0103, 0104, 0106, 0182). The demonstration's load counts its own figures without this wait (ADR 0209). |
| `app:keys:rebuild` | Writes again the keys the tables derive from the aggregates, among them those listing the accounts and the exchanges that the rebuild reads. Run it before `app:reporting:rebuild` on an instance holding older items. |
| `app:organizations:locate-again` | Geocodes again the address of the organizations located before their municipality was kept, each through its own command, so that their facts carry it (ADR 0142). Run it once on an instance, after `OrganizationFactsChanged.v3` is deployed, before `app:tags:rebuild`. Run again, it finds only the organizations whose address the geocoder no longer finds. |
| `app:campaign:erase <account> <id>` | Erases an account's campaign whatever its status: cleaning up a test, or a person's request. The application never deletes a started campaign. Campaigns publishes the erasure, and the exchanges logged for the campaign forget it (ADR 0235). |
| `app:tags:rebuild [--account=<id>]` | Records again the facts the contacts' tags derive from, as Prospecting and PersonalData provide them. Follows the worker's sequence, except that it also replaces a fact kept at the same revision. Uses no version and no wait (ADR 0141, 0184). Run it once Campaigns derives them on an instance, then whenever the check finds them out of date. |

| Symptom | Fix |
|---|---|
| A figure differs from the tables | `app:reporting:rebuild` |
| An organization's contacts or locality, or a contact's reach, missing or out of date in Campaigns | `app:tags:rebuild --account=<id>` |
| An account or an exchange missing from its list | `app:keys:rebuild`, then `app:reporting:rebuild` |
| A missed reaction, its event in `integration-failures` | fix the cause if it was refused, deploy, `app:integration:redrive` |
| A missed reaction, nothing in the failures | `app:outbox:republish --since=<moment of the gesture>` |
| A message in `relay-failures` | `app:outbox:republish --since=<moment of the batch>` |

Every relay and worker log carries a gesture's correlation. On AWS, the logs are in CloudWatch, where their `messaging` channel is written at info level (ADR 0167). Locally, they are in `apps/api/var/log/dev.log`. The correlation lets you follow a chain from the command to its last reaction.

## Adding an event or a reaction

1. **A domain event**: the intent method records it. It lives in its context's `Domain/Event` and is listed in `DomainEventTypes`.
2. **What another context must know**: an integration event in `Contract/Event` (plain data, importing nothing), its translator `Application/Publish…/Publish…Handler` (or in a module, `Application/<Module>/Publish…/Publish…Handler`), its entry in `IntegrationEventTypes`, and its scenario in the context. Some integration events carry personal data that no domain event may carry (an imported e-mail's text, `EmailExchanged`). The use case that its policy sends publishes such an event itself, in its own outbox (ADR 0154, 0203).
3. **A reaction**: a policy of the reacting context, `Application/Policy/<Intent>Policy`, tested alone. It translates the event into the command of its context's intent, as the member who acted. When the event concerns several aggregates, the policy reads them through a `…Retriever` of its context and returns one command per aggregate, keyed by the aggregate's identity (ADR 0243). The command's use case calls the intent method on one aggregate. It is idempotent (its inbox, a revision, or the state read again), does nothing when its object is gone, and throws when an earlier fact is missing (ADR 0203).
4. **Its subscription** in `apps/api/config/subscriptions.json`, `<context>-<intent>`, naming its `policy`, with `"inbox": true` unless applying it twice is harmless. Locally, `make db` or `deploy.sh relay` creates its rule. On AWS, the next apply does.
5. **A change to an existing payload**: a new `detail-type` version goes in `TYPES`. The former one moves to `FORMER_TYPES` and is still read while outboxes or failures may hold it. A parameter added since then is read as its default, or null without one (ADR 0155). A renamed parameter is listed in `FORMER_FIELDS`, by source and former detail-type, and read under its current name (ADR 0239). The subscriptions listen to both versions. A renamed event follows the same path: its new name starts at `.v1` in `TYPES`, and its former name stays in `FORMER_TYPES`, read as the renamed class. A change to what Reporting counts is followed by `app:reporting:rebuild` on each instance once deployed.
6. **A chain**: check that its depth stays well under 5. A reaction that publishes what triggers it again would be stopped there, and refused.

## Limits and debt

- A reaction's command writes 100 items at most, its inbox and outbox included. So a reaction on a set sends one command per element (ADR 0243), or publishes one event per element (`ExchangeLeftWithoutOrganization`). An organization fact naming close to a hundred contacts more, or fewer, than the fact it replaces writes as many Campaigns links (ADR 0141). Its recording is then refused and kept in the failures, and `app:tags:rebuild` stops at it.
- A query on an index within a unit of work sees the table as it was before the commit. Only reads by key and partition queries see what the unit is about to write ([persistence.md](persistence.md#the-unit-of-work)).
- Whatever is not DynamoDB is outside the transaction: a file sent to the storage by a use case whose unit is then discarded stays there, unused. Files are removed only by reactions, after the state.
- Former event versions still read:
  - `ExchangeFactsChanged.v1` is still read, and listened to by `reporting-figures`, until no outbox or failure queue on an instance holds it (14 days after `.v2` is deployed, with the queues empty).
  - `OrganizationFactsChanged.v1` and `ContactFactsChanged.v1` are still read too, by `reporting-figures` and `campaigns-forget-tags-of-unprospected-organization`. Campaigns records neither, so `app:tags:rebuild` runs on each instance once their `.v2` is deployed (ADR 0141).
  - `OrganizationFactsChanged.v2` is still read too. Campaigns records it without the municipality, so `app:organizations:locate-again` then `app:tags:rebuild` run on each instance once `.v3` is deployed (ADR 0142).
  - `ExchangeFactsChanged.v2` is still read too, and listened to by `reporting-figures` and `connectors-push-exchange`. A campaign's exchange is published as `.v3` from the start, so nothing needs rebuilding (ADR 0145).
  - `ExchangeErased.v1` is still read too, and listened to by `prospecting-discard-attachments-of-erased-exchange`. `.v2` names the exchange's contact and campaign, which its terminal fact then names (ADR 0152).
  - `ExchangeErased.v2` and `ExchangeFactsChanged.v3` are still read too, as an erasure by a member. `.v3` and `.v4` say whether the exchange went with its organization, so nothing needs rebuilding (ADR 0155).
  - `EmailExchanged.v1` is still read too, and listened to by `prospecting-note-imported-email`. `.v2` gives the message's id in the mailbox that imported it. An exchange imported from `.v1` has none, so nothing needs rebuilding (ADR 0174).
  - `ContactLeftUnattached.v1` is still read too, as `UnattachedContactErased`, its new name. Both subscriptions to the erasure listen to it until no outbox or failure queue on an instance holds it. Its payload did not change, so nothing needs rebuilding.
  - `EmailExchanged.v2` is still read too. `.v3` names the uploads of the e-mail's files and those left out. An exchange imported from `.v2` has none, so nothing needs rebuilding (ADR 0182).
  - `ExchangeErased.v3` and `ToDoErased.v1` are still read too, without the organizations that kept them. `.v4` and `.v2` name them, so that their follow-ups are recomputed. An erasure read from a former version recomputes none: `app:follow-ups:rebuild` runs on each instance once they are deployed.
  - `ProspectingStarted.v1` is still read too, without a holding. `.v2` names the holding the organization starts with. No subscription listens to it, so nothing needs rebuilding.
  - `MemberRegistered.v1` is still read too, and listened to by `personal-data-collect-member-profile`. Its `administratorId` is read as `registeredBy`. `.v2` names who registered the member, the founder themselves included, so nothing needs rebuilding (ADR 0239).
  - `PushRefused.v1` is still read too, without a reason. `.v2` carries the reason that the calendar entry keeps. No subscription listens to it, so nothing needs rebuilding (ADR 0242).
  - `OpportunityFactsChanged.v1` and the domain event `OpportunityErased.v1` are still read too, without the opportunity's organization. `reporting-figures` listens to every version of the facts, and `prospecting-track-won-opportunity` to `.v2` and `.v3` only. `.v3` names the opportunity's interlocutor; `.v2` is still read without one. The follow-ups kept before `.v2` give no prospecting status, so `app:follow-ups:rebuild` runs on each instance once it is deployed (ADR 0263).
  - `CampaignRecipientsChanged.v1` is still read too, and nothing listens to it. No campaign records it any longer: adding and removing recipients each record their own event (`RecipientAdded`, `RecipientsAddedByTags`, `RecipientRemoved`). Its class leaves the core once no outbox or failure queue on an instance holds it.
- Locally, the worker runs at most 10 invocations at once (`WORKER_CONCURRENCY`, ADR 0131). On AWS, it runs as many as its reserved concurrency when its instance sets `worker_concurrency` (ADR 0132). A burst of reactions waits for room, its last reaction arriving some seconds later. `BREF_LOOP_MAX` is off: PHP restarts for each invocation.
- On AWS, the worker reserves nothing until its account's quota lets its instance set `worker_concurrency` (#101, ADR 0132). Until then, a burst of reactions may take all of the account's executions away from the API.
- On AWS, the relay's splitting of a failing batch is configured but has never been seen at work (a poisoned outbox, written on purpose on `dev`, was alone in its batch).
- A commit publishing in two contexts is refused: a gesture runs one use case (ADR 0100).
