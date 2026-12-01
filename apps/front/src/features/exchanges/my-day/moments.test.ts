import { describe, expect, it } from 'vitest'
import {
  hoursShownAround,
  hoursShownOf,
  isInProgress,
  nextAfterTheHoursShown,
  soonestToComeOf,
} from './moments'
import type { DayExchange } from './queries'

const at = (moment: string) => new Date(moment)

/** Only what the moments read in my day's exchange: when it starts and what became of it. */
const planned = (occurredAt: string, status: DayExchange['exchange']['status'] = 'planned') =>
  ({ exchange: { occurredAt, status } }) as DayExchange

describe('the moments of my day', () => {
  it('knows the exchange in progress, from its start until the end of its duration', () => {
    const call = { occurredAt: '2026-11-13T10:00:00', durationInMinutes: 30 }

    expect(isInProgress(call, at('2026-11-13T09:59:00'))).toBe(false)
    expect(isInProgress(call, at('2026-11-13T10:00:00'))).toBe(true)
    expect(isInProgress(call, at('2026-11-13T10:29:00'))).toBe(true)
    expect(isInProgress(call, at('2026-11-13T10:30:00'))).toBe(false)
    expect(isInProgress({ ...call, durationInMinutes: null }, at('2026-11-13T10:10:00'))).toBe(false)
  })

  it('shows the hours from the past hour to four hours ahead', () => {
    expect(hoursShownAround(at('2026-11-13T10:20:00'))).toEqual({ first: 9, last: 14 })
  })

  it('keeps the five hours shown within the day after midnight', () => {
    expect(hoursShownAround(at('2026-11-13T00:20:00'))).toEqual({ first: 0, last: 5 })
  })

  it('keeps the five hours shown within the day late in the evening', () => {
    expect(hoursShownAround(at('2026-11-13T22:20:00'))).toEqual({ first: 19, last: 24 })
  })

  it('shows the working hours of a day whose exchanges fit in them', () => {
    expect(
      hoursShownOf([
        { start: 11, length: 0.5 },
        { start: 15, length: 1 },
      ]),
    ).toEqual({ first: 8, last: 19 })
  })

  it('widens the hours shown to the whole hours of the exchanges outside the working ones', () => {
    expect(
      hoursShownOf([
        { start: 7.5, length: 0.5 },
        { start: 19.5, length: 1 },
      ]),
    ).toEqual({ first: 7, last: 21 })
  })

  it('finds the soonest exchange to come among today’s that have not started yet, then the next ones', () => {
    const at11 = planned('2026-11-13T11:00:00')

    expect(
      soonestToComeOf(
        {
          today: [planned('2026-11-13T09:00:00'), planned('2026-11-13T10:00:00'), at11],
          next: [planned('2026-11-14T09:00:00')],
        },
        at('2026-11-13T10:00:00'),
      ),
    ).toBe(at11)
  })

  it('leaves a cancelled exchange out of those to come', () => {
    const tomorrow = planned('2026-11-14T09:00:00')

    expect(
      soonestToComeOf(
        { today: [planned('2026-11-13T11:00:00', 'cancelled')], next: [tomorrow] },
        at('2026-11-13T10:00:00'),
      ),
    ).toBe(tomorrow)
  })

  it('lists the next three exchanges after the hours shown: today’s later ones, then the next days’', () => {
    const at15 = planned('2026-11-13T15:00:00')
    const tomorrow = planned('2026-11-14T09:00:00')
    const monday = planned('2026-11-16T09:00:00')

    expect(
      nextAfterTheHoursShown(
        {
          today: [planned('2026-11-13T09:00:00'), planned('2026-11-13T13:30:00'), at15],
          next: [tomorrow, monday, planned('2026-11-17T09:00:00')],
        },
        { first: 9, last: 14 },
      ),
    ).toEqual([at15, tomorrow, monday])
  })

  it('lists today’s exchange that starts as the hours shown end', () => {
    const at14 = planned('2026-11-13T14:00:00')

    expect(nextAfterTheHoursShown({ today: [at14], next: [] }, { first: 9, last: 14 })).toEqual([at14])
  })
})
