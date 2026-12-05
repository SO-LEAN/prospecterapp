# 0250. My account offers the creations my roles allow

- Date: 2026-12-05
- Type: architecture
- Status: Accepted
- Supersedes: for the creations, the rule of [0224](0224-a-resource-links-every-command-it-offers-and-the-spa-sends-none-without-that-link.md) that the SPA never sends a command through another resource's link
- Implemented by: `App\Me\MyCreations`, `MyCreationLinksResource` and the `startProspecting`, `collect` and `prepare` links of `AccountLinksResource`; the role `ROLE_PERSONAL_DATA` on `CollectContactController` and `CollectContactTool`; in the SPA, « Nouveau » (`app/layout/new-menu.tsx`) and the pages `/organizations/new`, `/contacts/new` and `/campaigns/new`

## Context

ADR 0224 puts each creation's link on its collection: `startProspecting` on the organizations, `collect` on the contacts, `prepare` on the campaigns. To know what to offer, « Nouveau » read the campaigns list and the organizations' and contacts' first slices, only to find those links. The page « Nouvelle organisation » read nothing: opened from a bookmark, it showed its form to a member without the right, and the API refused only on submit. `GET /api/me`, which the shell reads once as the SPA opens, carried only `self` and the changes to my account.

Recording a contact needed the right to manage personal data, but its controller required only `ROLE_PROSPECTOR`: PersonalData's core refused the rest. A link decided from the roles would then have decided that right outside its owner (ADR 0081).

## Decision

The maintainer decided on #518:

- My account, `GET /api/me`, links the creations that act on a collection: `startProspecting`, `collect` and `prepare`. Each link shows only while I hold the roles its controller requires. The collections keep their own links.
- « Nouveau » and the creation pages send these commands through my account's links. A creation page opened directly says that the member may not create, and shows no form.
- `POST /api/contacts` also declares `#[IsGranted(User::PERSONAL_DATA)]`, as ADR 0081 asks of the intents that need that right. The core keeps its own refusal.
- Noting a to-do, or noting or planning an exchange, acts on the contact or the organization the member chooses first. No single link can offer it, so my account does not. The chosen one's own link offers it (`noteToDo`, `noteExchange`, `planExchange`), as before.
- My account carries no read or navigation link for now.

## Consequences

- The shell reads no list to build « Nouveau »: the menu waits for my account only.
- A member without the right to manage personal data who records a contact gets `roleNotAllowed` from the API, no longer `personalDataManagersOnly` from the core.
- The automatic check of ADR 0224 (#403) reads the creations on my account.

## Alternatives considered

- For the to-do, the maintainer weighed a new `POST /api/to-dos` with the contact or the organization in its body, which my account would link. It would add a command route, its tool and its tests for a gesture the chosen one already offers.
- For `collect`, a PersonalData query giving the reader's intents on the contacts, without searching them, which my account would compose. It changes the core for a right that ADR 0081 already puts on the controller.

## Revisit when

My account becomes the entry point that links every resource the member reaches.
