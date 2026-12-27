# 0234. A campaign records its end and its resumption, after its recipient's event

- Date: 2026-11-29
- Type: architecture
- Status: Accepted
- Supersedes: for "`Campaign::reopenAfterErasureOf()` records no event, like `process()`", [0152](0152-the-erasure-of-the-exchange-of-a-recipient-brings-them-back-to-handle-from-the-last-facts-of-the-exchange.md)
- Implemented by: `packages/core/src/Campaigns/Domain/Model/Campaign.php`, `packages/core/src/Campaigns/Domain/Event/{CampaignEnded,CampaignResumed}.php`, `packages/core/features/enregistrer-les-evenements-de-campaigns.feature`, `apps/api/src/Shared/Messaging/DomainEventTypes.php`, `docs/domain/campaigns.md`, `docs/architecture/core.md`

## Context

ADR 0216's wall showed "No event recorded" on the reactions that change a campaign. ADR 0152 had decided that processing and reopening a recipient record nothing. The recipients' events now exist (`RecipientProcessed`, `RecipientReopened`, `RecipientForgotten`), and so does `RecipientExchangeForgotten`, which records the unlink of an exchange gone with its organization (ADR 0155). But a campaign still ended once nobody was left to handle, and an ended campaign still ran again when a member erased the exchange that processed a recipient, both without an event. No other context could learn that a campaign ended or ran again.

## Decision

- A campaign records `CampaignEnded` when nobody is left to handle, whatever ends it: an exchange that processes the last recipient, a dismissal, or a forgotten contact. The event names the member whose dismissal ended the campaign, and nobody when a reaction ended it (`DomainEvent<MemberId|null>`, ADR 0231).
- An ended campaign that runs again because a recipient needs handling again records `CampaignResumed`, without a member: only a reaction resumes a campaign. A stopped campaign stays stopped and records no resumption.
- An intention that causes a new state records its event, then the event of that state: `RecipientProcessed`, `RecipientDismissed` or `RecipientForgotten` before `CampaignEnded`, and `RecipientReopened` before `CampaignResumed`. `Exchange::stopKeepingFor()` already did so (`ExchangeNoLongerKeptFor`, then `ExchangeLeftWithoutOrganization`).
- A reaction that changes nothing still records nothing.

## Consequences

- A context may react to a campaign's end or resumption without reading the campaign's status.
- One intention may now record two events. A reader of the events must not assume one event per command.

## Alternatives considered

None were weighed: the ticket asked for the events, and ADR 0231 settles whom they name.

## Revisit when

A reader needs to know why a campaign ended, beyond who ended it.
