import { describe, expect, it } from 'vitest'
import { THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { schoolHolidaysOn } from './school-holidays'

const day = (written: string) => new Date(`${written}T00:00`)

/** Zone B's school holidays from data.education.gouv.fr: their first day, their last one and the day school starts again. */
const ZONE_B = [
  ['allSaints', '2025-10-18', '2025-11-02', '2025-11-03'],
  ['christmas', '2025-12-20', '2026-01-04', '2026-01-05'],
  ['winter', '2026-02-14', '2026-03-01', '2026-03-02'],
  ['spring', '2026-04-11', '2026-04-26', '2026-04-27'],
  ['ascensionBridge', '2026-05-14', '2026-05-17', '2026-05-18'],
  ['summer', '2026-07-04', '2026-08-31', '2026-09-01'],
  ['allSaints', '2026-10-17', '2026-11-01', '2026-11-02'],
  ['christmas', '2026-12-19', '2027-01-03', '2027-01-04'],
  ['winter', '2027-02-20', '2027-03-07', '2027-03-08'],
  ['spring', '2027-04-17', '2027-05-02', '2027-05-03'],
  ['ascensionBridge', '2027-05-06', '2027-05-09', '2027-05-10'],
  ['summer', '2027-07-03', '2027-09-01', '2027-09-02'],
  ['allSaints', '2027-10-23', '2027-11-07', '2027-11-08'],
  ['christmas', '2027-12-18', '2028-01-02', '2028-01-03'],
  ['winter', '2028-02-05', '2028-02-20', '2028-02-21'],
  ['spring', '2028-04-08', '2028-04-23', '2028-04-24'],
  ['ascensionBridge', '2028-05-25', '2028-05-28', '2028-05-29'],
] as const

/** Zone A's and zone C's own winter and spring holidays, read like zone B's. They share zone B's other holidays. */
const OWN_HOLIDAYS = [
  ['A', 'winter', '2026-02-07', '2026-02-22', '2026-02-23'],
  ['A', 'spring', '2026-04-04', '2026-04-19', '2026-04-20'],
  ['A', 'winter', '2027-02-13', '2027-02-28', '2027-03-01'],
  ['A', 'spring', '2027-04-10', '2027-04-25', '2027-04-26'],
  ['A', 'winter', '2028-02-19', '2028-03-05', '2028-03-06'],
  ['A', 'spring', '2028-04-22', '2028-05-08', '2028-05-09'],
  ['C', 'winter', '2026-02-21', '2026-03-08', '2026-03-09'],
  ['C', 'spring', '2026-04-18', '2026-05-03', '2026-05-04'],
  ['C', 'winter', '2027-02-06', '2027-02-21', '2027-02-22'],
  ['C', 'spring', '2027-04-03', '2027-04-18', '2027-04-19'],
  ['C', 'winter', '2028-02-12', '2028-02-27', '2028-02-28'],
  ['C', 'spring', '2028-04-15', '2028-05-01', '2028-05-02'],
] as const

/** The holidays every zone shares, by their first day. */
const SHARED = ZONE_B.filter(([holidays]) => holidays !== 'winter' && holidays !== 'spring')

/** The holidays every zone shares, for zone A and for zone C. */
const SHARED_BY_ZONE = (['A', 'C'] as const).flatMap((zone) =>
  SHARED.map(([holidays, first, last]) => [zone, holidays, first, last] as const),
)

describe('schoolHolidaysOn', () => {
  it('names the school holidays a day falls in', () => {
    expect(schoolHolidaysOn(day('2026-12-21'), 'B', THE_SALES_CALENDAR_IN_STRASBOURG)).toBe('christmas')
  })

  it('starts the school holidays on their first day', () => {
    expect(schoolHolidaysOn(day('2026-12-19'), 'B', THE_SALES_CALENDAR_IN_STRASBOURG)).toBe('christmas')
  })

  it('ends the school holidays before the day school starts again', () => {
    expect(schoolHolidaysOn(day('2027-01-04'), 'B', THE_SALES_CALENDAR_IN_STRASBOURG)).toBeNull()
  })

  it.each(ZONE_B)('names the %s holidays from %s', (holidays, first) => {
    expect(schoolHolidaysOn(day(first), 'B', THE_SALES_CALENDAR_IN_STRASBOURG)).toBe(holidays)
  })

  it.each(ZONE_B)('names the %s holidays until %s', (holidays, _first, last) => {
    expect(schoolHolidaysOn(day(last), 'B', THE_SALES_CALENDAR_IN_STRASBOURG)).toBe(holidays)
  })

  it.each(ZONE_B)(
    'names no school holidays once the %s holidays from %s end',
    (_holidays, _first, _last, back) => {
      expect(schoolHolidaysOn(day(back), 'B', THE_SALES_CALENDAR_IN_STRASBOURG)).toBeNull()
    },
  )

  it('names the school holidays of the zone asked, zone A on holiday while zone B is not', () => {
    expect(schoolHolidaysOn(day('2027-02-15'), 'A', THE_SALES_CALENDAR_IN_STRASBOURG)).toBe('winter')
  })

  it('names zone C’s school holidays, zone C on holiday while zones A and B are not', () => {
    expect(schoolHolidaysOn(day('2027-02-08'), 'C', THE_SALES_CALENDAR_IN_STRASBOURG)).toBe('winter')
  })

  it.each(OWN_HOLIDAYS)('names zone %s’s %s holidays from %s', (zone, holidays, first) => {
    expect(schoolHolidaysOn(day(first), zone, THE_SALES_CALENDAR_IN_STRASBOURG)).toBe(holidays)
  })

  it.each(OWN_HOLIDAYS)('names zone %s’s %s holidays from %s until %s', (zone, holidays, _first, last) => {
    expect(schoolHolidaysOn(day(last), zone, THE_SALES_CALENDAR_IN_STRASBOURG)).toBe(holidays)
  })

  it.each(OWN_HOLIDAYS)(
    'names no school holidays for zone %s once its %s holidays from %s end',
    (zone, _holidays, _first, _last, back) => {
      expect(schoolHolidaysOn(day(back), zone, THE_SALES_CALENDAR_IN_STRASBOURG)).toBeNull()
    },
  )

  it.each(SHARED_BY_ZONE)('gives zone %s zone B’s %s holidays from %s', (zone, holidays, first) => {
    expect(schoolHolidaysOn(day(first), zone, THE_SALES_CALENDAR_IN_STRASBOURG)).toBe(holidays)
  })

  it.each(SHARED_BY_ZONE)(
    'gives zone %s zone B’s %s holidays from %s until %s',
    (zone, holidays, _first, last) => {
      expect(schoolHolidaysOn(day(last), zone, THE_SALES_CALENDAR_IN_STRASBOURG)).toBe(holidays)
    },
  )

  it('names no school holidays before the first ones it knows', () => {
    expect(schoolHolidaysOn(day('2025-10-17'), 'B', THE_SALES_CALENDAR_IN_STRASBOURG)).toBeNull()
  })
})
