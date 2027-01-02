# Booking

Each member's booking page: when they may be booked, how, and the public link they give to whoever they want. It is the only part of Prospecter read without signing in (ADR 0148, 0153). Code: `packages/core/src/Booking`.

## The wall

![Booking's event storming wall](../event-storming/booking/wall.svg)

Each lane alone: [Appointment](../event-storming/booking/appointment.svg), [Booking page](../event-storming/booking/booking-page.svg), [Public link](../event-storming/booking/public-link.svg). The wall is drawn from the code (`make event-storming`, `docs/architecture/event-storming.md`). Its interactive page is served under `/docs/event-storming/booking/`: https://prospecter.localhost/docs/event-storming/booking/ locally, the same path on an instance that serves the documents.

## Language

- **Host**: the member who owns the booking page, the one who is booked.
- **Booking page** (`BookingPage`): one per member, identified by the member and theirs alone. The member's first action on it sets it up (`BookingPageSetUp`); until then it is closed and empty.
- **Window** (`Window`): when the host may be booked on a day of the week (`Weekday`), from a time to a later one (`WallClockTime`, HH:MM on the host's clock).
  - Both times fall on the quarter hour (`WindowOffTheQuarterHour`).
  - A window holds at least one slot of the page's duration (`WindowTooShort`, « A window must last at least 30 minutes », which names the minutes).
  - A day holds several windows, ordered by their hours. They do not overlap (`WeeklyWindows`, `OverlappingWindows`, « A day's windows must not overlap », which names the day). Two windows that touch, one ending as the other starts, do not overlap (ADR 0255).
- **Host time zone** (`HostTimeZone`): the IANA name of the clock the windows are set on (`UnknownTimeZone` otherwise). A deprecated name is accepted, since a browser may still send it. The slots are computed in it.
- **Public holiday**: a day the host's account does not work, by its region, as Accounts says (ADR 0248). The host may not be booked on it, whatever their windows. A school holiday takes no slot away.
- **Inactive period** (`InactivePeriod`): days the host may not be booked, whatever their windows. It runs from a first day to a last day, both included (YYYY-MM-DD). The last day is on or after the first (`PeriodEndsBeforeItStarts`). It has no label.
- **Channel** (`Channel`): how a booker meets the host, a call or a video call. The offered channels (`OfferedChannels`) list each channel once.
- **Open** or **closed**: whether the public link offers slots.
- **Code** (`BookingCode`): the public link's code. It is 22 random base-62 characters, at least 128 bits, drawn by the API (`InvalidBookingCode` for anything else). It is never derived from the host.
- **Slot duration** (`SlotDuration`): how long each slot of the page lasts, 15, 30 or 60 minutes. One duration holds for the whole page. Its slots last 15 minutes until its host chooses (ADR 0253).
- **Slot**: a period when the host may be booked. It lasts the page's slot duration. The slots are cut from each window's start: a window from 14:15 offers one-hour slots at 14:15 and 15:15. What remains of a window, shorter than a slot, is not offered. Two windows that touch stay two windows: 09:00–11:30 and 11:30–14:00 offer one-hour slots at 09:00, 10:00, 11:30 and 12:30. A slot is **free** when no exchange the host still has planned overlaps it. Such an exchange is a **busy period** (`BusyPeriod`), half open: an exchange that ends as a slot starts leaves the slot free. A slot that a busy period overlaps is **taken** (`Slot`). The public page shows it, but nobody can book it, and nothing says why it is taken (ADR 0256).
- **Suspended**: an open page whose calendar is not connected. It offers nothing until the calendar is connected again (`BookingSuspension`).
- **Host identity**: who the host is to the bookers: their name, their picture, and their account's corporate name and logo. Booking names the host by their id, and the API composes their identity (ADR 0217).
- **Booker** (`Booker`): the person who books a slot, as they describe themselves. They give their first name, last name, phone (E.164) and e-mail. All four are required (`IncompleteBooker`, « A booker must give their first name, last name, phone number and e-mail address »).
- **Appointment** (`Appointment`): a host's slot that a booker booked through the public link, by a channel, about a subject if any. It lasts the page's slot duration at booking time, and keeps it when the host later chooses another. It holds its slot until the slot ends or the appointment's exchange is erased. It also holds the identity the client gives the booker, which the booker takes if nobody in the account is them.

## Rules

- The host sets their week's windows all at once, in their clock's time zone. The new windows replace the old ones (`SetWeeklyWindows`).
- The host adds an inactive period (`AddInactivePeriod`) and removes one (`RemoveInactivePeriod`). Removing one they do not have is refused (`UnknownInactivePeriod`). The host may not be booked on the period's days, bounds included (`BookingPage::isUnavailableOn()`).
- The host chooses their slots' duration (`ChooseSlotDuration`): 15, 30 or 60 minutes. Any other is refused (« Slots last 15, 30 or 60 minutes », which names the minutes). A duration that one of their windows cannot hold is refused too (`WindowTooShort`), and so is a window too short for the chosen duration (`SetWeeklyWindows`).
- The host chooses the channels they offer (`OfferChannels`). An open page offers at least one (`NoChannelOffered`, « Booking must offer at least one channel »).
- The host opens their page (`OpenBooking`) only under two conditions:
  - their calendar is connected, since the calendar invites the booker (`NoConnectedCalendar`, « Booking needs a connected calendar to invite the booker »). A connection waiting to be reconnected is not connected;
  - the page offers a channel.

  A page without windows still opens, and offers no slot. The first opening gives the page the code the API drew. A page opened again keeps its link.
- The host closes their page at once (`CloseBooking`): the public link offers nothing, and the settings are kept. A page opens only while closed and closes only while open (`BookingPagePossibilities`).
- Once an administrator removes a member from the account, their page closes the same way (`CloseTheRemovedHostsBookingPolicy`, `CloseTheRemovedHostsBooking`; ADR 0075). A member without a page, or whose page is closed already, leaves nothing to do. The appointments already booked stay: the administrator read them before removing the member. A member invited back finds their page closed.
- The host changes the link of a page that has one (`ChangeBookingLink`). It is refused before the first opening (`BookingPageWithoutLink`). The newly drawn code replaces the link, and the old one leads nowhere.
- The host views their page on their own clock (`ViewMyBookingPage`):
  - its windows and their time zone;
  - the inactive periods not ended before the day of viewing, soonest first;
  - its channels and its code;
  - whether it is open, whether their calendar is connected, and whether it is suspended;
  - what it offers.
- Anyone holding a link views the page it leads to at a given moment, without signing in (`ViewPublicBookingPage`). They see:
  - who the host is, with their account's logo when it has one, their channels and their time zone. Booking names the host by their id. The API composes who they are from Accounts and PersonalData (`PublicHostComposition`, ADR 0217);
  - the 14 days from the day after the viewing, on the host's clock, each with its slots (`Slots`), and how long each slot lasts. The slots are the windows cut by the page's slot duration, none on an inactive period's day or on a public holiday of the host's account. A slot that an exchange the host still has planned overlaps for any of its minutes is taken. A taken slot gives only its start and that it is taken: no exchange, appointment, name or reason (ADR 0153, 0253, 0256).

  A code no page currently has, a closed page and a suspended page all get the same answer: no slot, nothing about the host, not even why.

- A link preview robot that reads a link gets its card (`ViewPublicBookingCard`, ADR 0259). The card of a link that offers slots presents its host: their name, picture and organization, their account's logo, the slots' duration and the channels. Booking names the host by their id, and the API composes who they are, as for the page. It shows no slot, since the platforms keep a preview for days. A link that offers nothing names nobody: it gets the site's card. The API writes the host's card in the host's language.

- The link of a host who may not hold the contacts their bookers become, a member without the right to manage personal data, offers nothing and books nothing (`LinkAvailability`, ADR 0146, 0164).
- Anyone holding a link books a slot without signing in (`BookSlot`, ADR 0164), through the page the link leads to (`BookingPage::book`, an `AppointmentRequest` against the `HostAgenda`):
  - a link offering nothing books nothing (`BookingUnavailable`, « This booking link offers no slots »);
  - a channel the page does not offer is refused (`ChannelNotOffered`);
  - so is a slot the page does not offer (one on a public holiday included), a taken slot, or one another booker took meanwhile (`SlotNotFree`, « This slot was just taken »);
  - a booker who already has an upcoming appointment with the host is told when it is, on the host's clock. The booker is recognized by the same e-mail, whatever its letter case (`AlreadyBooked`, « You already have an appointment »);
  - the booking may name the language the booker reads the page in, French or English (`LanguageNotOffered` otherwise). The appointment keeps it, and `ViewAppointmentsService` publishes it: the invitation that Connectors writes for the booker follows it.

  A host's upcoming appointments are busy periods, just like their exchanges (`BusyPeriods`): a booked slot is taken. The booking becomes an exchange the host planned, with one of the account's contacts or a contact to attach (`docs/architecture/contexts.md`). The contact is the one who has the booker's e-mail. Otherwise, it is a new contact to attach made from what the booker typed, even when their phone is a contact's (PersonalData, ADR 0199). Its event in the host's calendar invites the address the booker typed, the one the confirmation page announces, and Google tells them of each change (Connectors, ADR 0175).
- An appointment lives as long as the exchange it became (ADR 0171). When the exchange is erased, by the host or with its organization, the appointment is forgotten (`ForgetAppointmentOfErasedExchange`): its slot is free again and its booker has no upcoming appointment. This is a system reaction: the appointment records `AppointmentForgotten` before the repository removes it, without a member (ADR 0231). A cancelled exchange keeps its slot taken until the slot ends.

## What it publishes

`SlotBooked` (the appointment, the account, the host, the booker's identity) and the `ViewAppointmentsService` service (what was booked, by whom, and in which language). PersonalData and Prospecting read them to identify the booker and plan the exchange (ADR 0164). Its other domain events (`WindowsSet`, `InactivePeriodAdded`, `InactivePeriodRemoved`, `SlotDurationChosen`, `ChannelsOffered`, `BookingOpened`, `BookingClosed`, `BookingLinkChanged`) stay inside the context.

It reads:

- a member's account and their right on personal data from Accounts (`Hosts`, `ViewMembersService`);
- whether their calendar is connected from Connectors (`ConnectedCalendars`, `WhichHaveAConnectedCalendarService`);
- their account's public holidays from Accounts (`AccountHolidays`, `ViewPublicHolidaysService`), for the year of the viewing and the next: the 14 days never reach further (`HostHolidays`);
- the exchanges they still have planned from Prospecting (`HostAgendas`, `ViewPlannedExchangesService`), asked from 8 hours before the viewing, the longest exchange Prospecting plans. Booking decides how long each one keeps the host busy: its duration, or 15 minutes when it has none (`PlannedExchange`).

It forgets an appointment on its exchange's terminal fact (`ExchangeFactsChanged`, ADR 0171). It closes a removed member's page on `MemberRemoved` (ADR 0075).

## Features

`regler-mes-plages`, `choisir-la-duree-de-mes-creneaux`, `ajouter-une-periode-inactive`, `proposer-des-canaux`, `activer-et-couper-ma-prise-de-rendez-vous`, `changer-de-lien`, `consulter-ma-prise-de-rendez-vous`, `consulter-une-page-de-prise-de-rendez-vous`, `consulter-la-carte-d-un-lien-de-rendez-vous`, `reserver-un-creneau`, `liberer-le-rendez-vous-d-un-echange-efface`. Each is tagged with the use cases it describes.

## In the code

- `src/Booking/Domain`:
  - `BookingPage`, `Window`, `WeeklyWindows`, `Weekday`, `WallClockTime`, `HostTimeZone`, `InactivePeriod`, `InactivePeriodId`, `BookerId`, `Channel`, `OfferedChannels`, `SlotDuration`, `BookingCode`, `BookingPageIntent`, `Availability`, `BusyPeriod`, `BookableDay`, `Slot`, `Booker`, `Appointment`, `AppointmentId`; `AppointmentRequest`, `HostAgenda`;
  - the services `BusyPeriods`, `HostHolidays` and `LinkAvailability`;
  - the rules `BookingPagePossibilities`, `Slots`, `BookingSuspension`;
  - the repositories `BookingPageRepository` and `AppointmentRepository`;
  - the ports `Hosts` and `AccountHolidays` (Accounts), `ConnectedCalendars` and `HostAgendas`, implemented by the API, one context each (ADR 0223). `LinkAvailability` decides that a host may hold their bookers while Accounts gives them the right on personal data. A host Accounts does not know may not.
- `src/Booking/Application`, in three modules (ADR 0206):
  - `BookingPage`, the host sets up their page:
    - `SetWeeklyWindows`, `ChooseSlotDuration`, `AddInactivePeriod`, `RemoveInactivePeriod`, `OfferChannels`, `OpenBooking`, `CloseBooking`, `ChangeBookingLink`, through `BookingPages` (a host's page, set up by their first action on it);
    - `ViewMyBookingPage` (`MyBookingPage`, the port `MyBookingPageRetriever`);
  - `PublicLink`, anyone holding the link:
    - `ViewPublicBookingPage` (`PublicBookingPage`, the port `PublicBookingPageRetriever` reading a `BookingSchedule`);
    - `ViewPublicBookingCard` (`PublicBookingCard`, what a link's preview card shows, from the same retriever);
    - `BookSlot`;
  - `Appointment`, what was booked, until its exchange is erased:
    - `ViewAppointments`, the published service, which reads the appointments through the port `AppointmentRetriever`;
    - `PublishSlotBooked`, its translator;
    - `ForgetAppointmentOfErasedExchange`, the command that `Policy/ForgetAppointmentOfErasedExchangePolicy` sends when an exchange is erased (ADR 0203);
  - at the application's root, the ports (`Port/`) and the policy (`Policy/`).
