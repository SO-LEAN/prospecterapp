# 0235. An erased campaign is published, and Prospecting forgets it on its exchanges

- Date: 2026-11-29
- Type: architecture
- Status: Accepted
- Implemented by: `packages/core/src/Campaigns/Contract/Event/CampaignErased.php`, `Campaigns/Application/Campaign/EraseCampaign`, `Campaigns/Application/Campaign/PublishCampaignErased`, `Prospecting/Application/Exchange/ForgetErasedCampaign`, `Prospecting/Application/Exchange/ForgetCampaignOfExchange`, `Prospecting/Domain/Event/ExchangeEvent.php`, `ExchangeCampaignErased.php`, `ExchangeCampaignForgotten.php`, `ExchangeRepository::ofCampaign()`, `apps/api/src/Campaigns/Command/EraseCampaignCommand.php`, `apps/api/config/subscriptions.json`, `packages/core/features/effacer-une-campagne.feature`

## Context

The operations erase a campaign whatever its status (`app:campaign:erase`), to clean up a test or on a person's request. The campaign recorded its erasure (`CampaignErased`, ADR 0231), but the event stayed inside Campaigns. The exchanges that Prospecting logged for the campaign kept its id. Only the campaign's name was gone, because `NameCampaigns` no longer found it. The use case also looked for the campaign in every account (`TaggedAccounts`), since the command carried the campaign's id alone.

A campaign holds up to 500 recipients, so up to 500 exchanges. Saving an exchange writes three to five items, and a transaction holds 100 writes (ADR 0095).

## Decision

- The operations name the account and the campaign (`app:campaign:erase <account> <id>`). `EraseCampaign` reads that account only, and refuses a campaign it does not have (`UnknownCampaign`). Nothing is published then.
- `CampaignErased` (the account, the campaign, the moment) is Campaigns' first integration event, published from `prospecter.campaigns`.
- Prospecting forgets the campaign on each exchange logged for it, one transaction per exchange, as `StopKeepingExchanges` erases an organization's exchanges:
  - `ForgetErasedCampaign` (the subscription `prospecting-forget-erased-campaign`) reads the account's exchanges of the campaign (`ExchangeRepository::ofCampaign()`). It tells each one that its campaign is erased (`ExchangeCampaignErased`) and saves nothing.
  - `ForgetCampaignOfExchange` (the subscription `prospecting-forget-campaign-of-exchange`) makes each exchange forget its campaign (`ExchangeCampaignForgotten`) and saves it. An exchange erased meanwhile, or one that forgot its campaign already, changes nothing.
- `ExchangeCampaignErased` extends `DomainEvent<null>` directly, not `ExchangeEvent`: the exchange does not change, so no fact is published for it. `ExchangeCampaignForgotten` is an `ExchangeEvent<null>`, so the exchange's new facts, without a campaign, are published. `ExchangeEvent` becomes generic in its member, as `DomainEvent` is. Its other events still name a member.

## Consequences

- An exchange of an erased campaign is an exchange of no campaign: its timelines keep it, its detail and its facts name no campaign. The reactions to the facts change nothing: Campaigns ignores an exchange of no campaign, and a campaign exchange, done or missed, is never pushed to a calendar.
- `ofCampaign()` reads every exchange of the account in `GSI2`. Only the operations need it, once per erased campaign.
- `TaggedAccounts` serves only the rebuild of the tags.

## Alternatives considered

- Forgetting the campaign on every exchange in one transaction: it fails beyond some twenty exchanges.
- `ExchangeCampaignErased` as an `ExchangeEvent`: the architect refused it. Each of up to 500 unchanged exchanges would publish its facts again in one outbox item, which holds 400 KB.

## Revisit when

A member may erase a campaign, or another context keeps a campaign's id.
