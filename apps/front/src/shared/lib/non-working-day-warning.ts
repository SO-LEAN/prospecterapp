import { type HolidayCalendar, type PublicHoliday, publicHolidayOn } from './public-holidays'
import { type SalesDay, salesDayOf, workingDayAfter } from './sales-calendar'
import { DEFAULT_SCHOOL_ZONE, type SchoolHolidays, schoolHolidaysOn } from './school-holidays'

/**
 * Why a day chosen to sell on deserves a warning. A regional public holiday is one that only the account's region
 * keeps: a prospect elsewhere may well work on it.
 */
export type WarningReason =
  | { about: 'weekend' }
  | { about: 'publicHoliday'; holiday: PublicHoliday; regional: boolean }
  | { about: 'schoolHolidays'; holidays: SchoolHolidays }

/** A warning that never refuses the day: its reason, and the two days it proposes instead. */
export type DayWarning = { reason: WarningReason; before: Date; after: Date }

/** The warning a day chosen to sell on deserves, or none for a working day. */
export function warningOn(day: Date, calendar: HolidayCalendar): DayWarning | null {
  const reason = reasonOf(salesDayOf(day, calendar), day)
  if (!reason) return null

  return {
    reason,
    before: alternativeTo(day, reason, calendar, -1),
    after: alternativeTo(day, reason, calendar, 1),
  }
}

function reasonOf(salesDay: SalesDay, day: Date): WarningReason | null {
  switch (salesDay.nature) {
    case 'weekend':
      return salesDay.holiday ? publicHoliday(salesDay.holiday, day) : { about: 'weekend' }
    case 'publicHoliday':
      return publicHoliday(salesDay.holiday, day)
    case 'schoolHolidays':
      return { about: 'schoolHolidays', holidays: salesDay.zonesOnHoliday[0]?.holidays ?? 'summer' }
    default:
      return null
  }
}

const publicHoliday = (holiday: PublicHoliday, day: Date): WarningReason => ({
  about: 'publicHoliday',
  holiday,
  regional: publicHolidayOn(day, 'national') === null,
})

/** The first working day before or after a day, and out of the school holidays when they are the reason. */
const alternativeTo = (day: Date, reason: WarningReason, calendar: HolidayCalendar, direction: 1 | -1) =>
  reason.about === 'schoolHolidays'
    ? workingDayOutOfSchoolHolidays(day, calendar, direction)
    : workingDayAfter(day, calendar, direction)

function workingDayOutOfSchoolHolidays(day: Date, calendar: HolidayCalendar, direction: 1 | -1): Date {
  let next = workingDayAfter(day, calendar, direction)
  while (schoolHolidaysOn(next, DEFAULT_SCHOOL_ZONE)) next = workingDayAfter(next, calendar, direction)

  return next
}
