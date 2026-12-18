import type { SalesCalendar } from './sales-calendar'
import { isWorkingDay, workingDayAfter } from './sales-calendar'
import { type SchoolZone, schoolHolidaysOn } from './school-holidays'

/** What a week is worth for selling. A restart is the week after a slow one. */
export type Verdict = 'full' | 'slow' | 'restart'

/**
 * A week seen for selling: its weekdays, Monday to Friday, how many of them are working days, the zones shown that are on
 * holiday every weekday, and its verdict.
 */
export type SalesWeek = {
  monday: Date
  weekdays: Date[]
  workingDays: number
  zonesOnHolidayAllWeek: SchoolZone[]
  verdict: Verdict
}

const WEEKS_SHOWN = 8
const DAYS_IN_A_WEEK = 7
const WEEKDAYS = 5
const FEWEST_WORKING_DAYS_OF_A_FULL_WEEK = 4

/** The eight weeks from the current one, each read in the account's sales calendar and the zones shown. */
export function salesWeeksFrom(
  today: Date,
  calendar: SalesCalendar,
  zones: readonly SchoolZone[],
): SalesWeek[] {
  const firstMonday = mondayOf(today)

  return Array.from({ length: WEEKS_SHOWN }, (_, index) =>
    salesWeekOf(dayAfter(firstMonday, index * DAYS_IN_A_WEEK), calendar, zones),
  )
}

function salesWeekOf(monday: Date, calendar: SalesCalendar, zones: readonly SchoolZone[]): SalesWeek {
  const weekdays = weekdaysFrom(monday)

  return {
    monday,
    weekdays,
    workingDays: workingDaysAmong(weekdays, calendar),
    zonesOnHolidayAllWeek: zonesOnHolidayThrough(weekdays, zones, calendar),
    verdict: verdictOf(monday, calendar, zones),
  }
}

function verdictOf(monday: Date, calendar: SalesCalendar, zones: readonly SchoolZone[]): Verdict {
  if (isSlow(monday, calendar, zones)) return 'slow'

  return isSlow(dayAfter(monday, -DAYS_IN_A_WEEK), calendar, zones) ? 'restart' : 'full'
}

/** Fewer than four working days, or a shown zone on holiday every weekday. */
function isSlow(monday: Date, calendar: SalesCalendar, zones: readonly SchoolZone[]): boolean {
  const weekdays = weekdaysFrom(monday)

  return (
    workingDaysAmong(weekdays, calendar) < FEWEST_WORKING_DAYS_OF_A_FULL_WEEK ||
    zonesOnHolidayThrough(weekdays, zones, calendar).length > 0
  )
}

const weekdaysFrom = (monday: Date) => Array.from({ length: WEEKDAYS }, (_, index) => dayAfter(monday, index))

const workingDaysAmong = (weekdays: Date[], calendar: SalesCalendar) =>
  weekdays.filter((day) => isWorkingDay(day, calendar)).length

const zonesOnHolidayThrough = (weekdays: Date[], zones: readonly SchoolZone[], calendar: SalesCalendar) =>
  zones.filter((zone) => weekdays.every((day) => schoolHolidaysOn(day, zone, calendar) !== null))

/**
 * The next slow weeks: the first slow week after the current one that does not follow a slow week, how many weeks away it is,
 * the last working day before it, and the first working day once the slow weeks are over.
 */
export type SlowSpell = { week: SalesWeek; weeksAway: number; lastWorkingDayBefore: Date; restart: Date }

export function nextSlowSpellIn(
  weeks: SalesWeek[],
  calendar: SalesCalendar,
  zones: readonly SchoolZone[],
): SlowSpell | null {
  const weeksAway = weeks.findIndex(
    (week, index) => index > 0 && week.verdict === 'slow' && weeks[index - 1]?.verdict !== 'slow',
  )
  const week = weeks[weeksAway]
  if (!week) return null

  return {
    week,
    weeksAway,
    lastWorkingDayBefore: workingDayAfter(week.monday, calendar, -1),
    restart: firstWorkingDayFrom(firstMondayAfterTheSlowWeeks(week.monday, calendar, zones), calendar),
  }
}

function firstMondayAfterTheSlowWeeks(
  monday: Date,
  calendar: SalesCalendar,
  zones: readonly SchoolZone[],
): Date {
  let next = monday
  while (isSlow(next, calendar, zones)) next = dayAfter(next, DAYS_IN_A_WEEK)

  return next
}

const firstWorkingDayFrom = (day: Date, calendar: SalesCalendar) =>
  workingDayAfter(dayAfter(day, -1), calendar, 1)

const SUNDAY_AFTER_SATURDAY = 7

/** The Monday of the ISO week a day is in. */
const mondayOf = (day: Date) => dayAfter(day, 1 - (day.getDay() || SUNDAY_AFTER_SATURDAY))

const dayAfter = (day: Date, days: number) =>
  new Date(day.getFullYear(), day.getMonth(), day.getDate() + days)
