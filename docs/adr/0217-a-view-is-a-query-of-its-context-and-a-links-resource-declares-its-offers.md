# 0217. A view is a query of its context, and a links resource declares its offers

- Date: 2026-11-26
- Type: architecture
- Status: Accepted
- Supersedes: for "a view's offers are read from a presenter's links", [0213](0213-the-event-storming-is-one-wall-per-context-with-a-lane-per-module.md); for "a reader composing contexts keeps the first answers, then builds the presenter of the last one", [0085](0085-a-query-presents-its-answer-to-a-presenter-built-for-the-call.md)
- Implemented by: `apps/api/src/Shared/Resource/Offers.php`, the links resources of `apps/api/src/*/Resource`, `apps/api/tests/Base/OffersMatchTheirLinks.php`, `apps/api/tests/Architecture/PiecesOffersMatchTheirContractsTest.php`, `packages/phpstan-rules/EventStorming` (`ClassFactsCollector`, `ContextStorming`), Prospecting's views' queries, `ListCampaignRecipients`, `IdentifyPersonsAndOrganizations` and its port `OrganizationIdentificationRetriever`, the rules on `TaggableContacts` in `SearchContactsByTags` and `ListCampaignRecipients`, the rules on `KnownContacts` in `ListOrganizationContacts` and `ConsultWhatIsToProcess`, `ContactEmailRetriever` in `ProposeOrganizationToAttach`, the API's `*Composition` classes and `PersonsOfAView`, `docs/architecture/api.md`, `docs/architecture/core.md`, `docs/architecture/event-storming.md`, `docs/architecture/persistence.md`, `docs/domain/personal-data.md`

## Context

The event storming read a view's offers in the texts that its presenter writes in the arguments of the objects it creates (ADR 0213). The API builds its links in four ways: a table of routes in a constant, a factory the presenter delegates to, a reader that asks several queries and builds the links itself, and routes written in clear. The analysis read only the last way. Prospecting showed 32 false "Offered where?" hotspots, PersonalData 7 and Accounts 3, and the real gaps were lost among them.

The readers also compose a view in the primary adapter. They chain queries of several contexts and build the resource. The view has no use case of its own, and the core does not know it. The root `CLAUDE.md` wants the API to adapt only. The core already has the pattern within one context: a query asks a `*Retriever` port for its read model, and an adapter of the API implements it (`persistence.md`).

## Decision

The maintainer took these decisions on the ticket:

- A view is a use case of the context that shows it: a query attached to that context. The query asks a retriever, a port of its application layer, for its read model (25/11).
- Asking another context **decides** or **enriches** (26/11, replacing for the enrichment the 25/11 decision that an adapter of the API composes the other contexts):
  - To decide is to ask another context something whose answer changes what the use case does or shows. It goes through a port of the core, which an anticorruption adapter of the API implements from the other context's published service. The rule is in the query or the command, and its feature describes it: whether a person is a contact of the account, whether a host may hold their bookers, a person searched first among the candidates of the organization identified.
  - To enrich is to add names, tags or a card next to what the context already decided. It is a composition: each context answers its own query, with its data, its links and identifiers, and a `*Composition` class of the API joins the answers by identifiers. An adapter of a retriever never enriches.
  - A composition holds no rule: no choice, no business default, no sort or filter that means something. It puts the answers side by side. A rule makes it a query of the core.
  - Filtering, sorting or slicing on another context's data is not composed afterwards. It is a decision, a port of the core, or later a projection.
- Personal data always come from PersonalData, asked with the member who reads, in a composition as in an adapter. PersonalData still decides who reads them, and forgets an erased person. No implementation keeps them outside PersonalData, a materialized view included. Between two contexts that could own a view, the one that avoids carrying personal data is preferred.
- A links resource declares the route each intent link offers: `#[Offers('<route>')]` on its property, as OpenAPI is declared on the controllers. A property declares one route, or one route for each presenter that fills a shared links resource with its own route: `#[Offers('api_contacts_note_exchange', 'api_organizations_note_exchange')]`. Presenters, factories and tables of routes build their links as they want. The structure of the domain (commands, events, aggregates, policies) stays inferred from the types.
- An intent link is a link to a route whose controller takes `App\Shared\CommandBus`. A navigation link to a query needs no declaration. The API tests check each link they serialize. A declared link that leads to another route fails, and so does an undeclared intent link (`OffersMatchTheirLinks`).
- The analysis finds a view's links resources through the types: the resource that the presenter keeps, its typed properties and its lists (`list<X>`), down to the links resources and their `#[Offers]`. It follows no call, a factory's included. A links resource that two views hold counts as offered by both.
- Each piece of a composition is a query of its context, with its presenter, its links and their `#[Offers]`. The composition is on no wall. A piece's presenter keeps its own context's links. When the contract's links resource mixes two contexts' links, each piece keeps a links resource of its own, which the composition copies property by property. A test checks that each piece's property declares the routes of the contract's property of the same name (`PiecesOffersMatchTheirContractsTest`).
- A resource that no context owns, such as the member's sign-in (`SignInReader`, served by Cognito), stays off the walls and declares nothing.

## Consequences

- A wrong or missing declaration fails an API test that serializes the link. A link that no API test serializes is not checked.
- A nested resource or a list must be typed for the analysis to reach its links. The OpenAPI contract already needs these types.
- A links resource shared by several views offers its commands on each of them, even when one view never fills a link. A piece of a composition that keeps a links resource of its own offers only what it links.
- Until a reader becomes a query of its context, or the pieces of a composition, the view it serves offers nothing on the wall. Its commands keep their "Offered where?".
- Prospecting's views answer with the ids of the persons and members they show, and the API names them (`PersonsOfAView`). Their ports that only enriched them are gone: `PersonDescriptionRetriever`, and `MailCatchUpRetriever`, whose catch-up link is Connectors' own and is composed as on the contact's card. PersonalData's `DescribePersonsService` and Connectors' `WhichMailCatchUpIntentsService` lost their only client and are gone too. `ContactEmailRetriever` stays: the contact's e-mail decides which organization `ProposeOrganizationToAttach` proposes.
- A view that leaves out what another context no longer knows decides it in its query: the tag search and a campaign's recipients leave out the contacts PersonalData no longer knows, through `TaggableContacts`, and an organization's contacts and the contacts to attach do the same through `KnownContacts`.
- ADR 0215 keeps its decisions. Its argument against an attribute "written by hand that nothing checks" does not hold for `#[Offers]`, which the API tests check.

## Alternatives considered

- Following the presenter's calls into the factories and the tables of routes, as the analysis followed an entrance's calls. The architect raised it against the types. The maintainer chose the types: the ticket wanted no factory to follow.
- Constraining every presenter to build its links one way, so that the analysis could read them. The maintainer refused it: it would constrain all of the API's code for one tool.

## Revisit when

A link is built that no API test serializes, or a view's resource cannot be typed down to its links.

## Amendment of 2026-12-20

The maintainer amends this accepted record rather than adding a new one, a deliberate exception to ADR 0090.

- **A view of several contexts is composed by the primary adapter**, the API's controller, as a backend for frontend does. Each context answers its own query. A view of one context is its query's, returned whole by its retriever (ADR 0088, amended the same day).
- **No context keeps data another context owns.** A fact that a context publishes as an integration event becomes the receiving context's own, within two limits. It is received only as an integration event, never read in the other context's tables. It is never personal data (a name, an email, a number). This holds for Campaigns' facts (ADR 0138, 0141), and for the open opportunities that Prospecting's follow-up keeps (ADR 0103). Reporting's figures wait for a decision on attaching each figure to its own context.
- **A sort on another context's data is a deviation**, accepted case by case and documented in a record. A sort on a person's name or email outside PersonalData is forbidden (GDPR). This replaces, for the sort only, "Filtering, sorting or slicing on another context's data is not composed afterwards. It is a decision". A filter or a slice on another context's data is still a decision, through a port of the core.
- Implemented by: `docs/architecture/core.md`, `api.md`, `docs/domain/personal-data.md`.

## Amendment of 2026-12-21

The maintainer amends this record again on SO-LEAN/prospecterapp-backlog#648, for what another context removed (a contact erased, an organization no longer prospected).

- A context forgets such an element by reacting to the event of the context that removed it, without copying any of that context's data. Its views then filter nothing at read time, and no query asks the other context whether the element still exists.
- For this case only, this replaces « A composition holds no rule: no choice, no business default, no sort or filter that means something » and « A filter or a slice on another context's data is still a decision, through a port of the core ». The composition leaves out what remains during the delay before the reaction, because its part from the other context is missing. It says nothing about why. When it leaves out a whole page and a next page follows, it reads the next page: a page never comes back empty.
- It replaces the consequence « the tag search and a campaign's recipients leave out the contacts PersonalData no longer knows, through `TaggableContacts` ». Campaigns' `SearchContactsByTags`, `ListCampaignRecipients`, `ViewTagsOfContacts` and `ViewOrganizationTags` no longer ask PersonalData or Prospecting. `TaggedContactsComposition` and `RecipientsComposition` leave out a contact without a card. They keep a recipient that a started campaign keeps as erased (ADR 0145). During the delay, the tag search's count may include a contact just erased.
- Implemented by: `docs/architecture/api.md`, `docs/architecture/core.md`, `docs/domain/campaigns.md`.

For Booking, on the same ticket:

- `ViewPublicBookingPage` and `ViewPublicBookingCard` answer with the host's id. The API composes who the host is (`PublicHostComposition`): Accounts gives the host's person and their account's organization and logo, and PersonalData presents that person. Booking's `HostIdentities`, the port `HostPresentations` and `Hosts::membershipOf`, which ADR 0223 names, are gone. A host whom PersonalData does not present keeps their account's organization and logo. A host whom Accounts no longer knows shows nobody. Only a race reaches this case, since `LinkAvailability` asked Accounts about the same member just before. The ports that decide stay: `ConnectedCalendars` in `ViewMyBookingPage`, because a disconnected calendar suspends an open page (ADR 0153), and `LinkAvailability`, `BusyPeriods` and `HostHolidays` in the public views, because they decide what the link offers.
- Implemented by: `docs/architecture/api.md`, `core.md`, `contexts.md`, `persistence.md`, `tests.md`, `docs/domain/booking.md`, `docs/domain/personal-data.md`.

## Amendment of 2026-12-21, Connectors

The maintainer amends this record on SO-LEAN/prospecterapp-backlog#648, for Connectors' views of several contexts.

- `ViewExchangeSync` and `ViewMailCatchUpIntents` keep their ports to other contexts, because these ports decide. Prospecting says whether an exchange never pushed is mine and still to come, which makes its push pending (`HeldExchanges`). Accounts says whether the reader manages personal data (`AccountMembers`), and PersonalData or Prospecting whether the correspondent has an address (`ContactAddresses`, `OrganizationAddresses`). Without them, the API would hold these rules.
- Connectors' own part of each view comes from one retriever: `ExchangeSyncRetriever` reads the exchange's entry with the member's connection (`ExchangeInMyCalendar`), and `MailImportsRetriever` reads the reader's import. Neither query restores the connection any more.
- Neither query asks PersonalData for the member's first name: they ask `AccountMembers` alone.
- Implemented by: `docs/architecture/core.md`, `docs/architecture/persistence.md`, `docs/domain/connectors.md`.

## Amendment of 2026-12-22, Sales

The maintainer amends this record again on SO-LEAN/prospecterapp-backlog#648, for Sales' sleeping opportunities.

- Sales keeps each exchange's latest fact, its status and its moment, from Prospecting's `ExchangeFactsChanged`. These facts become Sales' own, as the amendment of 2026-12-20 allows. `ViewPipeline` and `ViewSleepingOpportunities` no longer ask Prospecting.
- The sort by days asleep is on Sales' own facts, so it is not a deviation. The retriever reads only the account's open opportunities and sorts them in memory on their last activity, with no index. An index comes if accounts keep thousands of open opportunities.
- Two opportunities asleep for the same days now come by the time of their last activity, then by name.
- Implemented by: `docs/domain/sales.md`, `docs/architecture/contexts.md`, `docs/architecture/persistence.md`, `docs/architecture/core.md`.

## Amendment of 2026-12-22, PersonalData

The maintainer amends this record again on SO-LEAN/prospecterapp-backlog#648, for PersonalData's views of several contexts.

- The identification is composed by the API (`IdentificationComposition`) from two queries: Prospecting's `IdentifyOrganizations`, then PersonalData's `IdentifyPersons` with the candidate organizations' ids. `IdentifyPersonsAndOrganizations` and its port `OrganizationIdentificationRetriever` are gone. The rule that searches a person first among the contacts of their organization's candidates stays in the core, in `IdentifyPersons`.
- The sort by temperature reads a projection of Prospecting, never a sort in memory: loading every contact would page in memory, which makes no sense as an account grows. Prospecting keeps, on each contact's follow-up, facts only: since when the account knows the contact, their last conversation, whether an open opportunity names them, and who holds them while they wait to be attached. Three DynamoDB indexes list them (`GSI1`, `GSI2`, and `GSI3`, new on Prospecting's table). The temperature is computed at the query's moment, as the bounds of each temperature's range.
- Prospecting's published `ArrangeContacts` replaces `RankContactsByTemperature`. It pages on the projection, and it also leaves out the contacts to attach another member holds. PersonalData's `SearchContacts` loses its ports `ContactsOthersHold` and `ContactTemperatureRanking`. For a text, the API first asks PersonalData for the ids it finds by name (`WhichContactsAreFoundBy`), then passes them to `ArrangeContacts` as a prefilter. PersonalData does not read every slice before Prospecting is asked: the paging is the projection's. PersonalData then gives the cards of the slice (`ViewPersons`) and what the member may do with the contacts (`ViewContactsIntents`).
- The contacts without a conversation or an open opportunity stay listed, the coldest. Among them, and among the hot ones, the contact Prospecting knew most recently comes first. Within another temperature, the contacts come by their last conversation, the oldest first from the coldest and the latest first from the warmest, then the most recently known first. The newest first is now the contact Prospecting knew most recently.
- Implemented by: `docs/architecture/api.md`, `contexts.md`, `persistence.md`, `tests.md`, `docs/domain/personal-data.md`, `docs/domain/prospecting.md`.

## Amendment of 2026-12-23, Prospecting

The maintainer amends this record again on SO-LEAN/prospecterapp-backlog#648, for Prospecting's views of several contexts.

- A prefilter by ids from another context is not a decision of the core. The primary adapter asks the other context for ids and passes them into the query, which filters, counts and pages on them. This replaces, for such a prefilter, « A filter or a slice on another context's data is still a decision, through a port of the core » (amendment of 2026-12-20).
- `SearchProspectedOrganizations` no longer asks PersonalData or Campaigns. For a text, the API asks PersonalData for the persons it finds by name (`WhichContactsAreFoundBy`) and passes their ids (`personIds`). For tags, the API asks Campaigns for the organizations that carry every chosen tag (`WhichOrganizationsCarryTheseTags`) and passes their ids (`organizationIds`). The query still finds the organizations that name the persons, leaves the text aside when given organizations, and counts these. The ports `FoundContactRetriever` and `TaggedOrganizations` are gone.
- `ListOrganizationContacts` and `ViewWhatIsToProcess` no longer ask PersonalData whether a contact is still known: `KnownContacts` keeps only `isAContactOf`, which decides for `AddContact`. Prospecting forgets a contact on PersonalData's `ContactForgotten`: `DetachForgottenContact` already detached them from their organizations, and `ForgetContactToAttach` now removes a contact to attach. During the delay, `OrganizationContactsComposition` and `AgendaComposition` leave out a contact without a card.
- `ProposeOrganizationToAttach` keeps `ContactEmailRetriever`: the e-mail decides which organization is proposed, and the port refuses a contact the member does not read in clear.
- Implemented by: `docs/architecture/core.md`, `api.md`, `contexts.md`, `persistence.md`, `tests.md`, `docs/domain/prospecting.md`.

## Amendment of 2026-12-24, Campaigns

The maintainer amends this record again on SO-LEAN/prospecterapp-backlog#671, for the search of the organizations by tags.

- Campaigns' `WhichOrganizationsCarryTheseTags` no longer asks Prospecting which organizations the account still prospects. It gives every organization of the account that carries the chosen tags. `TaggableHolders::prospectedAmong` is gone. The port `TaggableOrganizations` stays for the commands `PutTags` and `TakeOffTag`, which refuse an organization the account does not prospect.
- `SearchProspectedOrganizations` first leaves out the given organizations (`organizationIds`) the account no longer prospects, from its own data. It then filters, orders, slices and counts the others, so its slices stay full and its total right, even before Campaigns forgets the tags of an organization no longer prospected. `TaggedOrganizationsComposition` does not change.
- Implemented by: `docs/architecture/core.md`, `api.md`, `contexts.md`, `persistence.md`, `tests.md`, `docs/domain/campaigns.md`, `docs/domain/prospecting.md`.
