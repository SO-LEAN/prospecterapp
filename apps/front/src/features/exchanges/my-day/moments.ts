import { hoursFromMidnight } from '../calendar/time-grid'
import type { Exchange } from '../queries'
import type { DayExchange, MyDay } from './queries'

const MINUTE_MS = 60_000

/** From its start until the end of its duration. An exchange without a duration is never in progress. */
export function isInProgress(
  { occurredAt, durationInMinutes }: Pick<Exchange, 'occurredAt' | 'durationInMinutes'>,
  now: Date,
): boolean {
  const start = new Date(occurredAt).getTime()
  const end = start + (durationInMinutes ?? 0) * MINUTE_MS

  return start <= now.getTime() && now.getTime() < end
}

/** The working day my day's agenda shows, from its first hour to its last one. */
const WORKING_HOURS = { first: 8, last: 19 }

/** The hours my day's agenda shows. */
export type HoursShown = { first: number; last: number }

/**
 * The working hours, in hours from midnight, widened to the whole hours of the exchanges placed outside them, so that
 * each one shows.
 */
export function hoursShownOf(placed: { start: number; length: number }[]): HoursShown {
  return {
    first: Math.floor(Math.min(WORKING_HOURS.first, ...placed.map(({ start }) => start))),
    last: Math.ceil(Math.max(WORKING_HOURS.last, ...placed.map(({ start, length }) => start + length))),
  }
}

/** The hours my day's agenda shows: the hour before the current one, then four more. */
const HOURS_BEFORE_NOW = 1
const HOURS_SHOWN = 5
const HOURS_IN_A_DAY = 24

/**
 * The fixed window of my day's agenda, in hours from midnight: from the past hour to four hours ahead, kept within the
 * day.
 */
export function hoursShownAround(now: Date): HoursShown {
  const first = Math.min(Math.max(0, now.getHours() - HOURS_BEFORE_NOW), HOURS_IN_A_DAY - HOURS_SHOWN)

  return { first, last: first + HOURS_SHOWN }
}

/** Today's first exchange that has not started yet, else the first next one. A cancelled exchange no longer comes. */
export function soonestToComeOf(
  { today, next }: Pick<MyDay, 'today' | 'next'>,
  now: Date,
): DayExchange | undefined {
  const startsLater = ({ exchange }: DayExchange) => new Date(exchange.occurredAt) > now
  const stillHolds = ({ exchange }: DayExchange) => exchange.status !== 'cancelled'

  return [...today.filter(startsLater), ...next].find(stillHolds)
}

/** How many exchanges my day's agenda lists after the hours it shows. */
const NEXT_LISTED = 3

/**
 * The next exchanges after the hours my day's agenda shows, even on later days: today's that start once those hours
 * are over, then the next days'.
 */
export function nextAfterTheHoursShown(
  { today, next }: Pick<MyDay, 'today' | 'next'>,
  { last }: HoursShown,
): DayExchange[] {
  const startsAfterTheHoursShown = ({ exchange }: DayExchange) =>
    hoursFromMidnight(new Date(exchange.occurredAt)) >= last

  return [...today.filter(startsAfterTheHoursShown), ...next].slice(0, NEXT_LISTED)
}
