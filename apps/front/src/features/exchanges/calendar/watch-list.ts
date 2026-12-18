import {
  isWeekend,
  type PublicHoliday,
  publicHolidayOn,
  type SalesCalendar,
} from '@/shared/lib/sales-calendar'
import { type SchoolHolidays, type SchoolZone, schoolHolidaysOn } from '@/shared/lib/school-holidays'
import type { Channel } from '@/shared/ui/event/channel'
import { addDays, daysOf, startOfDay } from './dates'
import type { CalendarExchange } from './queries'

export type ExchangeToWatch = {
  exchange: Pick<CalendarExchange['exchange'], 'id' | 'channel' | 'status' | 'occurredAt'>
}

export type WatchLine =
  /** An exchange to come on a weekend day or a public holiday. */
  | { kind: 'exchange'; day: Date; id: string; channel: Channel; holiday: PublicHoliday | null }
  /** School holidays that start on a day in some of the chosen zones. */
  | { kind: 'schoolHolidays'; day: Date; holidays: SchoolHolidays; zones: SchoolZone[] }
  /** Public holidays in a row from a day. They are regional when Alsace-Moselle alone keeps one of them. */
  | { kind: 'publicHolidays'; day: Date; holidays: PublicHoliday[]; regional: boolean }

type Watched = {
  /** The shown month's first day. */
  month: Date
  now: Date
  /** The exchanges of the shown month and of the next. */
  exchanges: readonly ExchangeToWatch[]
  calendar: SalesCalendar
  zones: readonly SchoolZone[]
}

/**
 * What the calendar flags in the shown month and the next, from now on, the soonest first and five lines at most: an
 * exchange to come on a day off, the school holidays that start in the chosen zones, and the public holidays.
 */
export function watchListOf({ month, now, exchanges, calendar, zones }: Watched): WatchLine[] {
  const end = firstOfTheMonthAfterTheNext(month)
  const days = daysOf({ first: laterOf(month, startOfDay(now)), end })

  return [
    ...exchangesOnADayOff(exchanges, { month, now, end, calendar }),
    ...schoolHolidaysStarting(days, zones, calendar),
    ...publicHolidaysInARow(days, calendar),
  ]
    .sort((one, other) => one.day.getTime() - other.day.getTime())
    .slice(0, MOST_LINES)
}

const MOST_LINES = 5

type Window = { month: Date; now: Date; end: Date; calendar: SalesCalendar }

function exchangesOnADayOff(
  exchanges: readonly ExchangeToWatch[],
  { month, now, end, calendar }: Window,
): WatchLine[] {
  return exchanges.flatMap(({ exchange }) => {
    const moment = new Date(exchange.occurredAt)
    const day = startOfDay(moment)
    const holiday = publicHolidayOn(day, calendar)?.holiday ?? null
    const toCome = exchange.status === 'planned' && moment > now && month <= day && day < end

    return toCome && (isWeekend(day) || holiday)
      ? [{ kind: 'exchange' as const, day, id: exchange.id, channel: exchange.channel, holiday }]
      : []
  })
}

function schoolHolidaysStarting(
  days: Date[],
  zones: readonly SchoolZone[],
  calendar: SalesCalendar,
): WatchLine[] {
  return days.flatMap((day) => {
    const starting = zones.flatMap((zone) => {
      const holidays = schoolHolidaysOn(day, zone, calendar)
      return holidays && holidays !== schoolHolidaysOn(addDays(day, -1), zone, calendar)
        ? [{ holidays, zone }]
        : []
    })

    return [...new Set(starting.map(({ holidays }) => holidays))].map((holidays) => ({
      kind: 'schoolHolidays' as const,
      day,
      holidays,
      zones: starting.filter((each) => each.holidays === holidays).map(({ zone }) => zone),
    }))
  })
}

type PublicHolidays = Extract<WatchLine, { kind: 'publicHolidays' }>

function publicHolidaysInARow(days: Date[], calendar: SalesCalendar): WatchLine[] {
  const rows: PublicHolidays[] = []

  for (const day of days) {
    const holiday = publicHolidayOn(day, calendar)
    if (!holiday) continue

    const last = rows.at(-1)
    if (last && addDays(last.day, last.holidays.length).getTime() === day.getTime()) {
      last.holidays.push(holiday.holiday)
      last.regional ||= holiday.regional
    } else {
      rows.push({ kind: 'publicHolidays', day, holidays: [holiday.holiday], regional: holiday.regional })
    }
  }

  return rows
}

const laterOf = (one: Date, other: Date) => (one > other ? one : other)

const firstOfTheMonthAfterTheNext = (month: Date) => new Date(month.getFullYear(), month.getMonth() + 2, 1)
