# 0255. A day holds several booking windows that do not overlap

- Date: 2026-12-06
- Type: domain
- Status: Accepted
- Supersedes: for one window a day at most, [0148](0148-the-booking-context-keeps-the-booking-page-of-each-member-its-link-a-random-code-the-api-draws.md)
- Implemented by: `Booking\Domain\Model\WeeklyWindows`, `Window::overlaps()`, `OverlappingWindows`, `FreeSlots`; `PATCH /api/me/booking-page/windows`, the MCP tool `set-booking-slots`; in the SPA, the booking settings' windows card

## Context

Since ADR 0148, a booking page holds one window a day at most (`TwoWindowsOnADay`). A host who is free at lunchtime and in the evening, from 12:00 to 14:00 and from 18:00 to 20:00, had to offer one of the two, or the whole afternoon between them (#525). ADR 0148 named this need as the signal to revisit it.

## Decision

- A day holds several windows. A day's windows do not overlap (`OverlappingWindows`, « A day's windows must not overlap », which names the day).
- Windows are half open: a window that ends as another starts does not overlap it. So 09:00–12:00 and 12:00–14:00 are accepted.
- Two windows that touch stay two windows. Each window is cut into slots from its own start (ADR 0253), and the free slots of a day are those of each of its windows, in the order of their hours.
- The page keeps a day's windows ordered by their hours.

## Consequences

- The host sets their week as before, all at once. The stored windows were already a list, so no item changes.
- Touching windows are not merged, which has a cost: with one-hour slots, 09:00–11:30 and 11:30–14:00 offer 09:00, 10:00, 11:30 and 12:30, while a single window from 09:00 to 14:00 would also offer 11:00. A host who wants the merged slots sets one window.
- The SPA lists each day's windows, adds one and removes one.

## Alternatives considered

Merging touching windows into one before cutting the slots was weighed while planning #525. It lost because the host would no longer find the windows they set, and because the cut of each window from its own start (ADR 0253) stays the only rule.

## Revisit when

Hosts ask for touching windows to be merged, or for a slot duration per window.
