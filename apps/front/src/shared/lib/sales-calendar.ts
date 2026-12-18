import type { components } from '@/shared/api/schema'
import { isoDayOf } from './iso-day'
import { SCHOOL_ZONES, type ZonesOnHoliday, zonesOnHoliday } from './school-holidays'

type SalesCalendarAnswer = components['schemas']['SalesCalendarResource']
type SchoolHolidaysPeriod = components['schemas']['SchoolHolidaysResource']

/** France's public holidays. Alsace-Moselle adds Good Friday and Saint Stephen's Day to the national ones. */
export type PublicHoliday = components['schemas']['PublicHolidayResource']['holiday']

/** A public holiday, regional when only the account's region keeps it. */
export type HolidayOfTheDay = { holiday: PublicHoliday; regional: boolean }

/**
 * My account's sales calendar, as the API answers it: its region's public holidays and likely bridges by their ISO
 * day, and every zone's school holidays.
 */
export type SalesCalendar = {
  region: SalesCalendarAnswer['holidayCalendar']
  publicHolidays: ReadonlyMap<string, HolidayOfTheDay>
  likelyBridges: ReadonlySet<string>
  schoolHolidays: readonly SchoolHolidaysPeriod[]
}

/** The sales calendar that the API's answers make up, a year each. */
export function salesCalendarOf(answers: readonly SalesCalendarAnswer[]): SalesCalendar {
  return {
    region: answers[0]?.holidayCalendar ?? 'national',
    publicHolidays: new Map(
      answers.flatMap(({ publicHolidays }) =>
        publicHolidays.map(({ day, holiday, regional }) => [day, { holiday, regional }] as const),
      ),
    ),
    likelyBridges: new Set(answers.flatMap(({ likelyBridges }) => likelyBridges.map(({ day }) => day))),
    schoolHolidays: onceEach(answers.flatMap(({ schoolHolidays }) => schoolHolidays)),
  }
}

/** School holidays that overlap two years come in both years' answers. */
const onceEach = (periods: SchoolHolidaysPeriod[]) => [
  ...new Map(periods.map((period) => [`${period.zone} ${period.from}`, period])).values(),
]

/**
 * What a day is worth for selling. It only helps the display: nothing is refused on it. A public holiday on a weekend
 * day stays a weekend day, with the holiday's name. School holidays name every zone on holiday, whatever zones the
 * member chose to show: a prospect may live in any of them.
 */
export type SalesDay =
  | { nature: 'workday' }
  | { nature: 'weekend'; holiday: PublicHoliday | null }
  | { nature: 'publicHoliday'; holiday: PublicHoliday }
  | { nature: 'bridge' }
  | { nature: 'schoolHolidays'; zonesOnHoliday: ZonesOnHoliday[] }

const SUNDAY = 0
const SATURDAY = 6

/** The public holiday on a day in my account's region, or none. */
export const publicHolidayOn = (day: Date, calendar: SalesCalendar): HolidayOfTheDay | null =>
  calendar.publicHolidays.get(isoDayOf(day)) ?? null

/** A day's worth for selling, under the account's public holidays and every zone's school holidays. */
export function salesDayOf(day: Date, calendar: SalesCalendar): SalesDay {
  const holiday = publicHolidayOn(day, calendar)?.holiday ?? null
  if (isWeekend(day)) return { nature: 'weekend', holiday }
  if (holiday) return { nature: 'publicHoliday', holiday }
  if (calendar.likelyBridges.has(isoDayOf(day))) return { nature: 'bridge' }

  return workdayOrSchoolHolidays(day, calendar)
}

export const isWeekend = (day: Date) => [SATURDAY, SUNDAY].includes(day.getDay())

const dayAfter = (day: Date, days: number) =>
  new Date(day.getFullYear(), day.getMonth(), day.getDate() + days)

function workdayOrSchoolHolidays(day: Date, calendar: SalesCalendar): SalesDay {
  const onHoliday = zonesOnHoliday(day, SCHOOL_ZONES, calendar)

  return onHoliday.length > 0
    ? { nature: 'schoolHolidays', zonesOnHoliday: onHoliday }
    : { nature: 'workday' }
}

/**
 * The first working day after a day, or before it. Weekend days and public holidays are not working days. A likely
 * bridge and school holidays stay working days.
 */
export function workingDayAfter(day: Date, calendar: SalesCalendar, direction: 1 | -1): Date {
  let next = dayAfter(day, direction)
  while (!isWorkingDay(next, calendar)) next = dayAfter(next, direction)

  return next
}

/** How many public holidays of a month fall on a weekday, a working day lost. */
export function publicHolidaysOnWorkdaysIn(month: Date, calendar: SalesCalendar): number {
  const days = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate()

  return Array.from(
    { length: days },
    (_, index) => new Date(month.getFullYear(), month.getMonth(), index + 1),
  ).filter((day) => salesDayOf(day, calendar).nature === 'publicHoliday').length
}

/** A day the member can sell on: neither a weekend day nor a public holiday. */
export const isWorkingDay = (day: Date, calendar: SalesCalendar) =>
  !NOT_WORKING.includes(salesDayOf(day, calendar).nature)

const NOT_WORKING: SalesDay['nature'][] = ['weekend', 'publicHoliday']
