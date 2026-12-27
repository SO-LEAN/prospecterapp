import {
  type PublicHoliday,
  publicHolidayOn,
  type SalesCalendar,
  type SalesDay,
  salesDayOf,
  workingDayAfter,
} from './sales-calendar'
import { type SchoolZone, schoolHolidaysOn, type ZonesOnHoliday } from './school-holidays'

/** Only the account's region keeps a regional public holiday: a prospect elsewhere may well work on it. */
export type WarningReason =
  | { about: 'weekend' }
  | { about: 'publicHoliday'; holiday: PublicHoliday; regional: boolean }
  | { about: 'schoolHolidays'; zonesOnHoliday: ZonesOnHoliday[] }

/** A warning never refuses the day. */
export type DayWarning = { reason: WarningReason; before: Date; after: Date }

export function warningOn(day: Date, calendar: SalesCalendar): DayWarning | null {
  const reason = reasonOf(salesDayOf(day, calendar), day, calendar)
  if (!reason) return null

  return {
    reason,
    before: alternativeTo(day, reason, calendar, -1),
    after: alternativeTo(day, reason, calendar, 1),
  }
}

function reasonOf(salesDay: SalesDay, day: Date, calendar: SalesCalendar): WarningReason | null {
  switch (salesDay.nature) {
    case 'weekend':
      return salesDay.holiday ? publicHoliday(salesDay.holiday, day, calendar) : { about: 'weekend' }
    case 'publicHoliday':
      return publicHoliday(salesDay.holiday, day, calendar)
    case 'schoolHolidays':
      return { about: 'schoolHolidays', zonesOnHoliday: salesDay.zonesOnHoliday }
    default:
      return null
  }
}

const publicHoliday = (holiday: PublicHoliday, day: Date, calendar: SalesCalendar): WarningReason => ({
  about: 'publicHoliday',
  holiday,
  regional: publicHolidayOn(day, calendar)?.regional ?? false,
})

/** The proposed day may fall in another zone's holidays: a prospect lives in one zone only. */
const alternativeTo = (day: Date, reason: WarningReason, calendar: SalesCalendar, direction: 1 | -1) =>
  reason.about === 'schoolHolidays'
    ? workingDayOutOfSchoolHolidays(day, zonesOf(reason.zonesOnHoliday), calendar, direction)
    : workingDayAfter(day, calendar, direction)

const zonesOf = (zonesOnHoliday: ZonesOnHoliday[]) => zonesOnHoliday.flatMap(({ zones }) => zones)

function workingDayOutOfSchoolHolidays(
  day: Date,
  zones: SchoolZone[],
  calendar: SalesCalendar,
  direction: 1 | -1,
): Date {
  let next = workingDayAfter(day, calendar, direction)
  while (zones.some((zone) => schoolHolidaysOn(next, zone, calendar)))
    next = workingDayAfter(next, calendar, direction)

  return next
}
