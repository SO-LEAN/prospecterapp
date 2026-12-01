# 0245. A member goes back to a card through recent cards and a back key, not in-app tabs

- Date: 2026-12-01
- Type: architecture
- Status: Accepted
- Implemented by: `apps/front/src/app/layout/recently-viewed.ts`, `command-palette.tsx`, `global-shortcuts.ts`, `sign-out.tsx`, the organization's and the contact's card routes

## Context

A member opens a card in a hurry, then wants to get back to the card they were reading. The cards' « Retour » button, the browser's Alt ←, Ctrl+click for a new browser tab and the ⌘K palette's search already exist. Nothing listed the cards viewed recently, and the application had no back key of its own.

The maintainer weighed tabs inside the application and kept them out. Linear, Superhuman and Notion answer the same need with a recent history in their palette and a back key.

Each browser tab signs in alone, on purpose: several members can work side by side in one browser.

## Decision

- With nothing typed, the ⌘K palette offers the cards the browser tab viewed recently, the latest first, before the pages: at most five, each once.
- The tab keeps them in `sessionStorage`, with no server. Each entry holds the card's kind and id only. The palette reads each card's name through the query its page makes. So a renamed card shows its new name, and a card the API no longer serves, such as a forgotten contact, is left out. No personal data stays in the browser's storage.
- The list belongs to the tab, like the session. Signing out forgets it, so another member signing in the same tab never sees it.
- « [ » goes back in the tab's history, as the cards' « Retour » does. The router's scroll restoration puts the page back where the member left it. On the page the tab opened on, « [ » does nothing, so it never leaves the application. The help lists it, and recalls the browser's Alt ←.

## Consequences

- The member finds a card again without a tab bar to manage, from any page.
- Two browser tabs keep two lists. A new tab starts with none.
- Opening the palette reads each recent card that the cache no longer holds: at most five reads.
- A card read before a reload shows only once the API answers again.

## Alternatives considered

- Tabs inside the application: the maintainer weighed and refused them, as the tools named above did.
- A history kept on the server, shared by the member's tabs and devices: the ticket ruled it out, since each tab is its own session.

## Revisit when

Members ask for their recent cards across tabs or devices, or a list of five proves too short.
