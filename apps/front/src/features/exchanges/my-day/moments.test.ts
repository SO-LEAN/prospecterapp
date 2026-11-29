import { describe, expect, it } from 'vitest'
import { hoursShownOf, isInProgress, upcomingOf } from './moments'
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

  it('counts the exchanges to come, today’s that have not started yet and the next ones, and names the soonest', () => {
    const at11 = planned('2026-11-13T11:00:00')
    const tomorrow = planned('2026-11-14T09:00:00')

    expect(
      upcomingOf(
        { today: [planned('2026-11-13T09:00:00'), planned('2026-11-13T10:00:00'), at11], next: [tomorrow] },
        at('2026-11-13T10:00:00'),
      ),
    ).toEqual({ count: 2, soonest: at11, more: false })
  })

  it('leaves a cancelled exchange out of those to come', () => {
    const tomorrow = planned('2026-11-14T09:00:00')

    expect(
      upcomingOf(
        { today: [planned('2026-11-13T11:00:00', 'cancelled')], next: [tomorrow] },
        at('2026-11-13T10:00:00'),
      ),
    ).toEqual({ count: 1, soonest: tomorrow, more: false })
  })

  it('says more may come once my day holds as many next exchanges as it serves', () => {
    const fiveNext = [14, 15, 16, 17, 18].map((day) => planned(`2026-11-${day}T09:00:00`))

    expect(upcomingOf({ today: [], next: fiveNext }, at('2026-11-13T10:00:00'))).toEqual({
      count: 5,
      soonest: fiveNext[0],
      more: true,
    })
  })

  it('says nothing more comes while my day holds fewer next exchanges than it serves', () => {
    const fourNext = [14, 15, 16, 17].map((day) => planned(`2026-11-${day}T09:00:00`))

    expect(upcomingOf({ today: [], next: fourNext }, at('2026-11-13T10:00:00'))).toEqual({
      count: 4,
      soonest: fourNext[0],
      more: false,
    })
  })
})
