import { isoDayOf } from './iso-day'
import type { HolidayCalendar } from './public-holidays'
import { isWorkingDay, workingDayAfter } from './sales-calendar'

const QUARTER = 15
const MINUTES_IN_AN_HOUR = 60
const MINUTES_IN_A_DAY = 24 * MINUTES_IN_AN_HOUR
const OPENING = 9 * MINUTES_IN_AN_HOUR
const CLOSING = 18 * MINUTES_IN_AN_HOUR

/** "09:15": a time of day written from its minutes after midnight. */
const timeOf = (minutes: number) =>
  `${twoDigits(Math.floor(minutes / MINUTES_IN_AN_HOUR))}:${twoDigits(minutes % MINUTES_IN_AN_HOUR)}`

const twoDigits = (value: number) => String(value).padStart(2, '0')

const QUARTERS = Array.from({ length: MINUTES_IN_A_DAY / QUARTER }, (_, index) => index * QUARTER)

const isWorkingHour = (minutes: number) => minutes >= OPENING && minutes <= CLOSING

/** An exchange already planned, as the API gives it. */
export type Busy = { startsAt: string; durationInMinutes: number }

/** A moment to choose: a day, a time on that day and how long it lasts. */
export type Slot = { day: string; time: string; durationInMinutes: number }

/** Whether a slot overlaps an exchange already planned. */
export function isTaken(slot: Slot, busy: Busy[]): boolean {
  const start = startOf(slot)
  const end = start + slot.durationInMinutes * MINUTE_MS

  return busy.some((exchange) => {
    const busyStart = new Date(exchange.startsAt).getTime()
    return busyStart < end && start < busyStart + exchange.durationInMinutes * MINUTE_MS
  })
}

const MINUTE_MS = 60_000

/** The first quarter hour of a day, between 9:00 and 18:00 and still to come, that no planned exchange takes. */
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

/** A day's quarter hours, "09:00" to "18:00" first, then the others from midnight. */
export function quarterHoursOfADay(): string[] {
  return [...QUARTERS.filter(isWorkingHour), ...QUARTERS.filter((minutes) => !isWorkingHour(minutes))].map(
    timeOf,
  )
}

/** The first quarter hour still to come between 9:00 and 18:00 on a working day, from a moment on. */
export function firstWorkingSlotFrom(
  now: Date,
  calendar: HolidayCalendar,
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

/** How far the search for a working slot goes: beyond, no exchange that long fits in the working hours. */
const DAYS_SEARCHED = 31
