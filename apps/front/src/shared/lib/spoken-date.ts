import { currentLanguage, type Language } from '@/shared/i18n/language'
import { daysAfter, lastWeekday, monthsAfter, nextWeekday, startOfDay } from './days-after'
import { isoDayOf } from './iso-day'

/** "2026-12-21" and "10:00". */
export type SpokenDate = { day: string; time: string | null }

/** "jeu" names Thursday, "j" names nothing. */
const SHORTEST_WEEKDAY = 3
const WEEK = 7

const HOURS_IN_A_DAY = 24
const MINUTES_IN_AN_HOUR = 60

/** It applies to a day named without its full date, « jeudi » or « 21/12 ». */
export type Towards = 'future' | 'past'

/** "jeu 10h", "dans 2 sem", "21/12", "demain 14h30"; "thu 10am", "in 2 weeks", "12/21", "tomorrow 2:30pm" in English. */
export function readSpokenDate(text: string, now: Date, towards: Towards = 'future'): SpokenDate | null {
  const words = VOCABULARIES[currentLanguage()]
  const said = timeApart(plainly(text, words), words)
  const day = said && dayNamed(said.dayPart, now, towards, words)
  if (!said || !day) return null

  return { day: isoDayOf(day), time: said.time }
}

/** The hours and minutes a time says, and the text that says them. */
type Time = { whole: string; hours: number; minutes: number }

/** The words of a language, in lower case, without their accents, as `plainly` writes what is typed. */
type Vocabulary = {
  today: string
  daysFromToday: Record<string, number>
  /** Indexed by their number in `Date.getDay()`. */
  weekdays: string[]
  /** Its count, then its unit. */
  aDelay: RegExp
  /** The units, keyed by their first letter. */
  delayUnits: Record<string, (day: Date, count: number) => Date>
  /** The capture groups of the day and the month in a date written in digits. */
  aDateInDigits: { day: number; month: number }
  /** A date written in words, and the capture groups of its day, its month's name and its year. */
  aDateInWords: { pattern: RegExp; day: number; month: number; year: number }
  months: string[]
  timeAtTheEnd: (text: string) => Time | null
  /** What may come before a date: « le 21/12 », "on 12/21". */
  before: RegExp
}

/** An hour no clock shows, so that the time is refused rather than read as no time. */
const NO_HOUR = HOURS_IN_A_DAY
const NOON = 12

const WEEKS = (day: Date, count: number) => daysAfter(day, count * WEEK)

/** "14h30", "9h" or "9:05". */
const A_FRENCH_TIME = /\s*\b(\d{1,2})(?:h(\d{2})?|:(\d{2}))$/
/** "2pm", "2:30 pm", "12am". */
const A_TIME_ON_A_12_HOUR_CLOCK = /\s*\b(\d{1,2})(?::(\d{2}))?\s*(am|pm)$/
/** "14:30". */
const A_TIME_ON_A_24_HOUR_CLOCK = /\s*\b(\d{1,2}):(\d{2})$/

function frenchTime(text: string): Time | null {
  const said = A_FRENCH_TIME.exec(text)

  return said && { whole: said[0], hours: Number(said[1]), minutes: Number(said[2] ?? said[3] ?? 0) }
}

/** 12am is midnight and 12pm is noon. */
function englishTime(text: string): Time | null {
  const twelve = A_TIME_ON_A_12_HOUR_CLOCK.exec(text)
  if (twelve) {
    const hours = Number(twelve[1])
    const afternoon = twelve[3] === 'pm' ? NOON : 0
    const onTheClock = hours >= 1 && hours <= NOON ? (hours % NOON) + afternoon : NO_HOUR

    return { whole: twelve[0], hours: onTheClock, minutes: Number(twelve[2] ?? 0) }
  }
  const clock = A_TIME_ON_A_24_HOUR_CLOCK.exec(text)

  return clock && { whole: clock[0], hours: Number(clock[1]), minutes: Number(clock[2]) }
}

const VOCABULARIES: Record<Language, Vocabulary> = {
  fr: {
    today: "aujourd'hui",
    daysFromToday: { 'avant-hier': -2, hier: -1, "aujourd'hui": 0, demain: 1, 'apres-demain': 2 },
    weekdays: ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'],
    aDelay: /^dans (\d+) (j|jours?|sem|semaines?|mois)$/,
    delayUnits: { j: daysAfter, s: WEEKS, m: monthsAfter },
    aDateInDigits: { day: 1, month: 2 },
    aDateInWords: { pattern: /^(\d{1,2}) ([a-z]{3,})(?: (\d{4}))?$/, day: 1, month: 2, year: 3 },
    months: [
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
    ],
    timeAtTheEnd: frenchTime,
    before: /^le /,
  },
  en: {
    today: 'today',
    daysFromToday: {
      'the day before yesterday': -2,
      yesterday: -1,
      today: 0,
      tomorrow: 1,
      'the day after tomorrow': 2,
    },
    weekdays: ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'],
    aDelay: /^in (\d+) (d|days?|w|wks?|weeks?|mo|months?)$/,
    delayUnits: { d: daysAfter, w: WEEKS, m: monthsAfter },
    aDateInDigits: { day: 2, month: 1 },
    aDateInWords: { pattern: /^([a-z]{3,}) (\d{1,2}),?(?: (\d{4}))?$/, day: 2, month: 1, year: 3 },
    months: [
      'january',
      'february',
      'march',
      'april',
      'may',
      'june',
      'july',
      'august',
      'september',
      'october',
      'november',
      'december',
    ],
    timeAtTheEnd: englishTime,
    before: /^on /,
  },
}

type DayReader = (dayPart: string, now: Date, towards: Towards, words: Vocabulary) => Date | null

const dayFromToday: DayReader = (dayPart, now, _towards, words) => {
  const days = words.daysFromToday[dayPart]

  return days === undefined ? null : daysAfter(now, days)
}

const WEEKDAY_TOWARDS: Record<Towards, (day: Date, weekday: number) => Date> = {
  future: nextWeekday,
  past: lastWeekday,
}

/** "jeu" or "jeudi": the next Thursday, a week away on a Thursday. Towards the past, the last one. */
const aDayOfTheWeek: DayReader = (dayPart, now, towards, words) => {
  const weekday =
    dayPart.length >= SHORTEST_WEEKDAY ? words.weekdays.findIndex((name) => name.startsWith(dayPart)) : -1

  return weekday === -1 ? null : WEEKDAY_TOWARDS[towards](now, weekday)
}

/** "dans 3 j", "dans 2 sem", "dans 1 mois"; "in 3 days", "in 2 wks", "in 1 mo". */
const afterADelay: DayReader = (dayPart, now, _towards, words) => {
  const said = words.aDelay.exec(dayPart)
  const after = said && words.delayUnits[said[2]?.charAt(0) ?? '']

  return after ? after(now, Number(said[1])) : null
}

/** "21/12", "21/12/2027" or "21/12/27"; month first in English. */
const A_DATE_IN_DIGITS = /^(\d{1,2})\/(\d{1,2})(?:\/(\d{2}|\d{4}))?$/

const A_CENTURY = 2000

const dateInDigits: DayReader = (dayPart, now, towards, { aDateInDigits: places }) => {
  const said = A_DATE_IN_DIGITS.exec(dayPart)

  return said ? dateOn(Number(said[places.day]), Number(said[places.month]) - 1, said[3], now, towards) : null
}

/** "21 dec", "21 decembre" or "1 fevrier 2028"; "dec 21", "december 21" or "feb 1, 2028" in English. */
const dateInWords: DayReader = (dayPart, now, towards, { aDateInWords: places, months }) => {
  const said = places.pattern.exec(dayPart)
  const month = said ? months.findIndex((name) => name.startsWith(said[places.month] ?? '')) : -1

  return said && month !== -1
    ? dateOn(Number(said[places.day]), month, said[places.year], now, towards)
    : null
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

const dayNamed = (dayPart: string, now: Date, towards: Towards, words: Vocabulary) =>
  DAY_READERS.reduce<Date | null>((found, read) => found ?? read(dayPart, now, towards, words), null)

const twoDigits = (figure: number) => String(figure).padStart(2, '0')

/** "demain 9h" -> "demain" and "09:00", today when only a time is said. */
function timeApart(text: string, words: Vocabulary): { dayPart: string; time: string | null } | null {
  const said = words.timeAtTheEnd(text)
  if (!said) return { dayPart: text, time: null }
  if (said.hours >= HOURS_IN_A_DAY || said.minutes >= MINUTES_IN_AN_HOUR) return null

  return {
    dayPart: text.slice(0, -said.whole.length) || words.today,
    time: `${twoDigits(said.hours)}:${twoDigits(said.minutes)}`,
  }
}

/** " Le 1  Déc. " -> "1 dec". */
const plainly = (text: string, words: Vocabulary) =>
  text
    .trim()
    .replace(/\s+/g, ' ')
    .toLowerCase()
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '')
    .replaceAll('’', "'")
    .replace(/\.(?=\s|$)/g, '')
    .replace(words.before, '')
