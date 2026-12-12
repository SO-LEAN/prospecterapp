# 0263. Business opportunities live in a Sales context, downstream of Prospecting

- Date: 2026-12-10
- Type: domain
- Status: Accepted
- Implemented by: `packages/core/src/Sales`, `apps/api/src/Sales`, `apps/api/src/Opportunities`, `packages/core/src/Prospecting/Application/Organization/NameOrganizations`, `packages/core/src/Prospecting/Contract/Service/NameOrganizations`, `packages/core/features/*-opportunite*.feature`, `docs/domain/sales.md`

## Context

A member follows their deals, not their organizations. The UI/UX audit (v3, Q-01 and Q-02) put a stage on each organization. The maintainer dropped that model on 1 December 2026: once a member imports their companies with their exchanges, every organization would sit in the first column. Like most CRMs, Prospecter now tells apart a prospecting status per organization, derived from its exchanges (a later change), and business opportunities, declared by the member: none, one or several per organization.

An opportunity speaks its own language (stage, daily rate, won, lost). It outlives the prospecting of its organization. No rule asks for immediate consistency between an opportunity and an organization or an exchange.

## Decision

- **A new bounded context, `Sales`**, holds the `Opportunity` aggregate. It replaces the audit's answer to Q-02. Sales is downstream of Prospecting: it asks which organizations an account prospects and their names, which organizations name a contact, and which organization and contact an exchange has. It reacts to the end of an organization's prospecting and to a forgotten contact. Later, only Prospecting's follow-up projection will read the facts Sales publishes (an opportunity opened or won). No Prospecting aggregate depends on Sales, so no cycle enters the code.
- **An opportunity** has a name, the organization the member deals with (the client directly, or the IT services company that offers the mission), an optional end client among the account's organizations, an optional interlocutor among the organization's contacts, a stage, and an optional daily rate (euro cents), start date and duration in days. Its estimated amount is the rate times the days, computed in the core. It keeps the exchange it was opened from, if any. Opened from an exchange, it deals with the first organization that keeps the exchange. An exchange no organization keeps is refused.
- **Stages**, in order: `Discovery`, `Qualification`, `Proposal`, `ClientInterviews`, `Negotiation`. The member moves an opportunity to any stage, forward or back. Won and lost are not stages: the member closes an opportunity won or lost, the loss with its `LossReason` (`Price`, `Timing`, `AnotherCandidateChosen`, `ProjectAbandoned`, `Other`) and an optional comment. The opportunity keeps each stage it entered with its moment, in its state. A closed opportunity is never reopened: the member opens a new one, so the figures stay right. It can still be revised or erased.
- **The end of prospecting.** When the account stops prospecting the organization an opportunity deals with, the opportunity stays, and an open one is lost for `ProjectAbandoned`. When the end client stops being prospected, the opportunity stays open.
- **The name of an organization no longer prospected.** The opportunity keeps the names of its organizations as Prospecting gives them when the opportunity is opened or revised (`NameOrganizationsService`). Reading an opportunity shows Prospecting's current name while the organization is prospected, and the kept name afterwards.
- **A forgotten interlocutor** disappears from the opportunity (ADR 0041). The opportunity keeps no personal data: only the contact's id.
- **The links to later exchanges** will live in Sales, on the opportunity.

## Consequences

- Prospecting publishes one more service, `NameOrganizationsService`.
- A rename in Prospecting after the opportunity's last opening or revision, followed by the end of prospecting, leaves the older name.
- The API, the MCP server and the screens come later, with Sales's table.

## Amendment of 2026-12-11

The maintainer decided to amend this accepted record rather than add a new one. It is a deliberate exception to ADR 0090, which keeps the records immutable. The amendment adds the persistence and the reading of the opportunities, which no record settled.

- **Sales' table.** Sales keeps its opportunities in its own table, `sales`, with no index. Each account's opportunities sit in its partition (`ACCOUNT#<account>`), one item per opportunity (`OPPORTUNITY#<id>`). The table keeps Sales' outbox and its subscriptions' inbox.
- **Read whole.** The pipeline and the lists of an organization's or a contact's opportunities read the account's partition at once and filter it in the function, as Campaigns reads its campaigns (ADR 0144). An account keeps a few hundred opportunities, open and closed.
- **Counted and summed.** The pipeline shows each stage's count and the sum of its estimated amounts, and twenty of its opportunities at a time after a cursor. It is an exception to ADR 0049, as the search by tags is (ADR 0143).
- **Revisit when** an account keeps thousands of opportunities: the pipeline would then read its open ones through an index, and keep its counts and sums as figures.

## Alternatives considered

The developer and the architect weighed these while planning the ticket:

- A stage on each organization (the audit's Q-01 and Q-02). Rejected by the maintainer: imported organizations would all sit in the first column, and an organization may bring several deals.
- Prospecting publishes an integration event carrying the organization's name when its prospecting stops. Rejected: its domain event would carry a name, and an event carries identities only.
- `OrganizationFactsChanged` carries the name, and Sales keeps each organization's latest name. Rejected: it means a new version of a published fact, and a Sales subscription to every fact of an organization with opportunities, to avoid a stale name in a rare case.

## Revisit when

Members rename organizations they deal with before stopping their prospecting, and miss the new name on the closed opportunities.
