# 0263. Business opportunities live in a Sales context, downstream of Prospecting

- Date: 2026-12-10
- Type: domain
- Status: Accepted
- Implemented by: `packages/core/src/Sales`, `packages/core/src/Prospecting/Application/Policy/TrackWonOpportunityPolicy.php`, `apps/api/src/Prospecting/AntiCorruption/SalesWonOpportunities.php`, `apps/api/src/Sales`, `apps/api/src/Opportunities`, `packages/core/src/Prospecting/Application/Organization/NameOrganizations`, `packages/core/src/Prospecting/Contract/Service/NameOrganizations`, `packages/core/features/*-opportunite*.feature`, `docs/domain/sales.md`

## Context

A member follows their deals, not their organizations. The UI/UX audit (v3, Q-01 and Q-02) put a stage on each organization. The maintainer dropped that model on 1 December 2026: once a member imports their companies with their exchanges, every organization would sit in the first column. Like most CRMs, Prospecter now tells apart a prospecting status per organization, derived from its exchanges (a later change), and business opportunities, declared by the member: none, one or several per organization.

An opportunity speaks its own language (stage, daily rate, won, lost). It outlives the prospecting of its organization. No rule asks for immediate consistency between an opportunity and an organization or an exchange.

## Decision

- **A new bounded context, `Sales`**, holds the `Opportunity` aggregate. It replaces the audit's answer to Q-02. Sales is downstream of Prospecting: it asks which organizations an account prospects, which organizations name a contact, and which organization and contact an exchange has. It reacts to the end of an organization's prospecting and to a forgotten contact. Later, only Prospecting's follow-up projection will read the facts Sales publishes (an opportunity opened or won). No Prospecting aggregate depends on Sales, so no cycle enters the code.
- **An opportunity** has a name, the organization the member deals with (the client directly, or the IT services company that offers the mission), an optional end client among the account's organizations, an optional interlocutor among the organization's contacts, a stage, and an optional daily rate (euro cents), start date and duration in days. Its estimated amount is the rate times the days, computed in the core. It keeps the exchange it was opened from, if any. Opened from an exchange, it deals with the first organization that keeps the exchange. An exchange no organization keeps is refused.
- **Stages**, in order: `Discovery`, `Qualification`, `Proposal`, `ClientInterviews`, `Negotiation`. The member moves an opportunity to any stage, forward or back. Won and lost are not stages: the member closes an opportunity won or lost, the loss with its `LossReason` (`Price`, `Timing`, `AnotherCandidateChosen`, `ProjectAbandoned`, `Other`) and an optional comment. The opportunity keeps each stage it entered with its moment, in its state. A closed opportunity is never reopened: the member opens a new one, so the figures stay right. It can still be revised or erased.
- **The end of prospecting.** When the account stops prospecting the organization an opportunity deals with, the opportunity stays, and an open one is lost for `ProjectAbandoned`. When the end client stops being prospected, the opportunity stays open.
- **A forgotten interlocutor** disappears from the opportunity (ADR 0041). The opportunity keeps no personal data: only the contact's id.
- **The links to later exchanges** will live in Sales, on the opportunity.

## Consequences

- Prospecting publishes one more service, `NameOrganizationsService`. The API reads it to name an opportunity's organizations (amendment of 2026-12-12).
- The API, the MCP server and the screens come later, with Sales's table.

## Amendment of 2026-12-11

The maintainer decided to amend this accepted record rather than add a new one. It is a deliberate exception to ADR 0090, which keeps the records immutable. No record settled how Sales stores and reads its opportunities: this amendment does.

- **Sales' table.** Sales keeps its opportunities in its own table, `sales`, with no index. Each account's opportunities sit in its partition (`ACCOUNT#<account>`), one item per opportunity (`OPPORTUNITY#<id>`). The table keeps Sales' outbox and its subscriptions' inbox.
- **Read whole.** The pipeline and the lists of an organization's or a contact's opportunities read the account's partition at once and filter it in the function, as Campaigns reads its campaigns (ADR 0144). An account keeps a few hundred opportunities, open and closed.
- **Counted and summed.** The pipeline shows each stage's count and the sum of its estimated amounts, and twenty of its opportunities at a time after a cursor. It is an exception to ADR 0049, as the search by tags is (ADR 0143).
- **Revisit when** an account keeps thousands of opportunities: the pipeline would then read its open ones through an index, and keep its counts and sums as figures.

## Amendment of 2026-12-12

The maintainer amended this record again on review, in the same exception to ADR 0090. This amendment removed the decision on the name of an organization no longer prospected, its consequence on a rename, and the revisit about names.

- **Organizations' names.** Sales keeps no copy of its organizations' names. An opportunity keeps only their ids, and Sales' core knows no name. The API names them when it answers, through Prospecting's `NameOrganizationsService`, as it names the interlocutors through PersonalData (ADR 0217).
- **An organization Prospecting no longer knows** (its prospecting stopped, or it was erased) has no name. The screens show it as « Entreprise qui n'est plus suivie ». A closed opportunity then matters only for the figures and for reading it, and its own name says what it was about.

## Amendment of 2026-12-14

The maintainer amended this record again, in the same exception to ADR 0090, for Prospecting's prospecting status (ADR 0103).

- **The facts name the organization.** `OpportunityFactsChanged` (`.v2`) and `ListOpportunityFactsService` carry the id of the organization the opportunity deals with. The terminal fact still names it, as the erasure (`OpportunityErased`, `.v2`) does. `.v1` of both is still read, without an organization.
- **Prospecting reads them.** Its follow-up projection is the only one that reads Sales' facts, as the decision foresaw. It reacts to an opportunity won or erased (`TrackWonOpportunityPolicy`), and its rebuild reads them through its anticorruption layer (`App\Prospecting\AntiCorruption\SalesWonOpportunities`). No Prospecting aggregate depends on Sales, so no cycle enters the code.

## Alternatives considered

The developer and the architect weighed these while planning the ticket:

- A stage on each organization (the audit's Q-01 and Q-02). Rejected by the maintainer: imported organizations would all sit in the first column, and an organization may bring several deals.
- Prospecting publishes an integration event carrying the organization's name when its prospecting stops. Rejected: its domain event would carry a name, and an event carries identities only.
- `OrganizationFactsChanged` carries the name, and Sales keeps each organization's latest name. Rejected: it means a new version of a published fact, and a Sales subscription to every fact of an organization with opportunities, to avoid a stale name in a rare case.
- The opportunity keeps its organizations' names as Prospecting gives them when it is opened or revised, and shows the kept name once the organization is no longer prospected. Built first, then dropped by the maintainer on review: Sales kept a copy of names it does not own, for a case a label covers.

## Revisit when

On an opportunity whose organization they no longer prospect, members no longer see that organization's name.
