import { describe, expect, it } from 'vitest'
import { cityOf, endOf, rowsOf } from './slots'

describe('the words of the slots', () => {
  it('names a time zone after its city, its words spaced', () => {
    expect(cityOf('America/New_York')).toBe('New York')
  })

  it('ends a slot once its minutes are over', () => {
    expect(endOf('2026-11-24T09:00:00+01:00', 30)).toBe('2026-11-24T08:30:00.000Z')
  })
})

/** A slot of a day, free or taken, at an hour of Paris in November. */
const slotAt = (day: string, time: string, taken = false) => ({ start: `${day}T${time}:00+01:00`, taken })

/** "9h15" as a row says it: its minutes on the clock. */
const minutesOf = (hour: string) => {
  const [hours = 0, minutes = 0] = hour.split('h').map(Number)
  return hours * 60 + minutes
}

const MONDAY = '2026-11-30'
const TUESDAY = '2026-11-24'

describe('the rows of the days shown', () => {
  it('are the hours where a day shown has a slot, free or taken, the earliest first, each once', () => {
    const days = [
      { day: MONDAY, slots: [slotAt(MONDAY, '09:00'), slotAt(MONDAY, '14:00')] },
      { day: TUESDAY, slots: [slotAt(TUESDAY, '09:00', true), slotAt(TUESDAY, '09:15')] },
    ]

    expect(rowsOf(days, 15, 'Europe/Paris').map((row) => row.minutes)).toEqual(
      ['9h00', '9h15', '14h00'].map(minutesOf),
    )
  })

  it('leave a gap where an hour starts after the slot before it ended', () => {
    const days = [
      {
        day: MONDAY,
        slots: [
          slotAt(MONDAY, '13:30'),
          slotAt(MONDAY, '13:45'),
          slotAt(MONDAY, '18:00'),
          slotAt(MONDAY, '18:15'),
        ],
      },
    ]

    expect(rowsOf(days, 15, 'Europe/Paris').map((row) => row.afterAGap)).toEqual([false, false, true, false])
  })

  it('leave a gap between windows that touch when the hours do not, hour-long slots from 9h00 then 11h30', () => {
    const days = [
      {
        day: MONDAY,
        slots: [
          slotAt(MONDAY, '09:00'),
          slotAt(MONDAY, '10:00'),
          slotAt(MONDAY, '11:30'),
          slotAt(MONDAY, '12:30'),
        ],
      },
    ]

    expect(rowsOf(days, 60, 'Europe/Paris').map((row) => row.afterAGap)).toEqual([false, false, true, false])
  })

  it('are on the clock of the visitor', () => {
    const days = [{ day: TUESDAY, slots: [slotAt(TUESDAY, '09:00')] }]

    expect(rowsOf(days, 15, 'Europe/London').map((row) => row.minutes)).toEqual([minutesOf('8h00')])
  })
})
