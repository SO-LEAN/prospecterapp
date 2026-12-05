# 0253. A host chooses their slots' duration, 15, 30 or 60 minutes

- Date: 2026-12-05
- Type: domain
- Status: Accepted
- Supersedes: for the slots' 15 minutes, [0153](0153-a-public-booking-link-offers-the-free-slots-of-its-host-says-who-they-are-and-is-limited-by-its-code.md)
- Implemented by: `Booking\Domain\Model\SlotDuration`, `BookingPage::chooseSlotDuration()`, `ChooseSlotDuration`, `FreeSlots`, `Appointment::minutes()`; `PATCH /api/me/booking-page/slot-duration`, the MCP tool `set-booking-slot-duration`; in the SPA, the booking settings' slot duration card

## Context

Since ADR 0153, a booking page's slots last 15 minutes. A host who needed half an hour or an hour with a booker had to have them book several slots, or had to plan the exchange again after the booking (#524). Each window had to hold a 15-minute slot, and an appointment always lasted 15 minutes.

## Decision

- A booking page's slots last 15, 30 or 60 minutes. One duration holds for the whole page, not one per window or per channel. A page's slots last 15 minutes until its host chooses another duration.
- Any other duration is refused, and the refusal names the minutes.
- Each window holds at least one slot of the duration. A duration that one of the current windows cannot hold is refused, and so is a window too short for the chosen duration (`WindowTooShort`, which names the minutes).
- The slots are cut from each window's start: a window from 14:15 offers one-hour slots at 14:15 and 15:15. What remains of a window, shorter than a slot, is not offered.
- A slot is free only when no planned exchange overlaps any of its minutes.
- A booked appointment lasts the page's duration at the time of the booking, and keeps it when the host changes the duration later.

## Consequences

- The held slot's key stays its start (`SLOT#<start>`). Two bookings of the same slot never both pass. If the host changes the duration while someone books, two overlapping bookings with different starts can both pass. That race is accepted.
- An appointment stores its minutes. The items written before read 15, as do the pages without a chosen duration.
- The appointments' look-back covers the longest duration, one hour.

## Alternatives considered

None were weighed.

## Revisit when

Hosts ask for a duration per window or per channel, or for a duration off the list.
