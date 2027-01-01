import { i18n } from '@/shared/i18n'
import { currentLanguage, type Language, localized } from '@/shared/i18n/language'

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

export function formatNumber(value: number): string {
  return localized('number', (locale) => new Intl.NumberFormat(locale)).format(value)
}

export const CENTS_IN_A_EURO = 100

const euroFormat = () =>
  localized(
    'euros',
    (locale) =>
      new Intl.NumberFormat(locale, { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 }),
  )

/** "39 000 €" from cents, "€39,000" in English. */
export function formatEuros(cents: number): string {
  return euroFormat().format(cents / CENTS_IN_A_EURO)
}

const percentFormat = () =>
  localized('percent', (locale) => new Intl.NumberFormat(locale, { style: 'percent' }))

/** « 40 % », a no-break space before its sign; "40%" in English. */
export function formatPercent(percent: number): string {
  return percentFormat().format(percent / 100)
}

// Every date and hour the SPA shows is written by one of the functions below, in one way for each case
// (docs/architecture/front.md, "Dates and hours"). They read the browser's clock unless a time zone is given.

/** "jeu. 26 nov.", with the year when it is not the current one ("jeu. 7 janv. 2027"); "Thu, Nov 26" in English. */
export function formatDay(date: Date, now = new Date(), timeZone?: string): string {
  const withItsYear = clockOf(date, timeZone).year !== clockOf(now, timeZone).year

  return dayFormatOf(withItsYear, timeZone).format(date)
}

function dayFormatOf(withItsYear: boolean, timeZone: string | undefined): Intl.DateTimeFormat {
  return localized(
    `day ${withItsYear} ${timeZone}`,
    (locale) =>
      new Intl.DateTimeFormat(locale, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: withItsYear ? 'numeric' : undefined,
        timeZone,
      }),
  )
}

/**
 * "2026-11-24" -> "mar. 24 nov.", and with "08:30" -> "mar. 24 nov. · 8h30": a day and an hour kept as written,
 * whatever the time zone (ADR 0134).
 */
export function formatCalendarDay(day: string, now = new Date(), time?: string | null): string {
  const shownDay = formatDay(dateOfCalendarDay(day), now)

  return time ? i18n.t('dates.moment', { day: shownDay, hour: formatClockTime(time) }) : shownDay
}

/** "2026-11-20" -> "il y a 5 jours". */
export function formatCalendarDistanceFromNow(day: string, now = new Date()): string {
  return formatDistanceFromNow(dateOfCalendarDay(day), now)
}

/** The day starts at midnight on the browser's clock. */
function dateOfCalendarDay(day: string): Date {
  const [year = 0, month = 1, dayOfMonth = 1] = day.split('-').map(Number)

  return new Date(year, month - 1, dayOfMonth)
}

/** "2026-11-17T13:00:00+00:00" -> "14h00", "2:00 PM" in English. */
export function formatHour(moment: string, timeZone?: string): string {
  const { hour, minute } = clockOf(new Date(moment), timeZone)

  return hourAndMinutes(Number(hour), Number(minute))
}

const MINUTES_ON_A_CLOCK_HOUR = 60

/** "2026-11-17T13:00:00+00:00" -> 840 at 14h00. */
export function minutesOnTheClock(moment: string, timeZone: string): number {
  const { hour, minute } = clockOf(new Date(moment), timeZone)

  return Number(hour) * MINUTES_ON_A_CLOCK_HOUR + Number(minute)
}

/** "08:30" -> "8h30", "8:30 AM" in English, whatever the time zone. */
export function formatClockTime(time: string): string {
  const [hours = 0, minutes = 0] = time.split(':').map(Number)

  return hourAndMinutes(hours, minutes)
}

const A_DAY_TO_WRITE_AN_HOUR_ON = [2000, 0, 1] as const

/** French writes an hour its own way, « 9h05 », which Intl does not. */
const HOURS_WRITTEN: Record<Language, (hours: number, minutes: number) => string> = {
  fr: (hours, minutes) => `${hours}h${String(minutes).padStart(2, '0')}`,
  en: (hours, minutes) =>
    localized(
      'hour',
      (locale) => new Intl.DateTimeFormat(locale, { hour: 'numeric', minute: '2-digit' }),
    ).format(new Date(...A_DAY_TO_WRITE_AN_HOUR_ON, hours, minutes)),
}

const hourAndMinutes = (hours: number, minutes: number) => HOURS_WRITTEN[currentLanguage()](hours, minutes)

/** 8 -> "8h", "8 AM" in English. */
export function formatHourOfTheDay(hour: number): string {
  return WHOLE_HOURS_WRITTEN[currentLanguage()](hour)
}

const WHOLE_HOURS_WRITTEN: Record<Language, (hour: number) => string> = {
  fr: (hour) => `${hour}h`,
  en: (hour) =>
    localized('whole hour', (locale) => new Intl.DateTimeFormat(locale, { hour: 'numeric' })).format(
      new Date(...A_DAY_TO_WRITE_AN_HOUR_ON, hour),
    ),
}

/** "2026-11-17T10:00:00+00:00" -> "mar. 17 nov. · 11h00", with the year when it is not the current one. */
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
const relativeDayFormat = () =>
  localized('relative day', (locale) => new Intl.RelativeTimeFormat(locale, { numeric: 'auto' }))

/** "jeu. 26 nov. · 14h00 (demain)", "lun. 30 nov. · 9h00": the day said from now until the day after tomorrow. */
export function formatUpcoming(moment: string, now = new Date()): string {
  const days = Math.round((startOfDay(new Date(moment)) - startOfDay(now)) / DAY_MS)
  const absolute = formatMoment(moment, now)

  return days >= 0 && days <= LAST_DAY_SAID_FROM_NOW
    ? i18n.t('dates.upcoming', { moment: absolute, relative: relativeDayFormat().format(days, 'day') })
    : absolute
}

/** "il y a 8 jours", "il y a 2 semaines": in the longest unit that fits at least twice. */
export function formatDistanceFromNow(day: Date, now = new Date()): string {
  return relativeFromNow(Math.round((startOfDay(day) - startOfDay(now)) / DAY_MS))
}

type UnitFromNow = { unit: Intl.RelativeTimeFormatUnit; days: number }

const UNITS_FROM_NOW: UnitFromNow[] = [
  { unit: 'year', days: 365 },
  { unit: 'month', days: 30 },
  { unit: 'week', days: 7 },
]
const IN_DAYS: UnitFromNow = { unit: 'day', days: 1 }

function relativeFromNow(days: number): string {
  const { unit, days: length } = UNITS_FROM_NOW.find((each) => Math.abs(days) >= 2 * each.days) ?? IN_DAYS

  return relativeDayFormat().format(Math.trunc(days / length), unit)
}

const MINUTE_MS = 60_000
const MINUTES_IN_AN_HOUR = 60
const timeLeftFormat = () =>
  localized('time left', (locale) => new Intl.RelativeTimeFormat(locale, { style: 'short' }))

/** "dans 25 min", "dans 2 h". Nothing once it has started. */
export function formatTimeLeft(moment: string, now: Date): string | null {
  const minutes = Math.ceil((new Date(moment).getTime() - now.getTime()) / MINUTE_MS)

  if (minutes <= 0) return null

  return minutes < MINUTES_IN_AN_HOUR
    ? timeLeftFormat().format(minutes, 'minute')
    : timeLeftFormat().format(Math.floor(minutes / MINUTES_IN_AN_HOUR), 'hour')
}

/** "Mardi 17 novembre 2026". */
export function formatDayTitle(day: Date): string {
  return capitalized(formatFullDay(day))
}

/** "mardi 17 novembre 2026". */
export function formatFullDay(day: Date): string {
  return fullDayFormatOf(undefined).format(day)
}

/** "mardi 24 novembre 2026 à 9h00". */
export function formatFullMoment(moment: string, timeZone?: string): string {
  const day = fullDayFormatOf(timeZone).format(new Date(moment))

  return i18n.t('dates.fullMoment', { day, hour: formatHour(moment, timeZone) })
}

function fullDayFormatOf(timeZone: string | undefined): Intl.DateTimeFormat {
  return localized(
    `full day ${timeZone}`,
    (locale) => new Intl.DateTimeFormat(locale, { dateStyle: 'full', timeZone }),
  )
}

const dayOfMonthFormat = () =>
  localized('day of month', (locale) => new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short' }))
const dayOfMonthAndYearFormat = () =>
  localized(
    'day of month and year',
    (locale) => new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', year: 'numeric' }),
  )

/**
 * The two ends of a range, as Intl writes it: each end with what it does not share with the other
 * ("16" and "22 nov. 2026", "Nov 16" and "22, 2026"), the range's separator left to the label.
 */
function endsOf(format: Intl.DateTimeFormat, first: Date, last: Date): { first: string; last: string } {
  const parts = format.formatRangeToParts(first, last)
  const separator = parts.findIndex(
    (part, index) => part.source === 'shared' && parts[index - 1]?.source === 'startRange',
  )
  const text = (some: Intl.DateTimeRangeFormatPart[]) => some.map(({ value }) => value).join('')

  return { first: text(parts.slice(0, separator)), last: text(parts.slice(separator + 1)) }
}

/** "16 au 22 nov. 2026 · S47", "Nov 16 – 22, 2026 · W47" in English. */
export function formatWeekTitle(first: Date, last: Date): string {
  return i18n.t('dates.week', { ...endsOf(dayOfMonthAndYearFormat(), first, last), number: isoWeekOf(first) })
}

/** "mar. 17 nov. · S47". */
export function formatDayAndWeek(day: Date, now = new Date()): string {
  return i18n.t('dates.dayAndWeek', { day: formatDay(day, now), number: isoWeekOf(day) })
}

/** "S47". */
export function formatWeekNumber(day: Date): string {
  return i18n.t('dates.weekNumber', { number: isoWeekOf(day) })
}

/** "21 – 25 déc.", "Dec 21 – 25" in English, Monday to Friday. Across two years, still without a year. */
export function formatWorkweek(monday: Date, friday: Date): string {
  const format = dayOfMonthFormat()
  const ends =
    monday.getFullYear() === friday.getFullYear()
      ? endsOf(format, monday, friday)
      : { first: format.format(monday), last: format.format(friday) }

  return i18n.t('dates.workweek', ends)
}

const nearDayFormat = () =>
  localized(
    'near day',
    (locale) => new Intl.DateTimeFormat(locale, { weekday: 'short', day: 'numeric', month: 'short' }),
  )

/** "lun. 4 janv.", "Mon, Jan 4" in English: its year goes without saying, even in the next year. */
export function formatNearDay(day: Date): string {
  return nearDayFormat().format(day)
}

/** "A, B et C", "A, B, and C" in English. */
export function formatList(items: readonly string[]): string {
  return localized('list', (locale) => new Intl.ListFormat(locale, { type: 'conjunction' })).format(items)
}

/**
 * "ven. 25 et sam. 26 déc.": their month said once when they share it, in a language that writes it last.
 * "Fri, Dec 25 and Sat, Dec 26" in English, which writes it first.
 */
export function formatNearDays(days: Date[]): string {
  const written = days.map((day) => nearDayFormat().formatToParts(day))
  const months = new Set(written.map((parts) => parts.find(({ type }) => type === 'month')?.value))
  const [month] = months
  if (months.size > 1 || written.some((parts) => parts.at(-1)?.type !== 'month'))
    return formatList(days.map(formatNearDay))

  return `${formatList(
    written.map((parts) =>
      parts
        .slice(0, -2)
        .map(({ value }) => value)
        .join(''),
    ),
  )} ${month}`
}

/** "Mardi 17 novembre 2026, semaine 47". */
export function formatDayTitleAndWeek(day: Date): string {
  return i18n.t('dates.dayTitleAndWeek', { day: formatDayTitle(day), number: isoWeekOf(day) })
}

const THURSDAY = 4
const DAYS_IN_A_WEEK = 7

/** ISO 8601: the week holding the year's first Thursday is the first one. */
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

const monthTitleFormat = () =>
  localized('month title', (locale) => new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric' }))

/** "Novembre 2026". */
export function formatMonthTitle(day: Date): string {
  return capitalized(monthTitleFormat().format(day))
}

/** `2026-11` -> "novembre 2026". */
export function formatMonth(month: string): string {
  return monthTitleFormat().format(new Date(`${month}-01T00:00`))
}

/** "décembre", "December" in English. */
export function formatMonthName(day: Date): string {
  return localized('month name', (locale) => new Intl.DateTimeFormat(locale, { month: 'long' })).format(day)
}

/** "mar.", "Tue" in English. */
export function formatWeekday(day: Date): string {
  return localized('weekday', (locale) => new Intl.DateTimeFormat(locale, { weekday: 'short' })).format(day)
}

/** "dimanche", "Sunday" in English. */
export function formatWeekdayName(day: Date): string {
  return localized('weekday name', (locale) => new Intl.DateTimeFormat(locale, { weekday: 'long' })).format(
    day,
  )
}

export const capitalized = (text: string) => text.charAt(0).toUpperCase() + text.slice(1)

const DAY_MS = 86_400_000
const startOfDay = (moment: Date) =>
  new Date(moment.getFullYear(), moment.getMonth(), moment.getDate()).getTime()

type Clock = Record<'day' | 'month' | 'year' | 'hour' | 'minute', string>

/** The clock's figures only, in any language. */
const CLOCK_LOCALE = 'en-US'
const clockFormats = new Map<string | undefined, Intl.DateTimeFormat>()

function clockOf(moment: Date, timeZone?: string): Clock {
  const parts = clockFormatOf(timeZone).formatToParts(moment)
  const part = (type: keyof Clock) => parts.find((each) => each.type === type)?.value ?? ''

  return {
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
  const format = new Intl.DateTimeFormat(CLOCK_LOCALE, {
    day: 'numeric',
    month: 'numeric',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hourCycle: 'h23',
    timeZone,
  })
  clockFormats.set(timeZone, format)
  return format
}

/** "+33 3 88 11 22 33" -> "tel:+33388112233". */
export function telUrl(phoneNumber: string): string {
  return `tel:${phoneNumber.replace(/[^\d+]/g, '')}`
}

const UNITS = ['bytes', 'kilobytes', 'megabytes', 'gigabytes'] as const
const KILO = 1024

/** 2048 -> "2 Ko", 1572864 -> "1,5 Mo"; "1.5 MB" in English. */
export function formatSize(bytes: number): string {
  const power = Math.min(Math.floor(Math.log(Math.max(bytes, 1)) / Math.log(KILO)), UNITS.length - 1)
  const size = localized('size', (locale) => new Intl.NumberFormat(locale, { maximumFractionDigits: 1 }))

  return i18n.t(`sizes.${UNITS[power] ?? 'bytes'}`, { size: size.format(bytes / KILO ** power) })
}
