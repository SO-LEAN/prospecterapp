import { i18n } from '@/shared/i18n'

const TAG = /\[[^\]]*\]/g
const LETTER = /\p{L}/u

/** "Ada Lovelace" -> "AL", "[TEST] Paul Martin" -> "PM", "3M France" -> "MF" */
export function initials(name: string): string {
  return (
    name
      .replace(TAG, ' ')
      .split(/\s+/)
      .map((word) => word.match(LETTER)?.[0])
      .filter((letter) => letter !== undefined)
      .slice(0, 2)
      .join('')
      .toUpperCase() || '?'
  )
}

const numberFormat = new Intl.NumberFormat('fr-FR')

export function formatNumber(value: number): string {
  return numberFormat.format(value)
}

export const CENTS_IN_A_EURO = 100

const euroFormat = new Intl.NumberFormat('fr-FR', {
  style: 'currency',
  currency: 'EUR',
  maximumFractionDigits: 0,
})

/** An amount the API gives in euro cents, in whole euros: "39 000 €". */
export function formatEuros(cents: number): string {
  return euroFormat.format(cents / CENTS_IN_A_EURO)
}

const percentFormat = new Intl.NumberFormat('fr-FR', { style: 'percent' })

/** « 40 % » for 40, a percentage the API gives whole, a no-break space before its sign. */
export function formatPercent(percent: number): string {
  return percentFormat.format(percent / 100)
}

// Every date and hour the SPA shows is written by one of the functions below, in one way for each case
// (docs/architecture/front.md, "Dates and hours"). They read the browser's clock unless a time zone is given.

/**
 * "jeu. 26 nov.", with the year when it is not the current one ("jeu. 7 janv. 2027"). It reads the browser's clock, or
 * the clock of the time zone given.
 */
export function formatDay(date: Date, now = new Date(), timeZone?: string): string {
  const { weekday, day, month, year } = clockOf(date, timeZone)
  const shown = `${weekday} ${day} ${month}`

  return year === clockOf(now, timeZone).year ? shown : `${shown} ${year}`
}

/**
 * "2026-11-24" -> "mar. 24 nov.", and with "08:30" -> "mar. 24 nov. · 8h30": a day and an hour kept as written, such as
 * a to-do's due day, whatever the time zone (ADR 0134)
 */
export function formatCalendarDay(day: string, now = new Date(), time?: string | null): string {
  const shownDay = formatDay(dateOfCalendarDay(day), now)

  return time ? i18n.t('dates.moment', { day: shownDay, hour: formatClockTime(time) }) : shownDay
}

/** "2026-11-20" -> "il y a 5 jours": how far a day kept as written is from now, written with the day. */
export function formatCalendarDistanceFromNow(day: string, now = new Date()): string {
  return formatDistanceFromNow(dateOfCalendarDay(day), now)
}

/** "2026-11-20" -> 20 November 2026 at midnight, on the browser's clock. */
function dateOfCalendarDay(day: string): Date {
  const [year = 0, month = 1, dayOfMonth = 1] = day.split('-').map(Number)

  return new Date(year, month - 1, dayOfMonth)
}

/** "2026-11-17T13:00:00+00:00" -> "14h00", on the browser's clock or on the clock of the time zone given */
export function formatHour(moment: string, timeZone?: string): string {
  const { hour, minute } = clockOf(new Date(moment), timeZone)

  return hourAndMinutes(Number(hour), Number(minute))
}

const MINUTES_ON_A_CLOCK_HOUR = 60

/** "2026-11-17T13:00:00+00:00" -> 840, the minutes since midnight at 14h00, on the clock of the time zone given */
export function minutesOnTheClock(moment: string, timeZone: string): number {
  const { hour, minute } = clockOf(new Date(moment), timeZone)

  return Number(hour) * MINUTES_ON_A_CLOCK_HOUR + Number(minute)
}

/** "08:30" -> "8h30": an hour kept as written, such as a to-do's, whatever the time zone */
export function formatClockTime(time: string): string {
  const [hours = 0, minutes = 0] = time.split(':').map(Number)

  return hourAndMinutes(hours, minutes)
}

const hourAndMinutes = (hours: number, minutes: number) => `${hours}h${String(minutes).padStart(2, '0')}`

/**
 * "2026-11-17T10:00:00+00:00" -> "mar. 17 nov. · 11h00", with the year when it is not the current one. It reads the
 * browser's clock, or the clock of the time zone given.
 */
export function formatMoment(moment: string, now = new Date(), timeZone?: string): string {
  return i18n.t('dates.moment', {
    day: formatDay(new Date(moment), now, timeZone),
    hour: formatHour(moment, timeZone),
  })
}

/** "ven. 20 nov. · 16h15 à 16h45", and both days when it ends on another one: "… à sam. 21 nov. · 9h00" */
export function formatRange(start: string, end: string, now = new Date(), timeZone?: string): string {
  return i18n.t('dates.range', {
    start: formatMoment(start, now, timeZone),
    end: isSameDay(start, end, timeZone) ? formatHour(end, timeZone) : formatMoment(end, now, timeZone),
  })
}

/** "18h45 à 19h15": a range's hours, beside a day written apart. */
export function formatHours(start: string, end: string, now = new Date()): string {
  return i18n.t('dates.range', {
    start: formatHour(start),
    end: isSameDay(start, end) ? formatHour(end) : formatMoment(end, now),
  })
}

function isSameDay(start: string, end: string, timeZone?: string): boolean {
  const dayOf = (moment: string) => {
    const { day, month, year } = clockOf(new Date(moment), timeZone)
    return `${year} ${month} ${day}`
  }

  return dayOf(start) === dayOf(end)
}

const LAST_DAY_SAID_FROM_NOW = 2
const relativeDayFormat = new Intl.RelativeTimeFormat('fr-FR', { numeric: 'auto' })

/**
 * When something upcoming happens: its date and hour, with the day said from now as a complement until the day after
 * tomorrow. "jeu. 26 nov. · 14h00 (demain)", "lun. 30 nov. · 9h00".
 */
export function formatUpcoming(moment: string, now = new Date()): string {
  const days = Math.round((startOfDay(new Date(moment)) - startOfDay(now)) / DAY_MS)
  const absolute = formatMoment(moment, now)

  return days >= 0 && days <= LAST_DAY_SAID_FROM_NOW
    ? i18n.t('dates.upcoming', { moment: absolute, relative: relativeDayFormat.format(days, 'day') })
    : absolute
}

/**
 * "il y a 8 jours", "il y a 2 semaines": how far a day is from now, written with the day. It counts in the longest unit that
 * fits at least twice.
 */
export function formatDistanceFromNow(day: Date, now = new Date()): string {
  return relativeFromNow(Math.round((startOfDay(day) - startOfDay(now)) / DAY_MS))
}

type UnitFromNow = { unit: Intl.RelativeTimeFormatUnit; days: number }

/** The units a distance from now is said in, the longest first, with how many days each lasts. */
const UNITS_FROM_NOW: UnitFromNow[] = [
  { unit: 'year', days: 365 },
  { unit: 'month', days: 30 },
  { unit: 'week', days: 7 },
]
const IN_DAYS: UnitFromNow = { unit: 'day', days: 1 }

function relativeFromNow(days: number): string {
  const { unit, days: length } = UNITS_FROM_NOW.find((each) => Math.abs(days) >= 2 * each.days) ?? IN_DAYS

  return relativeDayFormat.format(Math.trunc(days / length), unit)
}

const MINUTE_MS = 60_000
const MINUTES_IN_AN_HOUR = 60
const timeLeftFormat = new Intl.RelativeTimeFormat('fr-FR', { style: 'short' })

/** "dans 25 min", "dans 2 h": the time left before something starts, beside its moment. Nothing once it has started. */
export function formatTimeLeft(moment: string, now: Date): string | null {
  const minutes = Math.ceil((new Date(moment).getTime() - now.getTime()) / MINUTE_MS)

  if (minutes <= 0) return null

  return minutes < MINUTES_IN_AN_HOUR
    ? timeLeftFormat.format(minutes, 'minute')
    : timeLeftFormat.format(Math.floor(minutes / MINUTES_IN_AN_HOUR), 'hour')
}

const fullDayFormat = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'full' })

/** "Mardi 17 novembre 2026": a day heading a page or a list */
export function formatDayTitle(day: Date): string {
  return capitalized(formatFullDay(day))
}

/** "mardi 17 novembre 2026": a day written whole in a sentence, or in the accessible name of a day */
export function formatFullDay(day: Date): string {
  return fullDayFormat.format(day)
}

/** "mardi 24 novembre 2026 à 9h00": a moment written whole in an accessible name, on the clock of the time zone given */
export function formatFullMoment(moment: string, timeZone?: string): string {
  const day = fullDayFormatOf(timeZone).format(new Date(moment))

  return i18n.t('dates.fullMoment', { day, hour: formatHour(moment, timeZone) })
}

const fullDayFormats = new Map<string | undefined, Intl.DateTimeFormat>()

function fullDayFormatOf(timeZone: string | undefined): Intl.DateTimeFormat {
  const known = fullDayFormats.get(timeZone)
  if (known) return known
  const format = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'full', timeZone })
  fullDayFormats.set(timeZone, format)
  return format
}

const dayOfMonthFormat = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' })
const dayOfMonthAndYearFormat = new Intl.DateTimeFormat('fr-FR', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
})

/** "16 au 22 nov. 2026 · S47": a week from its first day to its last one, with its ISO number */
export function formatWeekTitle(first: Date, last: Date): string {
  return i18n.t('dates.week', {
    first: firstDayOfTheWeek(first, last),
    last: dayOfMonthAndYearFormat.format(last),
    number: isoWeekOf(first),
  })
}

/** "mar. 17 nov. · S47": a day with its ISO week number, which tells the member where they are in the year */
export function formatDayAndWeek(day: Date, now = new Date()): string {
  return i18n.t('dates.dayAndWeek', { day: formatDay(day, now), number: isoWeekOf(day) })
}

/** "S47": the ISO number of the week a day is in */
export function formatWeekNumber(day: Date): string {
  return i18n.t('dates.weekNumber', { number: isoWeekOf(day) })
}

/** "21 – 25 déc.": the working days of a week, from Monday to Friday, without the year */
export function formatWorkweek(monday: Date, friday: Date): string {
  const first = monday.getMonth() === friday.getMonth() ? monday.getDate() : dayOfMonthFormat.format(monday)

  return i18n.t('dates.workweek', { first, last: dayOfMonthFormat.format(friday) })
}

/** "lun. 4 janv.": a day of the next few weeks, whose year goes without saying even in the next year */
export function formatNearDay(day: Date): string {
  const { weekday, day: dayOfMonth, month } = clockOf(day)

  return `${weekday} ${dayOfMonth} ${month}`
}

const DAYS_LIST = new Intl.ListFormat('fr', { type: 'conjunction' })

/** "ven. 25 et sam. 26 déc.": days of the next few weeks, their month said once when they share it */
export function formatNearDays(days: Date[]): string {
  const clocks = days.map((day) => clockOf(day))
  const months = new Set(clocks.map(({ month }) => month))
  if (months.size > 1) return DAYS_LIST.format(days.map(formatNearDay))

  return `${DAYS_LIST.format(clocks.map(({ weekday, day }) => `${weekday} ${day}`))} ${[...months].join('')}`
}

/** "Mardi 17 novembre 2026, semaine 47": the day a page is about, and where it falls in the year */
export function formatDayTitleAndWeek(day: Date): string {
  return i18n.t('dates.dayTitleAndWeek', { day: formatDayTitle(day), number: isoWeekOf(day) })
}

/** "16", "30 nov." when the week ends in another month, "28 déc. 2026" in another year: what the last day does not say */
function firstDayOfTheWeek(first: Date, last: Date): string {
  if (first.getFullYear() !== last.getFullYear()) return dayOfMonthAndYearFormat.format(first)
  if (first.getMonth() !== last.getMonth()) return dayOfMonthFormat.format(first)
  return String(first.getDate())
}

const THURSDAY = 4
const DAYS_IN_A_WEEK = 7

/** The ISO 8601 number of the week a day is in: the week holding the year's first Thursday is the first one. */
function isoWeekOf(day: Date): number {
  const thursday = new Date(
    day.getFullYear(),
    day.getMonth(),
    day.getDate() + THURSDAY - (day.getDay() || DAYS_IN_A_WEEK),
  )
  const firstOfItsYear = new Date(thursday.getFullYear(), 0, 1)
  const daysIntoItsYear = Math.round((startOfDay(thursday) - startOfDay(firstOfItsYear)) / DAY_MS)

  return Math.floor(daysIntoItsYear / DAYS_IN_A_WEEK) + 1
}

const monthTitleFormat = new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric' })

/** "Novembre 2026": the month a day is in, heading a calendar */
export function formatMonthTitle(day: Date): string {
  return capitalized(monthTitleFormat.format(day))
}

/** "novembre 2026": a month the API writes `2026-11`, in a sentence */
export function formatMonth(month: string): string {
  return monthTitleFormat.format(new Date(`${month}-01T00:00`))
}

const monthNameFormat = new Intl.DateTimeFormat('fr-FR', { month: 'long' })

/** "décembre": the month a sentence names */
export function formatMonthName(day: Date): string {
  return monthNameFormat.format(day)
}

/** "mar.": the weekday heading a column of days */
export function formatWeekday(day: Date): string {
  return clockOf(day).weekday
}

const weekdayNameFormat = new Intl.DateTimeFormat('fr-FR', { weekday: 'long' })

/** "dimanche": the weekday a sentence names */
export function formatWeekdayName(day: Date): string {
  return weekdayNameFormat.format(day)
}

export const capitalized = (text: string) => text.charAt(0).toUpperCase() + text.slice(1)

const DAY_MS = 86_400_000
const startOfDay = (moment: Date) =>
  new Date(moment.getFullYear(), moment.getMonth(), moment.getDate()).getTime()

type Clock = Record<'weekday' | 'day' | 'month' | 'year' | 'hour' | 'minute', string>

const clockFormats = new Map<string | undefined, Intl.DateTimeFormat>()

/** What a clock reads at a moment, in French: the browser's clock, or the clock of the time zone given. */
function clockOf(moment: Date, timeZone?: string): Clock {
  const parts = clockFormatOf(timeZone).formatToParts(moment)
  const part = (type: keyof Clock) => parts.find((each) => each.type === type)?.value ?? ''

  return {
    weekday: part('weekday'),
    day: part('day'),
    month: part('month'),
    year: part('year'),
    hour: part('hour'),
    minute: part('minute'),
  }
}

function clockFormatOf(timeZone: string | undefined): Intl.DateTimeFormat {
  const known = clockFormats.get(timeZone)
  if (known) return known
  const format = new Intl.DateTimeFormat('fr-FR', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hourCycle: 'h23',
    timeZone,
  })
  clockFormats.set(timeZone, format)
  return format
}

/** The link that dials a number written with spaces: "+33 3 88 11 22 33" -> "tel:+33388112233" */
export function telUrl(phoneNumber: string): string {
  return `tel:${phoneNumber.replace(/[^\d+]/g, '')}`
}

const sizeFormat = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 })
const UNITS = ['octets', 'Ko', 'Mo', 'Go'] as const
const KILO = 1024

/** A size in bytes, as a person reads it: 2048 -> "2 Ko", 1572864 -> "1,5 Mo" */
export function formatSize(bytes: number): string {
  const power = Math.min(Math.floor(Math.log(Math.max(bytes, 1)) / Math.log(KILO)), UNITS.length - 1)

  return `${sizeFormat.format(bytes / KILO ** power)} ${UNITS[power]}`
}
