import { isoDayOf } from './iso-day'
import { isWorkingDay, type SalesCalendar, workingDayAfter } from './sales-calendar'

const QUARTER = 15
const MINUTES_IN_AN_HOUR = 60
const MINUTES_IN_A_DAY = 24 * MINUTES_IN_AN_HOUR
const OPENING = 9 * MINUTES_IN_AN_HOUR
const CLOSING = 18 * MINUTES_IN_AN_HOUR

/** "09:15". */
const timeOf = (minutes: number) =>
  `${twoDigits(Math.floor(minutes / MINUTES_IN_AN_HOUR))}:${twoDigits(minutes % MINUTES_IN_AN_HOUR)}`

const twoDigits = (value: number) => String(value).padStart(2, '0')

const QUARTERS = Array.from({ length: MINUTES_IN_A_DAY / QUARTER }, (_, index) => index * QUARTER)

const isWorkingHour = (minutes: number) => minutes >= OPENING && minutes <= CLOSING

export type Busy = { startsAt: string; durationInMinutes: number }

export type Slot = { day: string; time: string; durationInMinutes: number }

export function isTaken(slot: Slot, busy: Busy[]): boolean {
  const start = startOf(slot)
  const end = start + slot.durationInMinutes * MINUTE_MS

  return busy.some((exchange) => {
    const busyStart = new Date(exchange.startsAt).getTime()
    return busyStart < end && start < busyStart + exchange.durationInMinutes * MINUTE_MS
  })
}

const MINUTE_MS = 60_000

/** The time lies between 9:00 and 18:00, and is still to come. */
export function firstFreeWorkingTime(
  day: string,
  now: Date,
  durationInMinutes: number,
  busy: Busy[],
): string | null {
  const isFree = (minutes: number) => {
    const slot = { day, time: timeOf(minutes), durationInMinutes }
    return startOf(slot) > now.getTime() && !isTaken(slot, busy)
  }
  const found = QUARTERS.find(
    (minutes) => minutes >= OPENING && minutes + durationInMinutes <= CLOSING && isFree(minutes),
  )

  return found === undefined ? null : timeOf(found)
}

const startOf = (slot: Slot) => new Date(`${slot.day}T${slot.time}`).getTime()

/** "09:00" to "18:00" first, then the others from midnight. */
export function quarterHoursOfADay(): string[] {
  return [...QUARTERS.filter(isWorkingHour), ...QUARTERS.filter((minutes) => !isWorkingHour(minutes))].map(
    timeOf,
  )
}

export function firstWorkingSlotFrom(
  now: Date,
  calendar: SalesCalendar,
  durationInMinutes: number,
): { day: string; time: string } | null {
  let day = new Date(now.getFullYear(), now.getMonth(), now.getDate())
  for (let searched = 0; searched < DAYS_SEARCHED; searched++) {
    const time = isWorkingDay(day, calendar)
      ? firstFreeWorkingTime(isoDayOf(day), now, durationInMinutes, [])
      : null
    if (time) return { day: isoDayOf(day), time }
    day = workingDayAfter(day, calendar, 1)
  }

  return null
}

/** Beyond, no exchange that long fits in the working hours. */
const DAYS_SEARCHED = 31
