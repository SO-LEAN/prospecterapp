import { describe, expect, it } from 'vitest'
import { THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { placesOnHoliday } from './prospect-holidays'

const day = (written: string) => new Date(`${written}T00:00`)

const LYON = { postalCode: '69002', city: 'Lyon', country: 'FR' }
const GRENOBLE = { postalCode: '38000', city: 'Grenoble', country: 'FR' }
const STRASBOURG = { postalCode: '67000', city: 'Strasbourg', country: 'FR' }

/** Only zone A is on holiday: its winter holidays, before zone B's and after zone C's. */
const ONLY_ZONE_A = day('2028-03-01')

/** Zone A's winter holidays start while zone B's end, and zone C's go on. */
const ZONES_A_AND_B = day('2028-02-19')

describe('placesOnHoliday', () => {
  it('names a place whose zone is on holiday that day, with its zone and its holidays', () => {
    expect(placesOnHoliday([LYON], ONLY_ZONE_A, THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual([
      { places: ['Lyon'], zone: 'A', holidays: 'winter' },
    ])
  })

  it('names no place whose zone is at school, even while another zone is on holiday', () => {
    expect(placesOnHoliday([STRASBOURG], ONLY_ZONE_A, THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual([])
  })

  it('names the places of one zone together, each once', () => {
    expect(placesOnHoliday([LYON, GRENOBLE, LYON], ONLY_ZONE_A, THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual([
      { places: ['Lyon', 'Grenoble'], zone: 'A', holidays: 'winter' },
    ])
  })

  it('names a place without a city by its postal code', () => {
    expect(
      placesOnHoliday(
        [{ postalCode: '69002', city: null, country: 'FR' }],
        ONLY_ZONE_A,
        THE_SALES_CALENDAR_IN_STRASBOURG,
      ),
    ).toEqual([{ places: ['69002'], zone: 'A', holidays: 'winter' }])
  })

  it('names each zone on holiday, in the zones’ order', () => {
    expect(placesOnHoliday([STRASBOURG, LYON], ZONES_A_AND_B, THE_SALES_CALENDAR_IN_STRASBOURG)).toEqual([
      { places: ['Lyon'], zone: 'A', holidays: 'winter' },
      { places: ['Strasbourg'], zone: 'B', holidays: 'winter' },
    ])
  })
})
