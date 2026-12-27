import { describe, expect, it } from 'vitest'
import { mySalesCalendarFor } from '@/test/my-sales-calendar'
import { salesCalendarOf, salesDayOf, workingDayAfter } from './sales-calendar'

const day = (written: string) => new Date(`${written}T00:00`)

const YEARS = [2025, 2026, 2027, 2028]

/** The sales calendar of an account in Strasbourg, Metz or Mulhouse, as the API answers it. */
const IN_ALSACE_MOSELLE = salesCalendarOf(YEARS.map((year) => mySalesCalendarFor(year, 'alsaceMoselle')))

/** The sales calendar of an account in Paris or Lyon, as the API answers it. */
const ELSEWHERE = salesCalendarOf(YEARS.map((year) => mySalesCalendarFor(year, 'national')))

describe('salesDayOf', () => {
  it('names the public holiday a day is', () => {
    expect(salesDayOf(day('2026-12-25'), IN_ALSACE_MOSELLE)).toEqual({
      nature: 'publicHoliday',
      holiday: 'christmas',
    })
  })

  it.each([
    ['Ascension Day 2027, in Strasbourg', '2027-05-07', IN_ALSACE_MOSELLE],
    ['Ascension Day 2026, in Paris', '2026-05-15', ELSEWHERE],
  ])(
    'sees a likely bridge on the Friday after a public holiday on a Thursday: %s',
    (_holiday, written, calendar) => {
      expect(salesDayOf(day(written), calendar)).toEqual({ nature: 'bridge' })
    },
  )

  it('sees a likely bridge on the Monday before a public holiday on a Tuesday', () => {
    expect(salesDayOf(day('2026-07-13'), ELSEWHERE)).toEqual({ nature: 'bridge' })
  })

  it('names the school holidays a working day falls in, with the zones on holiday', () => {
    expect(salesDayOf(day('2026-12-21'), IN_ALSACE_MOSELLE)).toEqual({
      nature: 'schoolHolidays',
      zonesOnHoliday: [{ holidays: 'christmas', zones: ['A', 'B', 'C'] }],
    })
  })

  it('names the school holidays of a zone other than B', () => {
    expect(salesDayOf(day('2027-02-08'), IN_ALSACE_MOSELLE)).toEqual({
      nature: 'schoolHolidays',
      zonesOnHoliday: [{ holidays: 'winter', zones: ['C'] }],
    })
  })

  it('keeps the day school starts again a working day', () => {
    expect(salesDayOf(day('2027-01-04'), IN_ALSACE_MOSELLE)).toEqual({ nature: 'workday' })
  })

  it('sees no bridge on the day before a public holiday on a Thursday', () => {
    expect(salesDayOf(day('2027-05-05'), ELSEWHERE)).toEqual({ nature: 'workday' })
  })

  it("keeps Alsace-Moselle's Good Friday a working day elsewhere", () => {
    expect(salesDayOf(day('2027-03-26'), ELSEWHERE)).toEqual({ nature: 'workday' })
  })

  it("names Alsace-Moselle's Good Friday for an account in Metz", () => {
    expect(salesDayOf(day('2027-03-26'), IN_ALSACE_MOSELLE)).toEqual({
      nature: 'publicHoliday',
      holiday: 'goodFriday',
    })
  })

  it.each([
    ['Saturday', '2026-12-26'],
    ['Sunday', '2026-12-27'],
  ])('keeps a %s a weekend day', (_weekday, written) => {
    expect(salesDayOf(day(written), ELSEWHERE)).toEqual({ nature: 'weekend', holiday: null })
  })

  it('keeps a public holiday on a Saturday a weekend day, with its name', () => {
    expect(salesDayOf(day('2026-08-15'), ELSEWHERE)).toEqual({
      nature: 'weekend',
      holiday: 'assumption',
    })
  })

  it("names Alsace-Moselle's Saint Stephen's Day on a weekend day", () => {
    expect(salesDayOf(day('2026-12-26'), IN_ALSACE_MOSELLE)).toEqual({
      nature: 'weekend',
      holiday: 'saintStephensDay',
    })
  })
})

describe('workingDayAfter', () => {
  it('skips the public holiday and the weekend after a Thursday', () => {
    expect(workingDayAfter(day('2026-12-24'), IN_ALSACE_MOSELLE, 1)).toEqual(day('2026-12-28'))
  })

  it('goes back over the weekend and the public holiday before a Monday', () => {
    expect(workingDayAfter(day('2026-12-28'), IN_ALSACE_MOSELLE, -1)).toEqual(day('2026-12-24'))
  })

  it('stops on a likely bridge', () => {
    expect(workingDayAfter(day('2026-07-10'), ELSEWHERE, 1)).toEqual(day('2026-07-13'))
  })
})

describe('salesCalendarOf', () => {
  it("keeps each public holiday the API answers by its day, with whether only the account's region keeps it", () => {
    const calendar = salesCalendarOf([mySalesCalendarFor(2026)])

    expect(calendar.publicHolidays.get('2026-04-03')).toEqual({ holiday: 'goodFriday', regional: true })
    expect(calendar.publicHolidays.get('2026-11-11')).toEqual({ holiday: 'armistice', regional: false })
    expect(calendar.publicHolidays.size).toBe(13)
  })

  it('keeps each likely bridge the API answers by its day', () => {
    expect(salesCalendarOf([mySalesCalendarFor(2026)]).likelyBridges).toEqual(
      new Set(['2026-01-02', '2026-05-15', '2026-07-13']),
    )
  })

  it('joins the answers of several years', () => {
    const calendar = salesCalendarOf([mySalesCalendarFor(2026), mySalesCalendarFor(2027)])

    expect(calendar.publicHolidays.get('2027-03-26')).toEqual({ holiday: 'goodFriday', regional: true })
    expect(calendar.likelyBridges.has('2027-11-12')).toBe(true)
  })

  it('keeps the school holidays two years share only once', () => {
    const calendar = salesCalendarOf([mySalesCalendarFor(2026), mySalesCalendarFor(2027)])

    expect(calendar.schoolHolidays.filter(({ zone, from }) => zone === 'B' && from === '2026-12-19')).toEqual(
      [{ holidays: 'christmas', zone: 'B', from: '2026-12-19', until: '2027-01-04' }],
    )
  })

  it.each(['alsaceMoselle', 'national'] as const)(
    'keeps the region whose public holidays the API answers: %s',
    (region) => {
      expect(salesCalendarOf([mySalesCalendarFor(2026, region)]).region).toBe(region)
    },
  )

  it('knows no day before the API answers, and the national public holidays apply', () => {
    expect(salesCalendarOf([])).toEqual({
      region: 'national',
      publicHolidays: new Map(),
      likelyBridges: new Set(),
      schoolHolidays: [],
    })
  })
})
