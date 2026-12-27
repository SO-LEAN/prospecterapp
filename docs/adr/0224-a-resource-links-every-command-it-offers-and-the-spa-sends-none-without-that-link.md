# 0224. A resource links every command it offers, and the SPA sends none without that link

- Date: 2026-11-29
- Type: architecture
- Status: Accepted
- Implemented by: the `startProspecting` link of `GET /api/organizations` (`OrganizationPageLinksResource`), the links of each found organization (`OrganizationSummaryLinksResource`, `OrganizationPagePresenter`) and of the proposed organization (`ProposedOrganizationPresenter`), the organization's `tag` link (`OrganizationResourcePresenter`); in the SPA, « Nouveau » (`app/layout/new-menu.tsx`), the organizations list, `OrganizationChoice`, the new organization's tags (`useTagTheNewOrganization`), the contacts section (`contacts-section.tsx`) and the dialog that attaches a contact (`attach-dialog.tsx`); checked by `tests/Architecture/EveryCommandIsOfferedByALinkTest` in the API and by `src/test/the-links-served.ts` in the SPA's tests

## Context

The SPA and an AI through the MCP read the same resources and follow their `_links` (ADR 0027, 0081). An analysis of the backlog's ticket #337 listed every command the API takes and every command the SPA sends. All but four routes were offered by a link. One of them, `POST /api/organizations`, was a real gap: the organizations list carried only `self` and `next`, while the contacts list carried `collect` and the campaigns list `prepare`. No link offered the MCP's `start-prospecting` tool either. On the SPA's side, about nineteen gestures deduced their command: from another resource's link (a read link, a navigation link, another command's link), from the data itself, or from no link at all. For instance, « Nouveau contact » on an organization's page read `addContact`, the link that attaches a person already known. A command that followed another one, such as tagging the organization just created, read no link on what the first one answered.

## Decision

The maintainer validated this rule on #337:

- A resource carries a link for every command it offers, even one that is always possible. The command acts on that resource: on the instance its path names, or on its collection for a creation (`collect` on the contacts, `prepare` on the campaigns, `startProspecting` on the organizations). It may also act on a resource that the resource embeds or lists (each contact of an organization's contacts carries `noteToDo`).
- A command that follows another one reads its link on what the first one answers: the exchange just noted for its files, the organization just created for its tags.
- The SPA sends a command only through the link of the resource the command acts on, read on the object shown or on the answer of the command before it. It never sends it through another resource's link, nor on the data itself.
- Out of this rule: the public Booking routes, the Google push (`api_gmail_notifications`) and the code that Google sends back (`api_me_connections_google_connect`, which follows `connectGoogle` or `reconnect`). Preparing an upload (`api_uploads_prepare`) is one step of attaching a file, which `attachFile` offers.

The record stays `Proposed` until the automatic check is in place: an architecture test of the API and a shared API double for the SPA's tests (backlog ticket #403).

Amended on 2026-12-10: the new organization's tags stay a second command. The form sends `StartProspecting`. It then sends `PutTags` through the `tag` link on the organization that `StartProspecting` answers. No command creates and tags at once. Such a command was weighed and dropped, for three reasons:

- it would change two aggregates in two contexts, where a use case changes only one (`core.md`, ADR 0042, 0243);
- Prospecting would have to know Campaigns' tags, while Campaigns is downstream of Prospecting, and Prospecting uses none of Campaigns (ADR 0138). Without that knowledge, Prospecting could not refuse an automatic or invalid tag before the creation. A Campaigns reaction to the creation would tag later, and nobody would see its refusal;
- its endpoint would carry two business intents, where each endpoint carries one (ADR 0025).

When `PutTags` is refused after the creation, the organization stays, and the member is told that it was created without its tags. They put them on its card. This amendment confirms the decision and leaves it unchanged. It is a deliberate exception to ADR 0090, which keeps the records immutable.

## Consequences

- This first change applies the rule to starting to prospect and attaching a contact. Its choices are:
  - The organizations list links `startProspecting` for every prospector. Each found organization links itself and `addContact`. The proposed organization does the same. `addContact` depends only on the right to manage personal data, which its controller requires: every state of an organization offers it, so the presenters check the role (`IntentLinks::holds`), and the core's read models carry no new intents.
  - The dashboard's markers are found organizations too, but the map offers no command: they carry no links.
  - The organization links `tag`, so the form that starts prospecting tags the new organization through the organization that the creation answers.
  - Collecting a contact acts on the contacts collection: an organization's page reads the `collect` link of `GET /api/contacts`, which PersonalData decides, as « Nouveau » does. No new collect link is added on the organization.
- The other gestures of #337's inventory follow in their own tickets (#400 for the tags, #401 for the exchanges, #402 for the campaigns, the booking page and the connectors).
- A gesture that reads the wrong link of a resource that also carries the right one stays out of reach of the automatic check. Its screen test proves that the gesture is hidden without its link.

## Alternatives considered

For the check, #337 weighed a rule that each hook takes the link it follows, with an ESLint rule refusing mutations elsewhere. It lost because nothing would check that the link comes from the right resource.

## Revisit when

A command must be sent without a resource to read its link from, as the routes out of the rule are.
