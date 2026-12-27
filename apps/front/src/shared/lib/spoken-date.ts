import { daysAfter, lastWeekday, monthsAfter, nextWeekday, startOfDay } from './days-after'
import { isoDayOf } from './iso-day'

/** "2026-12-21" and "10:00". */
export type SpokenDate = { day: string; time: string | null }

/** `plainly` writes these words the same way. */
const TODAY = "aujourd'hui"
const DAYS_FROM_TODAY: Record<string, number> = {
  'avant-hier': -2,
  hier: -1,
  [TODAY]: 0,
  demain: 1,
  'apres-demain': 2,
}

/** The days are indexed by their number in `Date.getDay()`. */
const WEEKDAYS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi']
/** "jeu" names Thursday, "j" names nothing. */
const SHORTEST_WEEKDAY = 3
const WEEK = 7

const HOURS_IN_A_DAY = 24
const MINUTES_IN_AN_HOUR = 60

/** It applies to a day named without its full date, « jeudi » or « 21/12 ». */
export type Towards = 'future' | 'past'

/** "jeu 10h", "dans 2 sem", "21/12", "demain 14h30". */
export function readSpokenDate(text: string, now: Date, towards: Towards = 'future'): SpokenDate | null {
  const said = timeApart(plainly(text))
  const day = said && dayNamed(said.dayPart, now, towards)
  if (!said || !day) return null

  return { day: isoDayOf(day), time: said.time }
}

type DayReader = (dayPart: string, now: Date, towards: Towards) => Date | null

const dayFromToday: DayReader = (dayPart, now) => {
  const days = DAYS_FROM_TODAY[dayPart]

  return days === undefined ? null : daysAfter(now, days)
}

const WEEKDAY_TOWARDS: Record<Towards, (day: Date, weekday: number) => Date> = {
  future: nextWeekday,
  past: lastWeekday,
}

/** "jeu" or "jeudi": the next Thursday, a week away on a Thursday. Towards the past, the last one. */
const aDayOfTheWeek: DayReader = (dayPart, now, towards) => {
  const weekday =
    dayPart.length >= SHORTEST_WEEKDAY ? WEEKDAYS.findIndex((name) => name.startsWith(dayPart)) : -1

  return weekday === -1 ? null : WEEKDAY_TOWARDS[towards](now, weekday)
}

/** "dans 3 j", "dans 2 sem", "dans 1 mois". */
const A_DELAY = /^dans (\d+) (j|jours?|sem|semaines?|mois)$/

/** The units are keyed by their first letter. */
const DELAY_UNITS: Record<string, (day: Date, count: number) => Date> = {
  j: daysAfter,
  s: (day, count) => daysAfter(day, count * WEEK),
  m: monthsAfter,
}

const afterADelay: DayReader = (dayPart, now) => {
  const said = A_DELAY.exec(dayPart)
  const after = said && DELAY_UNITS[said[2]?.charAt(0) ?? '']

  return after ? after(now, Number(said[1])) : null
}

/** "21/12", "21/12/2027" or "21/12/27". */
const A_DATE_IN_DIGITS = /^(\d{1,2})\/(\d{1,2})(?:\/(\d{2}|\d{4}))?$/
/** "21 dec", "21 decembre" or "1 fevrier 2028". */
const A_DATE_IN_WORDS = /^(\d{1,2}) ([a-z]{3,})(?: (\d{4}))?$/

const MONTHS = [
  'janvier',
  'fevrier',
  'mars',
  'avril',
  'mai',
  'juin',
  'juillet',
  'aout',
  'septembre',
  'octobre',
  'novembre',
  'decembre',
]

const A_CENTURY = 2000

const dateInDigits: DayReader = (dayPart, now, towards) => {
  const said = A_DATE_IN_DIGITS.exec(dayPart)

  return said ? dateOn(Number(said[1]), Number(said[2]) - 1, said[3], now, towards) : null
}

const dateInWords: DayReader = (dayPart, now, towards) => {
  const said = A_DATE_IN_WORDS.exec(dayPart)
  const month = said ? MONTHS.findIndex((name) => name.startsWith(said[2] ?? '')) : -1

  return said && month !== -1 ? dateOn(Number(said[1]), month, said[3], now, towards) : null
}

/** A date said without its year: this year's, or else the next year's or the last year's. */
const YEAR_TOWARDS: Record<Towards, { otherYear: number; reached: (day: Date, today: Date) => boolean }> = {
  future: { otherYear: 1, reached: (day, today) => day >= today },
  past: { otherYear: -1, reached: (day, today) => day <= today },
}

/** The month counted from 0. Without a year, the next such day, or the last one towards the past. */
function dateOn(
  dayOfMonth: number,
  month: number,
  year: string | undefined,
  now: Date,
  towards: Towards,
): Date | null {
  const inTheYear = (fullYear: number) => new Date(fullYear, month, dayOfMonth)
  const { otherYear, reached } = YEAR_TOWARDS[towards]
  const date = year
    ? inTheYear(Number(year) + (year.length === 2 ? A_CENTURY : 0))
    : [now.getFullYear(), now.getFullYear() + otherYear]
        .map(inTheYear)
        .find((day) => reached(day, startOfDay(now)))

  return date && date.getMonth() === month && date.getDate() === dayOfMonth ? date : null
}

const DAY_READERS: DayReader[] = [dayFromToday, aDayOfTheWeek, afterADelay, dateInDigits, dateInWords]

const dayNamed = (dayPart: string, now: Date, towards: Towards) =>
  DAY_READERS.reduce<Date | null>((found, read) => found ?? read(dayPart, now, towards), null)

/** "14h30", "9h" or "9:05". */
const A_TIME_AT_THE_END = /\s*\b(\d{1,2})(?:h(\d{2})?|:(\d{2}))$/

/** "demain 9h" -> "demain" and "09:00", today when only a time is said. */
function timeApart(text: string): { dayPart: string; time: string | null } | null {
  const said = A_TIME_AT_THE_END.exec(text)
  if (!said) return { dayPart: text, time: null }
  const [whole, hours = '', minutes = said[3] ?? '00'] = said
  if (Number(hours) >= HOURS_IN_A_DAY || Number(minutes) >= MINUTES_IN_AN_HOUR) return null

  return { dayPart: text.slice(0, -whole.length) || TODAY, time: `${hours.padStart(2, '0')}:${minutes}` }
}

/** " Le 1  Déc. " -> "1 dec". */
const plainly = (text: string) =>
  text
    .trim()
    .replace(/\s+/g, ' ')
    .toLowerCase()
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '')
    .replaceAll('’', "'")
    .replace(/\.(?=\s|$)/g, '')
    .replace(/^le /, '')
