import { minutesOnTheClock } from '@/shared/lib/format'

/** "Europe/Paris" -> "Paris", "America/New_York" -> "New York": the city that a time zone is named after. */
export function cityOf(timeZone: string): string {
  return (timeZone.split('/').pop() ?? timeZone).replaceAll('_', ' ')
}

const MINUTE_MS = 60_000

/** The end of a slot that starts at the given moment and lasts the page's minutes */
export function endOf(slot: string, minutes: number): string {
  return new Date(new Date(slot).getTime() + minutes * MINUTE_MS).toISOString()
}

/** An hour of the grid of days, as minutes on the visitor's clock, and whether a gap comes before it. */
export type Row = { minutes: number; afterAGap: boolean }

/**
 * The rows of the days shown: the hours where at least one day has a slot, free or taken, the earliest first. A row
 * that starts after the slot of the row before it ended comes after a gap: 13h45 then 18h00 for slots of 15 minutes.
 */
export function rowsOf(days: { slots: { start: string }[] }[], slotMinutes: number, timeZone: string): Row[] {
  const hours = new Set(
    days.flatMap((day) => day.slots.map((slot) => minutesOnTheClock(slot.start, timeZone))),
  )
  const sorted = [...hours].sort((one, other) => one - other)

  return sorted.map((minutes, index) => ({
    minutes,
    afterAGap: minutes > (sorted[index - 1] ?? minutes) + slotMinutes,
  }))
}
