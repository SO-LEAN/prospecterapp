# 0256. A public booking page shows its host's taken slots, without saying why

- Date: 2026-12-07
- Type: domain
- Status: Accepted
- Supersedes: for the free slots only that a public page shows, [0153](0153-a-public-booking-link-offers-the-free-slots-of-its-host-says-who-they-are-and-is-limited-by-its-code.md)
- Implemented by: `Booking\Domain\Model\Slot`, `Booking\Domain\Rule\Slots` (formerly `FreeSlots`), `BookingPage::book()`, `ConsultPublicBookingPage`; `GET /api/booking-pages/{code}`; in the SPA, `rowsOf` in `features/booking/slots.ts` and `DaysOfTheRow` on the public page

## Context

Since ADR 0153, a public booking page lists only the free slots. A slot the host is busy at disappears, and a day's column jumps from 9:00 to 9:45 without saying so. Each day also stacks its slots from the top, so 9:00 on Tuesday sits level with 14:00 on Monday, and two windows of a day (ADR 0255) follow each other without a break. A booker cannot read the week at a glance (#546).

## Decision

- The page shows every slot cut from the windows, free or taken. A slot is taken when it overlaps a busy period: an exchange the host still has planned, or an appointment. The `Slots` rule marks it taken instead of removing it.
- A taken slot says only that it is taken: its start and `taken`, never the exchange, the appointment, the booker or why. The page shows it at its place, greyed and disabled.
- Booking a taken slot is still refused (`SlotNotFree`): the page books only a slot that is not taken.
- The SPA lays the days shown on shared rows of hours, on the visitor's clock. The rows are the hours where at least one day shown has a slot. A day with no slot at an hour leaves that cell empty. A row that starts after the previous row's slot ended comes after a gap of half a slot's height. The gap follows the hours, not the windows: two windows that touch but whose hours do not (one-hour slots in 09:00–11:30 and 11:30–14:00, ADR 0255) show a gap between 10:00 and 11:30.

## Consequences

- Anyone holding a link learns when the host is busy over the next 14 days, though never why. A link stays limited by its code (ADR 0153).
- The resource's slots change from a start time to an object, `{start, taken}`. The SPA is the API's only client of this route.
- A day's gap can vanish when another day shown has slots at those hours: the rows are shared by the days shown.

## Alternatives considered

The ticket suggested telling which window each slot belongs to, to place the gap. It lost while planning #546: the ticket's rule is "where the hours follow without touching", which the hours and the slot duration already give.

## Revisit when

A host asks to hide when they are busy, or a booker misreads a taken slot as a refusal.
