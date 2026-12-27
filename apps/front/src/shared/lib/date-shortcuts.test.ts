import { describe, expect, it } from 'vitest'
import { THE_SALES_CALENDAR_IN_PARIS, THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { type DateShortcut, dateShortcuts, resolvedShortcut } from './date-shortcuts'

/** Wednesday 25 November 2026, 15:00, in the browser's time zone. */
const WEDNESDAY = new Date('2026-11-25T15:00')

const day = (written: string) => new Date(`${written}T00:00`)

describe('a date shortcut', () => {
  it.each<[DateShortcut, string]>([
    ['today', '2026-11-25'],
    ['tomorrow', '2026-11-26'],
    ['monday', '2026-11-30'],
    ['inAWeek', '2026-12-02'],
    ['inThreeWorkingDays', '2026-11-30'],
  ])('resolves %s to a working day', (shortcut, reached) => {
    expect(resolvedShortcut(shortcut, WEDNESDAY, THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual({
      reached: day(reached),
      proposed: day(reached),
    })
  })

  it('proposes the first working day after a public holiday and a weekend', () => {
    expect(resolvedShortcut('inAMonth', WEDNESDAY, THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual({
      reached: day('2026-12-25'),
      proposed: day('2026-12-28'),
    })
  })

  it('proposes the Tuesday after a Monday that is a public holiday', () => {
    expect(resolvedShortcut('monday', new Date('2027-03-24T15:00'), THE_SALES_CALENDAR_IN_PARIS)).toEqual({
      reached: day('2027-03-29'),
      proposed: day('2027-03-30'),
    })
  })

  it('offers today first when asked to', () => {
    expect(dateShortcuts({ offersToday: true })).toEqual([
      'today',
      'tomorrow',
      'monday',
      'inAWeek',
      'inAMonth',
      'inThreeWorkingDays',
    ])
  })

  it('offers tomorrow first otherwise', () => {
    expect(dateShortcuts({ offersToday: false })).toEqual([
      'tomorrow',
      'monday',
      'inAWeek',
      'inAMonth',
      'inThreeWorkingDays',
    ])
  })

  it('proposes the Monday after a Saturday', () => {
    expect(resolvedShortcut('tomorrow', new Date('2026-11-27T15:00'), THE_SALES_CALENDAR_IN_PARIS)).toEqual({
      reached: day('2026-11-28'),
      proposed: day('2026-11-30'),
    })
  })

  it('reaches the last day of a shorter month', () => {
    expect(resolvedShortcut('inAMonth', new Date('2027-01-31T15:00'), THE_SALES_CALENDAR_IN_PARIS)).toEqual({
      reached: day('2027-02-28'),
      proposed: day('2027-03-01'),
    })
  })
})
