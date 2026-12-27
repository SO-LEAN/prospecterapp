import { minutesOnTheClock } from '@/shared/lib/format'

export function cityOf(timeZone: string): string {
  return (timeZone.split('/').pop() ?? timeZone).replaceAll('_', ' ')
}

const MINUTE_MS = 60_000

export function endOf(slot: string, minutes: number): string {
  return new Date(new Date(slot).getTime() + minutes * MINUTE_MS).toISOString()
}

export type Row = { minutes: number; afterAGap: boolean }

/** A row that starts after the previous row's slot ended comes after a gap: 13h45 then 18h00 for slots of 15 minutes. */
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
