# Sales

A member follows their deals: the business opportunities they declare with the organizations their account prospects, none, one or several per organization (ADR 0263). Sales is downstream of Accounts, PersonalData and Prospecting. Code: `packages/core/src/Sales`.

## The wall

![Sales' event storming wall](../event-storming/sales/wall.svg)

Its one lane: [Opportunity](../event-storming/sales/opportunity.svg). The wall is drawn from the code (`make event-storming`, `docs/architecture/event-storming.md`). Its interactive page is served under `/docs/event-storming/sales/`: https://prospecter.localhost/docs/event-storming/sales/ locally, the same path on an instance that serves the documents.

## Language

- **Opportunity** (`Opportunity`): a deal a member declares, from the moment a need appears until it is won or lost. Its identity is `OpportunityId`.
- **Deal** (`Deal`): what an opportunity carries:
  - its **name** (`OpportunityName`, « Audit SI 2027 »), trimmed and never empty (`OpportunityWithoutName`);
  - the **organization** the member deals with: the client directly, or the IT services company that offers the mission;
  - an optional **end client**, another organization of the account, often unknown at first;
  - an optional **interlocutor**, a contact of the organization it deals with (`ContactId`, its id only);
  - its **engagement** (`Engagement`): an optional daily rate in euro cents, start date and duration in days;
  - the **exchange it was opened from**, if any (`ExchangeId`).
- **Deal party** (`DealParty`): an organization the opportunity names (`OrganizationId`), with the name Prospecting gave it when the opportunity was opened or revised.
- **Estimated amount**: the daily rate times the days, in euro cents. It is computed in the core (`Engagement::estimatedAmount()`), never in the front. Without a rate or days, there is none.
- **Stage** (`OpportunityStage`), in order: `Discovery`, `Qualification`, `Proposal`, `ClientInterviews`, `Negotiation`. A new opportunity starts at `Discovery`.
- **Stage entry** (`StageEntry`): a stage the opportunity entered, with its moment. The opportunity keeps them all in its state, in order: its timeline.
- **Outcome** (`Outcome`): how a closed opportunity ended, and when: **won**, or **lost** for a **loss reason** (`LossReason`: `Price`, `Timing`, `AnotherCandidateChosen`, `ProjectAbandoned`, `Other`) with an optional comment. Won and lost are not stages.
- **Intent** (`OpportunityIntent`): what a member can do with an opportunity in its state: `MoveOpportunity`, `WinOpportunity`, `LoseOpportunity`, `ReviseOpportunity`, `EraseOpportunity`.

## Rules

- A member opens an opportunity with an organization their account prospects (`OpenOpportunity`). An organization of another account, or one no longer prospected, is not found (`UnknownOrganization`). An end client of another account, or one no longer prospected, is not found either. An opportunity opened with neither an organization nor an exchange is refused (`OpportunityWithoutOrganization`).
- A member may open it from an exchange. It then deals with the first organization that keeps the exchange, and names the exchange's contact as its interlocutor. An exchange no organization keeps, such as one with a contact to attach (ADR 0146), is refused (`ExchangeWithoutOrganization`). An unknown exchange is not found (`UnknownExchange`).
- An interlocutor must be a contact of the organization the opportunity deals with (`NotAContactOfTheOrganization`).
- A daily rate is at least one cent (`InvalidDailyRate`). A duration is at least one day (`InvalidDuration`).
- A member moves an opportunity to any stage, forward or back (`MoveOpportunity`). It enters the stage at that moment. Moving it to its current stage changes nothing and publishes nothing. An unknown stage is refused (`UnknownStage`). Won and lost are refused too: a member closes an opportunity rather than moving it there (`ClosingIsNotAMove`).
- A member wins an opportunity at the stage it reached (`WinOpportunity`), or loses it for a reason (`LoseOpportunity`). A loss without a known reason is refused (`LossWithoutReason`). A blank comment is no comment.
- A closed opportunity is never reopened: the member opens a new one, so the figures stay right. It can no longer move, and it cannot be won or lost again (`ClosedOpportunity`). It can still be revised and erased (`OpportunityPossibilities`).
- A member revises an opportunity, open or closed (`ReviseOpportunity`): its name, end client, interlocutor and engagement. The organization it deals with and the exchange it was opened from stay. The opportunity takes the names Prospecting gives its organizations now. It keeps the name it had for an organization no longer prospected. A new interlocutor must be a contact of the organization. An interlocutor the opportunity already names stays, even once they leave the organization. The name kept for an end client no longer prospected never serves another organization.
- A member erases an opportunity after a typing error, open or closed (`EraseOpportunity`).
- Every member of the account acts on its opportunities. The core checks no role; the API will check that the opportunity belongs to the member's account.
- When the account stops prospecting the organization an opportunity deals with, the opportunity stays, and an open one is lost for `ProjectAbandoned` by nobody (`LoseOpportunityOfUnprospectedOrganization`). A closed one stays as it is. The reaction ignores an opportunity erased before it runs. When the end client stops being prospected, the opportunity stays open.
- When PersonalData forgets a contact, the opportunities that name it as their interlocutor no longer name anyone (`ForgetInterlocutorOfForgottenContact`, ADR 0041).
- Reading an opportunity (`ConsultOpportunity`) shows the name Prospecting gives each of its organizations now, and the kept name once the organization is no longer prospected. A rename after the opportunity's last opening or revision, followed by the end of prospecting, leaves the older name (ADR 0263).

## What it publishes

Nothing yet. Its domain events stay in the context: `OpportunityOpened`, `OpportunityMoved` (from a stage to another, as their codes), `OpportunityWon` (at its stage's code), `OpportunityLost` (for its reason's code, by a member or nobody), `OpportunityRevised`, `OpportunityErased` and `InterlocutorForgotten`. Prospecting's follow-up projection will read the opportunities opened and won (ADR 0263).

## Features

`ouvrir-une-opportunite`, `faire-changer-une-opportunite-d-etape`, `clore-une-opportunite`, `corriger-ou-effacer-une-opportunite`, `consulter-une-opportunite`, `les-opportunites-d-une-organisation-qu-on-ne-prospecte-plus`. Each intent's feature checks the event it records.

## In the code

- `src/Sales/Domain`:
  - the aggregate `Opportunity`, its identity `OpportunityId`, and the identities of the other contexts' objects it names: `OrganizationId` and `ExchangeId` (Prospecting's), `ContactId` (PersonalData's persons);
  - its value objects: `OpportunityName`, `Deal`, `DealParty`, `Engagement`, `OpportunityStage`, `StageEntry`, `Outcome`, `LossReason`, `OpeningExchange`, `Revision` (what a member corrects), `OpportunityIntent`;
  - the rule `OpportunityPossibilities`;
  - the repository `OpportunityRepository`;
  - the ports, implemented by anticorruption layers:
    - from Accounts: `Sellers` (a member's account);
    - from Prospecting: `DealOrganizations` (the names of the organizations the account prospects, `NameOrganizationsService`), `Interlocutors` (whether an organization names a contact, `WhichOrganizationsNameTheseContactsService`) and `OpeningExchanges` (an exchange's organization and contact, `ConsultHeldExchangesService`).
- `src/Sales/Application`, in one module, `Opportunity` (ADR 0206):
  - `OpenOpportunity`, `MoveOpportunity`, `WinOpportunity`, `LoseOpportunity`, `ReviseOpportunity`, `EraseOpportunity`, `ConsultOpportunity`, `LoseOpportunityOfUnprospectedOrganization` and `ForgetInterlocutorOfForgottenContact`;
  - at the module's root, what the query shares with its port: `OpportunitySheet` and its `StageInSheet`;
  - the policies of `Policy/`, which turn the other contexts' events into commands, one per opportunity (ADR 0203, 0243): `LoseOpportunityOfUnprospectedOrganizationPolicy` on Prospecting's terminal `OrganizationFactsChanged`, `ForgetInterlocutorOfForgottenContactPolicy` on PersonalData's `ContactForgotten`;
  - the ports `OpportunitySheetRetriever`, `OpportunitiesOfOrganizationRetriever` and `OpportunitiesOfInterlocutorRetriever`.
- In the API: its events in `App\Shared\Messaging\DomainEventTypes`, under `prospecter.sales.internal`. Its endpoints, table, anticorruption layers and subscriptions come with its screens.
