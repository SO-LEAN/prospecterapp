# 0246. The contacts and organizations lists load their next slice at their end

- Date: 2026-12-01
- Type: architecture
- Status: Accepted
- Supersedes: for the front's « Charger plus » on the contacts and organizations lists, [0049](0049-lists-in-slices-after-a-cursor.md)
- Implemented by: `apps/front/src/shared/hooks/use-next-slices.ts`, `apps/front/src/shared/ui/continuous-list.tsx`, `ARRIVAL_MOTION` in `apps/front/src/shared/ui/motion.ts`, the contacts and organizations list routes

## Context

The contacts list and the organizations table asked the member to press « Charger plus » for each next slice (ADR 0049). The maintainer wants them to continue by themselves once the member reaches the bottom, with a short animation. The API's slices stay as they are: a cursor, a `next` link, no page number and no total.

## Decision

- A `ContinuousList` wraps the table. An element under the table is watched by an `IntersectionObserver`, 200 px ahead of the viewport's bottom. While it is in view, the list asks for the next slice, one at a time, so a tall screen fills itself. A slice that fails stops these reads.
- The focus reaching the last loaded row asks for the next slice too. Both tables already move the focus from row to row on ↓ and J, so the keyboard continues the list without any change to the tables.
- « Charger plus » stays for screen readers. It is hidden from sight until it takes the focus, and it shows once a slice failed, to ask again. A polite status says « Chargement… » while a slice loads, and « Fin de la liste » once nothing follows.
- The rows a next slice adds fade in as they rise 4 px, in 220 ms on the enter curve (`ARRIVAL_MOTION`, through the Web Animations API). The first slice and a new search do not animate. Under the system's « réduire les animations », the rows arrive with no animation at all.
- The rest of ADR 0049 stays in force. The activity feeds keep « Voir plus ». The map reads a search's slices by itself. The « À localiser » panel and the campaigns' contact pickers keep their « Charger plus ».

## Consequences

- The member scrolls or moves down without stopping at each slice of 20.
- A member who scrolls a list to its end reads all of the account's slices, as pressing « Charger plus » again and again did.
- The focus rule reads the rows as the table's last `tbody > tr`: a list that is not a table would need its own rule.

## Alternatives considered

- Each table telling the route that its last row became active (a prop of `OrganizationsTable` and `ContactsTable`). It lost because the tables' rows already take the focus, and because another branch was changing `contacts-table.tsx` at the same time.

## Revisit when

A list other than a table has to continue by itself, or members find that the lists read too much while they scroll.
