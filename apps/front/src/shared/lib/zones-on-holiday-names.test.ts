import { describe, expect, it } from 'vitest'
import { i18n } from '@/shared/i18n'
import { nameOfSchoolHolidays } from './zones-on-holiday-names'

describe('nameOfSchoolHolidays', () => {
  it('names the school holidays and the zone on holiday', () => {
    expect(nameOfSchoolHolidays([{ holidays: 'winter', zones: ['C'] }], i18n.t)).toBe(
      'vacances d’hiver, zone C',
    )
  })

  it('names the zones while one of them is at school', () => {
    expect(nameOfSchoolHolidays([{ holidays: 'spring', zones: ['A', 'C'] }], i18n.t)).toBe(
      'vacances de printemps, zones A et C',
    )
  })

  it('says « toutes zones » when every zone is on holiday', () => {
    expect(nameOfSchoolHolidays([{ holidays: 'christmas', zones: ['A', 'B', 'C'] }], i18n.t)).toBe(
      'vacances de Noël, toutes zones',
    )
  })

  it('separates the holidays of a day that ends some holidays and starts others', () => {
    const onHoliday = [
      { holidays: 'spring' as const, zones: ['A' as const] },
      { holidays: 'ascensionBridge' as const, zones: ['B' as const, 'C' as const] },
    ]

    expect(nameOfSchoolHolidays(onHoliday, i18n.t)).toBe(
      'vacances de printemps, zone A · pont de l’Ascension, zones B et C',
    )
  })
})
