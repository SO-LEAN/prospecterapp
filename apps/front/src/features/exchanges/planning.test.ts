import { describe, expect, it } from 'vitest'
import { nextQuarterHour, slotOf } from './planning'

/** Friday 13 November 2026, 10:05, in the browser's time zone. */
const FRIDAY = new Date('2026-11-13T10:05')

describe('the planning', () => {
  it('starts at the next quarter of an hour', () => {
    expect(nextQuarterHour(FRIDAY)).toEqual(new Date('2026-11-13T10:15'))
    expect(nextQuarterHour(new Date('2026-11-13T10:15'))).toEqual(new Date('2026-11-13T10:30'))
  })

  it('names a slot only once its moment and its duration are', () => {
    expect(slotOf({ date: '2026-11-17', time: '14:00', durationInMinutes: 30 })).toEqual({
      startsAt: new Date('2026-11-17T14:00').toISOString(),
      durationInMinutes: 30,
    })
    expect(slotOf({ date: '2026-11-17', time: '', durationInMinutes: 30 })).toBeNull()
    expect(slotOf({ date: '2026-11-17', time: '14:00', durationInMinutes: 481 })).toBeNull()
    expect(slotOf({ date: '2026-11-17', time: '14:00', durationInMinutes: Number.NaN })).toBeNull()
  })
})
