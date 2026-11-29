import { describe, expect, it } from 'vitest'
import { parseDay } from './dates'
import { contextOf } from './days'

describe('a day’s context in the calendar', () => {
  it('leaves an ordinary working day without context', () => {
    expect(contextOf(parseDay('2026-11-12'), 'national')).toEqual({
      weekend: false,
      holiday: null,
      schoolHolidays: null,
    })
  })

  it.each([
    ['2026-11-21', true],
    ['2026-11-22', true],
    ['2026-11-20', false],
    ['2026-11-23', false],
  ])('says whether %s is a weekend day', (day, weekend) => {
    expect(contextOf(parseDay(day), 'national').weekend).toBe(weekend)
  })

  it('names a public holiday that the whole country keeps', () => {
    expect(contextOf(parseDay('2026-11-11'), 'alsaceMoselle').holiday).toEqual({
      name: 'armistice',
      regional: false,
    })
  })

  it('says that Alsace-Moselle alone keeps Saint Stephen’s Day', () => {
    expect(contextOf(parseDay('2026-12-26'), 'alsaceMoselle').holiday).toEqual({
      name: 'saintStephensDay',
      regional: true,
    })
  })

  it('names no holiday on Saint Stephen’s Day outside Alsace-Moselle', () => {
    expect(contextOf(parseDay('2026-12-26'), 'national').holiday).toBeNull()
  })

  it.each([
    ['2026-12-18', null],
    ['2026-12-19', 'christmas'],
    ['2027-01-03', 'christmas'],
    ['2027-01-04', null],
  ])('names zone B’s school holidays on %s, weekend days included', (day, schoolHolidays) => {
    expect(contextOf(parseDay(day), 'national').schoolHolidays).toBe(schoolHolidays)
  })
})
