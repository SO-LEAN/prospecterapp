import { describe, expect, it } from 'vitest'
import { parseDay } from './dates'
import { contextOf } from './days'

describe('a day’s context in the calendar', () => {
  it('leaves an ordinary working day without context', () => {
    expect(contextOf(parseDay('2026-11-12'), 'national', ['B'])).toEqual({
      weekend: false,
      holiday: null,
      schoolHolidays: [],
    })
  })

  it.each([
    ['2026-11-21', true],
    ['2026-11-22', true],
    ['2026-11-20', false],
    ['2026-11-23', false],
  ])('says whether %s is a weekend day', (day, weekend) => {
    expect(contextOf(parseDay(day), 'national', ['B']).weekend).toBe(weekend)
  })

  it('names a public holiday that the whole country keeps', () => {
    expect(contextOf(parseDay('2026-11-11'), 'alsaceMoselle', ['B']).holiday).toEqual({
      name: 'armistice',
      regional: false,
    })
  })

  it('says that Alsace-Moselle alone keeps Saint Stephen’s Day', () => {
    expect(contextOf(parseDay('2026-12-26'), 'alsaceMoselle', ['B']).holiday).toEqual({
      name: 'saintStephensDay',
      regional: true,
    })
  })

  it('names no holiday on Saint Stephen’s Day outside Alsace-Moselle', () => {
    expect(contextOf(parseDay('2026-12-26'), 'national', ['B']).holiday).toBeNull()
  })

  it.each([
    ['2026-12-18', []],
    ['2026-12-19', [{ holidays: 'christmas', zones: ['B'] }]],
    ['2027-01-03', [{ holidays: 'christmas', zones: ['B'] }]],
    ['2027-01-04', []],
  ])('names zone B’s school holidays on %s, weekend days included', (day, schoolHolidays) => {
    expect(contextOf(parseDay(day), 'national', ['B']).schoolHolidays).toEqual(schoolHolidays)
  })

  it('groups the zones shown that share the same school holidays on a day', () => {
    expect(contextOf(parseDay('2027-02-15'), 'national', ['A', 'B', 'C']).schoolHolidays).toEqual([
      { holidays: 'winter', zones: ['A', 'C'] },
    ])
  })
})
