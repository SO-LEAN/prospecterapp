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

export type HoursShown = { first: number; last: number }

const HOURS_BEFORE_NOW = 1
const HOURS_SHOWN = 5
const HOURS_IN_A_DAY = 24

/** In hours from midnight, kept within the day. */
export function hoursShownAround(now: Date): HoursShown {
  const first = Math.min(Math.max(0, now.getHours() - HOURS_BEFORE_NOW), HOURS_IN_A_DAY - HOURS_SHOWN)

  return { first, last: first + HOURS_SHOWN }
}

/** A cancelled exchange no longer comes. */
export function soonestToComeOf(
  { today, next }: Pick<MyDay, 'today' | 'next'>,
  now: Date,
): DayExchange | undefined {
  const startsLater = ({ exchange }: DayExchange) => new Date(exchange.occurredAt) > now
  const stillHolds = ({ exchange }: DayExchange) => exchange.status !== 'cancelled'

  return [...today.filter(startsLater), ...next].find(stillHolds)
}

const NEXT_LISTED = 3

export function nextAfterTheHoursShown(
  { today, next }: Pick<MyDay, 'today' | 'next'>,
  { last }: HoursShown,
): DayExchange[] {
  const startsAfterTheHoursShown = ({ exchange }: DayExchange) =>
    hoursFromMidnight(new Date(exchange.occurredAt)) >= last

  return [...today.filter(startsAfterTheHoursShown), ...next].slice(0, NEXT_LISTED)
}
