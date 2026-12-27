import { describe, expect, it } from 'vitest'
import { THE_SALES_CALENDAR_IN_PARIS, THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { warningOn } from './non-working-day-warning'

const day = (written: string) => new Date(`${written}T00:00`)

describe('warningOn', () => {
  it('warns of a public holiday, and proposes the working days around it', () => {
    expect(warningOn(day('2026-12-25'), THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual({
      reason: { about: 'publicHoliday', holiday: 'christmas', regional: false },
      before: day('2026-12-24'),
      after: day('2026-12-28'),
    })
  })

  it('says that a public holiday kept only in Alsace-Moselle is a regional one', () => {
    expect(warningOn(day('2027-03-26'), THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual({
      reason: { about: 'publicHoliday', holiday: 'goodFriday', regional: true },
      before: day('2027-03-25'),
      after: day('2027-03-30'),
    })
  })

  it('warns of a weekend day, and proposes the Friday before and the Monday after', () => {
    expect(warningOn(day('2026-11-29'), THE_SALES_CALENDAR_IN_PARIS)).toEqual({
      reason: { about: 'weekend' },
      before: day('2026-11-27'),
      after: day('2026-11-30'),
    })
  })

  it('names the public holiday a weekend day is', () => {
    expect(warningOn(day('2026-08-15'), THE_SALES_CALENDAR_IN_PARIS)).toEqual({
      reason: { about: 'publicHoliday', holiday: 'assumption', regional: false },
      before: day('2026-08-14'),
      after: day('2026-08-17'),
    })
  })

  it('warns of the school holidays, and proposes the last working day before them and the first one after', () => {
    expect(warningOn(day('2026-12-21'), THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual({
      reason: {
        about: 'schoolHolidays',
        zonesOnHoliday: [{ holidays: 'christmas', zones: ['A', 'B', 'C'] }],
      },
      before: day('2026-12-18'),
      after: day('2027-01-04'),
    })
  })

  it('names the zones on holiday, and proposes the working days out of their holidays', () => {
    expect(warningOn(day('2027-02-08'), THE_SALES_CALENDAR_IN_PARIS)).toEqual({
      reason: { about: 'schoolHolidays', zonesOnHoliday: [{ holidays: 'winter', zones: ['C'] }] },
      before: day('2027-02-05'),
      after: day('2027-02-22'),
    })
  })

  it('proposes the working days that none of the zones on holiday spends on holiday', () => {
    expect(warningOn(day('2027-02-15'), THE_SALES_CALENDAR_IN_PARIS)).toEqual({
      reason: { about: 'schoolHolidays', zonesOnHoliday: [{ holidays: 'winter', zones: ['A', 'C'] }] },
      before: day('2027-02-05'),
      after: day('2027-03-01'),
    })
  })

  it.each([
    ['a working day', '2026-11-26'],
    ['a likely bridge, which stays a working day', '2026-07-13'],
  ])('leaves %s without a warning', (_what, written) => {
    expect(warningOn(day(written), THE_SALES_CALENDAR_IN_PARIS)).toBeNull()
  })
})
