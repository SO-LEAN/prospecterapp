# 0261. The campaign's daily count reads the exchanges already logged, without waiting for the reaction

- Date: 2026-12-08
- Type: architecture
- Status: Accepted
- Implemented by: `packages/core/src/Campaigns/Domain/Model/{LoggedExchange,Recipients,Campaign}.php`, `packages/core/src/Campaigns/Domain/Port/CampaignExchanges.php`, `packages/core/src/Campaigns/Application/Recipient/NextRecipient`, `packages/core/src/Prospecting/Domain/Model/FirstCampaignExchange.php`, `packages/core/src/Prospecting/Contract/Service/WhichContactsHaveExchangesOfCampaign`, `packages/core/features/fixer-un-plafond-d-envois-par-jour.feature`, `apps/api/src/Campaigns/AntiCorruption/ProspectingCampaignExchanges.php`, `apps/api/src/Prospecting/Persistence/DynamoExchangeRepository.php`

## Context

`get-next-recipient` counts the recipients processed today, so that an AI stops at the campaign's daily cap. It counted them from the campaign alone. A recipient is processed by Campaigns' reaction to the exchange logged in Prospecting, in the worker, a moment after the exchange is logged (ADR 0145). So an AI that logged a sending and asked for the next recipient at once read a count one behind. In QA on a cap of 3, the AI reached the cap only because it counted the sendings itself. ADR 0195 already settled the same delay for the next recipient, but not for the count.

## Decision

- **The daily count reads the exchanges already logged.** `WhichContactsHaveExchangesOfCampaignService` now gives, for each contact asked about, the moment its first exchange of the campaign happens (`ContactFirstExchange`). The repository reads it from the contact's timeline, still without restoring the exchanges (`ExchangeRepository::firstExchangesOf()`). The port `CampaignExchanges` returns these exchanges (`LoggedExchange`).
- **A pending recipient counts from their logged exchange.** `Campaign::processedOnTheDayOf()` counts each recipient once: a processed one at the moment of their processing, a recipient still to handle at the moment of their logged exchange. A dismissed or erased recipient never counts from a logged exchange. The day is the member's, on their clock, as before.
- The rule stays in the core, and nothing new is stored: only the read changes.

## Consequences

- An AI sending in a row is warned at the right sending.
- `get-next-recipient` reads nothing more than ADR 0195 made it read.
- The reaction processes a recipient at the moment the exchange's facts changed, which may differ from the moment the exchange happens. For a sending logged as it is sent, both fall on the same day. A sending logged on a later day counts on its own day until the reaction processes it, then on the day of its processing.

## Alternatives considered

None was weighed: the maintainer chose to read the exchanges already logged, as for the next recipient (ADR 0195). Making the reaction synchronous and turning the cap into a refusal stay out of scope.

## Revisit when

Campaigns keeps its recipients' exchanges itself, or the reaction runs in the same unit as the exchange.
