# Sales

A member follows their deals: the business opportunities they declare with the organizations their account prospects, none, one or several per organization (ADR 0263). Sales is downstream of Accounts, PersonalData and Prospecting. Code: `packages/core/src/Sales`.

## The wall

![Sales' event storming wall](../event-storming/sales/wall.svg)

Each lane alone: [Facts](../event-storming/sales/facts.svg), [Opportunity](../event-storming/sales/opportunity.svg). The wall is drawn from the code (`make event-storming`, `docs/architecture/event-storming.md`). Its interactive page is served under `/docs/event-storming/sales/`: https://prospecter.localhost/docs/event-storming/sales/ locally, the same path on an instance that serves the documents.

## Language

- **Opportunity** (`Opportunity`): a deal a member declares, from the moment a need appears until it is won or lost. Its identity is `OpportunityId`.
- **Deal** (`Deal`): what an opportunity carries:
  - its **name** (`OpportunityName`, « Audit SI 2027 »), trimmed and never empty (`OpportunityWithoutName`);
  - the **organization** the member deals with: the client directly, or the IT services company that offers the mission (`OrganizationId`, its id only);
  - an optional **end client**, another organization of the account, often unknown at first (its id only);
  - an optional **interlocutor**, a contact of the organization it deals with (`ContactId`, its id only);
  - its **engagement** (`Engagement`): an optional daily rate in euro cents, start date and duration in days;
  - the **exchange it was opened from**, if any (`ExchangeId`).
- **Notes**: the free text a member writes on an opportunity to keep its context (the client, what was said, why it was won or lost). An opportunity has none at first.
- **Estimated amount**: the daily rate times the days, in euro cents. It is computed in the core (`Engagement::estimatedAmount()`), never in the front. Without a rate or days, there is none.
- **Stage** (`OpportunityStage`), in order: `Discovery`, `Qualification`, `Proposal`, `ClientInterviews`, `Negotiation`. A new opportunity starts at `Discovery`.
- **Stage entry** (`StageEntry`): a stage the opportunity entered, with its moment. The opportunity keeps them all in its state, in order: its timeline.
- **Linked exchange**: an exchange of its organizations that the opportunity's timeline shows (`ExchangeId`), in the order it was linked. An exchange may be linked to several opportunities, and appears in each one's timeline.
- **Outcome** (`Outcome`): how a closed opportunity ended, and when: **won**, or **lost** for a **loss reason** (`LossReason`: `Price`, `Timing`, `AnotherCandidateChosen`, `ProjectAbandoned`, `Other`) with an optional comment. Won and lost are not stages.
- **Last activity**: the latest of an opportunity's own facts, its opening, a stage change or a revision, and of its linked exchanges' moments, logged or planned. A cancelled or erased exchange no longer counts.
- **Asleep** (`Asleep`): an open opportunity whose last activity is more than 14 days old on the reader's calendar (`Asleep::AFTER_DAYS`), with no linked exchange to come. Its **days asleep** are the days since its last activity. It sleeps without a fact: it is computed when it is read, never kept.
- **Intent** (`OpportunityIntent`): what a member can do with an opportunity in its state: `MoveOpportunity`, `WinOpportunity`, `LoseOpportunity`, `ReviseOpportunity`, `EraseOpportunity`, `LinkExchange`, `UnlinkExchange`.

## Rules

- A member opens an opportunity with an organization their account prospects (`OpenOpportunity`). An organization of another account, or one no longer prospected, is not found (`UnknownOrganization`). An end client of another account, or one no longer prospected, is not found either. An opportunity opened with neither an organization nor an exchange is refused (`OpportunityWithoutOrganization`).
- A member may open it from an exchange. It then deals with the first organization that keeps the exchange, and names the exchange's contact as its interlocutor. An exchange no organization keeps, such as one with a contact to attach (ADR 0146), is refused (`ExchangeWithoutOrganization`). An unknown exchange is not found (`UnknownExchange`).
- An interlocutor must be a contact of the organization the opportunity deals with (`NotAContactOfTheOrganization`).
- A daily rate is at least one cent (`InvalidDailyRate`). A duration is at least one day (`InvalidDuration`).
- A member moves an opportunity to any stage, forward or back (`MoveOpportunity`). It enters the stage at that moment. Moving it to its current stage changes nothing and publishes nothing. An unknown stage is refused (`UnknownStage`). Won and lost are refused too: a member closes an opportunity rather than moving it there (`ClosingIsNotAMove`).
- A member wins an opportunity at the stage it reached (`WinOpportunity`), or loses it for a reason (`LoseOpportunity`). A loss without a known reason is refused (`LossWithoutReason`). A blank comment is no comment.
- A closed opportunity is never reopened: the member opens a new one, so the figures stay right. It can no longer move, and it cannot be won or lost again (`ClosedOpportunity`). It can still be revised, erased, and linked to exchanges (`OpportunityPossibilities`).
- A member revises an opportunity, open or closed (`ReviseOpportunity`): its name, end client, interlocutor, engagement and notes. Blank notes are no notes. The notes are taken as typed: a member may write a name or an email in them, as in an organization's observations. They stay when the account stops prospecting its organization: they belong to Sales. The organization it deals with and the exchange it was opened from stay. A new end client must be an organization the account prospects (`UnknownOrganization`). The end client it already has stays, even once it is no longer prospected. A new interlocutor must be a contact of the organization. An interlocutor the opportunity already names stays, even once they leave the organization.
- A member erases an opportunity after a typing error, open or closed (`EraseOpportunity`).
- A member links an exchange to an opportunity, open or closed (`LinkExchangeToOpportunity`), and unlinks it (`UnlinkExchangeFromOpportunity`). The exchange must be kept for the organization the opportunity deals with or for its end client (`ExchangeOfAnotherOrganization`). An unknown exchange is not found (`UnknownExchange`). Linking an exchange already linked, or unlinking one not linked, changes nothing and publishes nothing.
- When Prospecting logs, plans or imports an exchange, Sales links it to the only open opportunity of the organizations that keep it, end clients included. Nobody is its author (`LinkExchangeToItsOnlyOpenOpportunity`). With none or several, the member chooses. Only the exchange's creation links it: a later change does not link it again, so an unlinking stays.
- When Prospecting erases an exchange, each opportunity that links it unlinks it, by nobody (`UnlinkErasedExchange`).
- Every member of the account acts on its opportunities. The core checks no role; the API checks that the opportunity belongs to the member's account (`OpportunityVoter`).
- **The pipeline** (`ViewPipeline`) shows the account's open opportunities by stage, the five stages in order. Each stage gives its count and the sum of its estimated amounts, and twenty of its opportunities, the last entered first, with a cursor to the next ones (ADR 0263). Each opportunity gives its name, its organization, its interlocutor, its daily rate, its estimated amount, the days since it entered its stage, counted on the reader's calendar, its days asleep when it sleeps, and what its state allows (`OpportunityPossibilities`). The closed ones and the organizations with no opportunity are not there.
- **The sleeping opportunities** (`ViewSleepingOpportunities`) are the account's open opportunities that sleep when they are read, the longest asleep first, then by name. The reader may give the days after which one sleeps, 14 by default. Each one gives its name, its organization, its stage and its days asleep. `SleepingDays` computes them for this read and for the pipeline, from each opportunity's last activity and its linked exchanges' moments.
- **The history** (`ViewOpportunityHistory`) shows the account's closed opportunities, the last closed first, twenty at a time, with a cursor to the next ones. A member keeps only the won ones or the lost ones, and those closed in a period: from its first day's start to its last day's end, on the reader's clock. Each one gives what the pipeline gives, its outcome, its loss reason, its closing moment, its timeline and the exchange it was opened from. One whose organization is no longer prospected stays there. The open ones are not there.
- **An organization's opportunities** (`ViewOpportunities`) are those it deals in and those it is the end client of, closed ones included. One it is the end client of comes through the organization it deals with (`via`). **A contact's opportunities** are those that name it as their interlocutor. Another account's contact is not found (`UnknownContact`). Both lists give the open ones first, the last opened first, then the closed ones, the last closed first. Each opportunity gives its timeline and the exchange it was opened from.
- When the account stops prospecting the organization an opportunity deals with, the opportunity stays, and an open one is lost for `ProjectAbandoned` by nobody (`LoseOpportunityOfUnprospectedOrganization`). A closed one stays as it is. The reaction ignores an opportunity erased before it runs. When the end client stops being prospected, the opportunity stays open.
- When PersonalData forgets a contact, the opportunities that name it as their interlocutor no longer name anyone (`ForgetInterlocutorOfForgottenContact`, ADR 0041).
- Sales knows no organization's name: an opportunity keeps only its organizations' ids. The API names them when it answers, as Prospecting names them then (`App\Opportunities\OrganizationNames`, ADR 0263). An organization Prospecting no longer knows, because its prospecting stopped or it was erased, has no name: the screens show « Entreprise qui n'est plus suivie ».

## What it publishes

- `OpportunityFactsChanged` (ADR 0099), after each of an opportunity's domain events: its revision, its stages and the moment it entered each, its outcome (`won` or `lost`), its loss reason's code, its closing, the organization it deals with and its interlocutor. Its erasure publishes the terminal fact: absent, at revision 0, still naming the organization. Each save of an opportunity increments its revision.
- The service `ListOpportunityFactsService`: an account's opportunity facts by slice, the newest first, for a rebuild of Reporting's figures and of Prospecting's follow-ups. An unknown account has none.

Its domain events stay in the context: `OpportunityOpened`, `OpportunityMoved` (from a stage to another, as their codes), `OpportunityWon` (at its stage's code), `OpportunityLost` (for its reason's code, by a member or nobody), `OpportunityRevised`, `OpportunityErased`, `InterlocutorForgotten`, `ExchangeLinked` and `ExchangeUnlinked` (by a member or nobody). Prospecting's follow-up projection will read the opportunities opened and won (ADR 0263).

## Features

`ouvrir-une-opportunite`, `faire-changer-une-opportunite-d-etape`, `clore-une-opportunite`, `corriger-ou-effacer-une-opportunite`, `consulter-une-opportunite`, `consulter-mon-pipeline`, `consulter-l-historique-des-opportunites`, `consulter-les-opportunites`, `ecrire-des-notes-sur-une-opportunite`, `les-opportunites-d-une-organisation-qu-on-ne-prospecte-plus`, `lier-un-echange-a-une-opportunite`, `les-opportunites-qui-dorment`, `publier-les-faits-de-sales`. Each intent's feature checks the event it records.

## In the code

- `src/Sales/Domain`:
  - the aggregate `Opportunity`, its identity `OpportunityId`, and the identities of the other contexts' objects it names: `OrganizationId` and `ExchangeId` (Prospecting's), `ContactId` (PersonalData's persons);
  - its value objects: `OpportunityName`, `Deal`, `Engagement`, `OpportunityStage`, `StageEntry`, `Outcome`, `LossReason`, `OpeningExchange`, `LinkableExchange` (an exchange and the organizations that keep it), `Revision` (what a member corrects), `OpportunityIntent`;
  - the rules `OpportunityPossibilities` and `Asleep`;
  - the repository `OpportunityRepository`;
  - the ports, implemented by anticorruption layers:
    - from Accounts: `Sellers` (a member's account);
    - from Prospecting: `DealOrganizations` (which organizations the account prospects, `WhichAreProspectedService`), `Interlocutors` (whether an organization names a contact, `WhichOrganizationsNameTheseContactsService`), `OpeningExchanges` (an exchange's organization and contact, `ViewHeldExchangesService`) and `LinkableExchanges` (every organization that keeps an exchange, the same service);
    - from PersonalData: `KnownContacts` (whether a person is a contact of the account, `WhichAreContactsService`).
- `src/Sales/Application`, in one module, `Opportunity` (ADR 0206):
  - `OpenOpportunity`, `MoveOpportunity`, `WinOpportunity`, `LoseOpportunity`, `ReviseOpportunity`, `EraseOpportunity`, `ViewOpportunity`, `ViewPipeline`, `ViewSleepingOpportunities`, `ViewOpportunityHistory`, `ViewOpportunities`, `LoseOpportunityOfUnprospectedOrganization`, `ForgetInterlocutorOfForgottenContact`, `LinkExchangeToOpportunity`, `UnlinkExchangeFromOpportunity`, `LinkExchangeToItsOnlyOpenOpportunity` and `UnlinkErasedExchange`;
  - at the module's root, what the queries share with their port: `OpportunitySheet` and its `StageInSheet`, the history `OpportunityHistory` and its `HistoryFilter`, and the service `SleepingDays`, which the pipeline and the sleeping opportunities share;
  - the policies of `Policy/`, which turn the other contexts' events into commands, one per opportunity (ADR 0203, 0243): `LoseOpportunityOfUnprospectedOrganizationPolicy` on Prospecting's terminal `OrganizationFactsChanged`, `ForgetInterlocutorOfForgottenContactPolicy` on PersonalData's `ContactForgotten`, `LinkExchangeToItsOnlyOpenOpportunityPolicy` on Prospecting's first `ExchangeFactsChanged` of an exchange, `UnlinkErasedExchangePolicy` on its terminal one;
  - in `Facts/`, the translator `PublishOpportunityFacts` and the published service's handler `ListOpportunityFacts`;
  - the ports `OpportunitySheetRetriever`, `OpportunitiesOfOrganizationRetriever`, `OpportunitiesOfInterlocutorRetriever`, `OpportunitiesOfExchangeRetriever` and `OpportunityFactsRetriever`, and `ExchangeMomentsRetriever`, the moments of the account's linked exchanges, which an anticorruption layer reads from Prospecting's `ViewHeldExchangesService`.
- `src/Sales/Contract`: the event `OpportunityFactsChanged` and the service `ListOpportunityFacts`.
- In the API:
  - its events in `App\Shared\Messaging\DomainEventTypes`, under `prospecter.sales.internal`, and `OpportunityFactsChanged.v3` in `IntegrationEventTypes`, under `prospecter.sales`, with `.v1` and `.v2` among the former types;
  - its table `sales` and its adapters in `App\Sales\Persistence` (`DynamoOpportunityRepository`, `DynamoOpportunitySheetRetriever`, `DynamoOpportunityFactsRetriever`), each account's opportunities read whole from its partition (ADR 0263);
  - its anticorruption layers in `App\Sales\AntiCorruption`;
  - its subscriptions `sales-lose-opportunity-of-unprospected-organization`, `sales-forget-interlocutor-of-forgotten-contact`, `sales-link-exchange-to-its-only-open-opportunity` (an exchange's facts at revision 1) and `sales-unlink-erased-exchange`;
  - a pipeline's opportunity links its `move`, `win` and `lose` while its state allows them, as the opportunity itself does;
  - its endpoints and MCP tools in `App\Opportunities`: `GET /api/pipeline`, `GET /api/opportunities/closed` (the history, its filters and its next slice in its query), `POST /api/opportunities`, `GET`, `PATCH` and `DELETE /api/opportunities/{id}`, `PATCH /api/opportunities/{id}/stage`, `POST /api/opportunities/{id}/won` and `/lost`, `GET /api/organizations/{id}/opportunities`, `GET /api/contacts/{id}/opportunities`, `GET /api/me/sleeping-opportunities` (MCP `list-sleeping-opportunities`, its days and its moment in its query), and `POST` and `DELETE /api/opportunities/{id}/exchanges/{exchangeId}` (MCP `attach-exchange-to-opportunity` and `detach-exchange-from-opportunity`). The organization, the contact and an exchange an organization keeps link `openOpportunity`. An opportunity lists its linked exchanges, each with its `unlink`. An exchange lists its organizations' opportunities (`App\Opportunities\OpportunitiesOfAnExchange`), whether each one shows it, and its `link` or `unlink`;
  - `GET /api/me/exchanges-to-process` counts the sleeping opportunities (`sleepingOpportunities`), which `App\Contacts\AgendaComposition` asks Sales for;
- In the front, `features/opportunities`: the pipeline screen (`/pipeline`), its cards dragged from stage to stage or onto « Gagnée » and « Perdue », the history of the closed ones (`/pipeline/history`), the sheet that shows, corrects and erases an opportunity, its notes included, and lists its linked exchanges, each with « Délier », on an exchange's sheet the opportunities it joins, ticked, and « Ouvrir une opportunité ». An organization's card and a contact's card list their opportunities, open and closed, each one unfolding on its timeline, and open one (`docs/architecture/front.md`). A card says how long its opportunity sleeps. « Aujourd'hui » counts the sleeping opportunities under its greeting and lists them in « Opportunités qui dorment » (`features/opportunities/sleeping`), each one opening on the pipeline.
