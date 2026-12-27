# 0248. The calendar's answer sums up the month it holds whole

- Date: 2026-12-01
- Type: architecture
- Status: Accepted
- Implemented by: `packages/core/src/Prospecting/Domain/Model/CalendarPeriod.php` (`wholeMonth()`), `packages/core/src/Prospecting/Application/Agenda/ConsultCalendar/MonthInCalendar.php`, `features/consulter-mon-calendrier.feature`, `apps/api/src/Contacts/Resource/CalendarMonthResource.php` (`GET /api/me/calendar`), `apps/front/src/features/exchanges/calendar/components/month-summary.tsx`, `apps/front/src/shared/lib/sales-calendar.ts` (`publicHolidaysOnWorkdaysIn`); amended by `packages/core/src/Accounts/Domain/Rule/PublicHolidays.php`, `LikelyBridges.php`, `Accounts/Domain/Model/HolidayCalendar.php`, `Accounts/Application/SalesCalendar/ConsultMySalesCalendar`, `features/mon-calendrier-de-vente.feature`, `apps/api/src/Me/Controller/ConsultMySalesCalendarController.php` (`GET /api/me/sales-calendar`), `apps/api/src/Me/Mcp/ConsultMySalesCalendarTool.php`; amended by `packages/core/src/Accounts/Application/SalesCalendar/SynchronizeSchoolHolidays`, `RenewSchoolHolidays`, `Accounts/Domain/Rule/SchoolHolidaysRenewal.php`, `features/les-vacances-scolaires.feature`, `apps/api/src/Accounts/SchoolCalendar/DataEducationSchoolCalendar.php`, `SchoolHolidaysRenewer.php`, `apps/api/src/Accounts/Controller/SynchronizeSchoolHolidaysController.php` (`POST /api/school-holidays/synchronize`), `apps/front/src/routes/super-admin/school-holidays.tsx`; amended by `apps/front/src/shared/hooks/use-sales-calendar.ts`, `apps/front/src/shared/lib/sales-calendar.ts` (`salesCalendarOf`)

## Context

The calendar shows a summary of the shown month at the top right of its grid: « 11 échanges · 2 à venir · 1 jour férié ». The front never counts a list it loaded: a figure comes from the back end. The ticket asked the architect how the month's numbers reach the screen.

Two facts constrain the answer:

- The month view reads a grid of six weeks, from the Monday before the month's first day to the Sunday after its last. Counting the grid would add the days of the months around it.
- The core knows no public holiday yet. The public holidays and the school holidays live in the front's tables until the core holds the sales calendar, which is a later ticket.

## Decision

- `ConsultCalendar` gives the month its period holds whole, from its first day to its last on the reader's clock, with two numbers. Six weeks hold one whole month at most, since two months take 59 days at least. A month view's grid and an agenda's month hold one. A week or a day holds none. `GET /api/me/calendar` gives it as `month`, or `null`.
- The query counts the month's exchanges among those it already read for the period. It counts no sliced list and calls no repository to count.
- A cancelled exchange did not take place: the month's exchanges leave it out, as Reporting does. Done, missed and planned ones count. Those to come are the month's exchanges after the moment of reading. None is noted ahead, so all of them are planned.
- The summary's number of public holidays comes from the front's table (`publicHolidaysOnWorkdaysIn`): the month's public holidays that fall on a weekday. The maintainer chose this until the core holds the sales calendar. The front reads its own calendar there, the same way the sales climate does: it counts no list it loaded.

## Consequences

- The month view and the agenda read their summary in the answer they already ask for: no new request, no new parameter.
- The front still holds one number of the summary, the public holidays. It moves to the API when the core holds the sales calendar.
- An MCP client reads the same month in the calendar's tool.

## Alternatives considered

For the public holidays' number, the architect laid out three options, and the maintainer chose the first:

- The front reads the number from its holiday table until the core holds the sales calendar.
- The summary leaves the public holidays out until then. The ticket's rule and the mock-up would only be partly delivered.
- The core gets the public holidays now. That is the sales calendar's ticket, outside this one's scope, and it makes this ticket much bigger.

## Amendment, 2026-12-11: the core holds the public holidays

The maintainer chose to amend this record rather than add one. The sales calendar comes to the core in four steps: the public holidays and the likely bridges, then the school holidays, then the booking page, then the screen.

- The rule lives in Accounts, next to the account's address that decides it. The account's postal code gives its region: 57, 67 and 68 are Alsace-Moselle, which adds Good Friday and Saint Stephen's Day (`HolidayCalendar`). `PublicHolidays` computes a year's public holidays, Easter by Meeus's algorithm, with no table and no call to the outside. `LikelyBridges` finds the Monday before a holiday on a Tuesday and the Friday after one on a Thursday.
- `ConsultMySalesCalendar` gives a member their account's public holidays, a weekend one included, and its likely bridges, over a year or a month. `GET /api/me/sales-calendar` and the `get-my-sales-calendar` tool read it.
- The rule stays out of the shared kernel: only Accounts uses it for now, and the shared kernel holds what several contexts share. Booking will read it through a service of Accounts' Contract, asked through its own anticorruption port, when its booking page leaves the public holidays out.
- Another option was weighed: the Sales context. The word "sales" would stay in Sales' language, but Sales would ask Accounts for the account's postal code, and Booking would ask Sales. The maintainer chose Accounts.
- The front still reads its own table, the summary's number included, until its screen reads the API.

## Amendment, 2026-12-16: the school holidays come from the National Education

The maintainer chose to amend this record rather than add one. This is the sales calendar's second step.

- The school holidays are reference data of the platform. They have no aggregate and no event: every account reads the same ones. `SchoolHoliday` names a break, a zone, its first day and the day school starts again. The port `SynchronizedSchoolHolidays` keeps them with the moment of their synchronization, in one item of the Accounts table.
- The port `SchoolCalendar` reads them from the dataset `fr-en-calendrier-scolaire` of data.education.gouv.fr, every zone's, teachers' dates left out. `SynchronizeSchoolHolidays` replaces them all. When the National Education does not answer, it throws `SchoolCalendarUnavailable` and the last holidays stay.
- A daily scheduled task sends `RenewSchoolHolidays`. The core decides that they are due six months after their last synchronization (`SchoolHolidaysRenewal`). The task needs no new schedule.
- Only the super administrator synchronizes them at once, from their mode or with `app:school-holidays:synchronize`, since the holidays belong to the whole platform. The core knows no super administrator: the API refuses anyone else, and answers a 503 `schoolCalendarUnreachable` when the National Education does not answer.
- `ConsultMySalesCalendar` gives every zone's holidays that overlap the period. Choosing an account's zones is a later ticket. The demonstration loads the holidays published on 1 December 2026, so the local stack and the tests need no network.

## Amendment, 2026-12-18: the screens read the core's sales calendar

The maintainer chose to amend this record rather than add one. This is the sales calendar's last step.

- The front keeps no table of public holidays or school holidays. Its screens read `GET /api/me/sales-calendar`, a year per answer: the year of the day they show, the year before and the year after (`useSalesCalendar`). `salesCalendarOf` joins the answers.
- The month's summary counts its public holidays on that calendar: those that fall on a weekday (`publicHolidaysOnWorkdaysIn`). `GET /api/me/calendar` does not give them. The calendar page reads the sales calendar anyway for its background, so the number needs no new field and no change to the API.
- This replaces the consequence that the number moves to the API once the core holds the sales calendar: the number stays in the front, counted on the core's calendar.

## Revisit when

The core or an MCP client needs the month's number of public holidays: `ConsultCalendar` would then give it in its month.
