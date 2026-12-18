import type { components } from '@/shared/api/schema'
import { type HolidayCalendar, type PublicHoliday, publicHolidayOn } from './public-holidays'
import { SCHOOL_ZONES, type ZonesOnHoliday, zonesOnHoliday } from './school-holidays'

type Address = components['schemas']['AddressResource']
type SalesCalendarAnswer = components['schemas']['SalesCalendarResource']
type SchoolHolidaysPeriod = components['schemas']['SchoolHolidaysResource']

/** A public holiday, regional when only the account's region keeps it. */
export type HolidayOfTheDay = { holiday: PublicHoliday; regional: boolean }

/**
 * My account's sales calendar, as the API answers it: its region's public holidays and likely bridges by their ISO
 * day, and every zone's school holidays.
 */
export type SalesCalendar = {
  publicHolidays: ReadonlyMap<string, HolidayOfTheDay>
  likelyBridges: ReadonlySet<string>
  schoolHolidays: readonly SchoolHolidaysPeriod[]
}

/** The sales calendar that the API's answers make up, a year each. */
export function salesCalendarOf(answers: readonly SalesCalendarAnswer[]): SalesCalendar {
  return {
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
const MONDAY = 1
const FRIDAY = 5
const SATURDAY = 6

/** Moselle, Bas-Rhin and Haut-Rhin, by the first two digits of their postal codes. */
const ALSACE_MOSELLE_DEPARTMENTS = ['57', '67', '68']

/** The days between a likely bridge and the public holiday it joins to the weekend, by the bridge's weekday. */
const BRIDGED_HOLIDAY_DISTANCE: Record<number, number> = {
  [MONDAY]: 1,
  [FRIDAY]: -1,
}

/** The public holidays that apply to an account, read from its address's postal code. */
export function holidayCalendarOf(address: Address | null | undefined): HolidayCalendar {
  const department = address?.postalCode?.slice(0, 2) ?? ''

  return ALSACE_MOSELLE_DEPARTMENTS.includes(department) ? 'alsaceMoselle' : 'national'
}

/** A day's worth for selling, under the account's public holidays and every zone's school holidays. */
export function salesDayOf(day: Date, calendar: HolidayCalendar): SalesDay {
  const holiday = publicHolidayOn(day, calendar)
  if (isWeekend(day)) return { nature: 'weekend', holiday }
  if (holiday) return { nature: 'publicHoliday', holiday }
  if (isLikelyBridge(day, calendar)) return { nature: 'bridge' }

  return workdayOrSchoolHolidays(day)
}

export const isWeekend = (day: Date) => [SATURDAY, SUNDAY].includes(day.getDay())

/** The Monday before a public holiday on a Tuesday, or the Friday after a public holiday on a Thursday. */
function isLikelyBridge(day: Date, calendar: HolidayCalendar): boolean {
  const distance = BRIDGED_HOLIDAY_DISTANCE[day.getDay()]

  return distance !== undefined && publicHolidayOn(dayAfter(day, distance), calendar) !== null
}

const dayAfter = (day: Date, days: number) =>
  new Date(day.getFullYear(), day.getMonth(), day.getDate() + days)

function workdayOrSchoolHolidays(day: Date): SalesDay {
  const onHoliday = zonesOnHoliday(day, SCHOOL_ZONES)

  return onHoliday.length > 0
    ? { nature: 'schoolHolidays', zonesOnHoliday: onHoliday }
    : { nature: 'workday' }
}

/**
 * The first working day after a day, or before it. Weekend days and public holidays are not working days. A likely
 * bridge and school holidays stay working days.
 */
export function workingDayAfter(day: Date, calendar: HolidayCalendar, direction: 1 | -1): Date {
  let next = dayAfter(day, direction)
  while (!isWorkingDay(next, calendar)) next = dayAfter(next, direction)

  return next
}

/** How many public holidays of a month fall on a weekday, a working day lost. */
export function publicHolidaysOnWorkdaysIn(month: Date, calendar: HolidayCalendar): number {
  const days = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate()

  return Array.from(
    { length: days },
    (_, index) => new Date(month.getFullYear(), month.getMonth(), index + 1),
  ).filter((day) => salesDayOf(day, calendar).nature === 'publicHoliday').length
}

/** A day the member can sell on: neither a weekend day nor a public holiday. */
export const isWorkingDay = (day: Date, calendar: HolidayCalendar) =>
  !NOT_WORKING.includes(salesDayOf(day, calendar).nature)

const NOT_WORKING: SalesDay['nature'][] = ['weekend', 'publicHoliday']
