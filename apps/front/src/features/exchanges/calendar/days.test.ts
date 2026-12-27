import { describe, expect, it } from 'vitest'
import type { SchoolZone } from '@/shared/lib/school-holidays'
import { THE_SALES_CALENDAR_IN_PARIS, THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { parseDay } from './dates'
import { contextOf, zoneBandsOf } from './days'

describe('a day’s context in the calendar', () => {
  it('leaves an ordinary working day without context', () => {
    expect(contextOf(parseDay('2026-11-12'), THE_SALES_CALENDAR_IN_PARIS, ['B'])).toEqual({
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
    expect(contextOf(parseDay(day), THE_SALES_CALENDAR_IN_PARIS, ['B']).weekend).toBe(weekend)
  })

  it('names a public holiday that the whole country keeps', () => {
    expect(contextOf(parseDay('2026-11-11'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B']).holiday).toEqual({
      name: 'armistice',
      regional: false,
    })
  })

  it('says that Alsace-Moselle alone keeps Saint Stephen’s Day', () => {
    expect(contextOf(parseDay('2026-12-26'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B']).holiday).toEqual({
      name: 'saintStephensDay',
      regional: true,
    })
  })

  it('names no holiday on Saint Stephen’s Day outside Alsace-Moselle', () => {
    expect(contextOf(parseDay('2026-12-26'), THE_SALES_CALENDAR_IN_PARIS, ['B']).holiday).toBeNull()
  })

  it.each([
    ['2026-12-18', []],
    ['2026-12-19', [{ holidays: 'christmas', zones: ['B'] }]],
    ['2027-01-03', [{ holidays: 'christmas', zones: ['B'] }]],
    ['2027-01-04', []],
  ])('names zone B’s school holidays on %s, weekend days included', (day, schoolHolidays) => {
    expect(contextOf(parseDay(day), THE_SALES_CALENDAR_IN_PARIS, ['B']).schoolHolidays).toEqual(
      schoolHolidays,
    )
  })

  it('groups the zones shown that share the same school holidays on a day', () => {
    expect(
      contextOf(parseDay('2027-02-15'), THE_SALES_CALENDAR_IN_PARIS, ['A', 'B', 'C']).schoolHolidays,
    ).toEqual([{ holidays: 'winter', zones: ['A', 'C'] }])
  })
})

describe('a day’s bands of school holidays in the calendar', () => {
  const ALL_ZONES: SchoolZone[] = ['A', 'B', 'C']
  const contextOfDay = (day: Date) => contextOf(day, THE_SALES_CALENDAR_IN_PARIS, ALL_ZONES)
  const bandsOn = (day: string, startsARow = false) =>
    zoneBandsOf(parseDay(day), startsARow, { contextOfDay, zones: ALL_ZONES })

  it('gives each zone shown its band, in the zones’ order, a gap for a zone at school', () => {
    expect(bandsOn('2027-02-16').map((band) => band && [band.zone, band.holidays])).toEqual([
      ['A', 'winter'],
      null,
      ['C', 'winter'],
    ])
  })

  it('leaves a day out of every zone’s school holidays without bands', () => {
    expect(bandsOn('2027-03-10')).toEqual([])
  })

  it('starts a zone’s band on the first day of its holidays only', () => {
    expect(bandsOn('2027-02-13').map((band) => band && [band.zone, band.starts])).toEqual([
      ['A', true],
      null,
      ['C', false],
    ])
  })

  it('ends a zone’s band on the last day of its holidays only', () => {
    expect(bandsOn('2027-02-21').map((band) => band && [band.zone, band.ends])).toEqual([
      ['A', false],
      ['B', false],
      ['C', true],
    ])
  })

  it('names every band on the first day of a row, so that each row says which zones it shows', () => {
    expect(bandsOn('2027-02-15', true).map((band) => band && [band.zone, band.named])).toEqual([
      ['A', true],
      null,
      ['C', true],
    ])
  })

  it('names a zone’s band where it starts', () => {
    expect(bandsOn('2027-02-13').map((band) => band && [band.zone, band.named])).toEqual([
      ['A', true],
      null,
      ['C', false],
    ])
  })
})
