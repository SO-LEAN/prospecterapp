# 0249. The records' activity feeds load their next slice at their end

- Date: 2026-12-01
- Type: architecture
- Status: Accepted
- Supersedes: for the activity feeds' « Voir plus », [0246](0246-the-contacts-and-organizations-lists-load-their-next-slice-at-their-end.md) and [0049](0049-lists-in-slices-after-a-cursor.md)
- Implemented by: `ContinuedPart` in `apps/front/src/features/exchanges/components/activity-feed.tsx`, the `rows`, `saysItsEnd` and `className` of `apps/front/src/shared/ui/continuous-list.tsx`, the `rows` of `apps/front/src/shared/hooks/use-next-slices.ts`

## Context

ADR 0246 made the contacts and organizations lists continue by themselves, and kept « Voir plus » on the activity feeds of a contact's and an organization's card. The maintainer found the two behaviours inconsistent: a feed should continue by itself, as the lists do. A feed is not a table. It has two parts that come in slices, « À venir » and « Passés », with the to-dos between them. Its parts sit on the timeline's rule.

## Decision

- Each part of a feed that comes in slices, « À venir » and « Passés », continues by itself, with the mechanism of ADR 0246: `ContinuousList` around its lines. « Voir plus » is removed.
- A `ContinuousList` names its rows with a selector, `tbody > tr` by default. A feed's part passes `:scope > ol > li`: the items of its own list, never those of a list nested in a line. The focus rule and the arrival animation read these rows.
- A feed's part says « Chargement… » on the timeline's rule, where its lines' days start. It does not say « Fin de la liste », since another part may follow it. Its hidden « Charger plus » stays for screen readers, on the rule too.
- The feed narrowed to the exchanges to redact continues the same way.

## Consequences

- The member reads a record's whole history by scrolling, without a button at each slice.
- « À venir » comes first. Its end shows again each time one of its slices arrives, so the to-dos and the past exchanges come below it only once the whole « À venir » part has loaded. A record with many exchanges to come reads them all before its past.
- A list that is neither a table nor a feed passes its own selector.

## Alternatives considered

None was weighed: the ticket asked for the feeds to continue like the lists.

## Revisit when

A record's « À venir » part gets so long that reading it whole delays its past, or a feed gets a part that should keep loading on demand.
