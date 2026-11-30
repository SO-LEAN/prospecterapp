import { describe, expect, it } from 'vitest'
import { metropolitanRegionOf } from './regions'

const inFrance = (postalCode: string) => ({ postalCode, country: 'FR' })

/** Every metropolitan department, by the first two digits of its postal codes, in its region's INSEE code. */
const EVERY_DEPARTMENT = {
  '84': '01 03 07 15 26 38 42 43 63 69 73 74',
  '27': '21 25 39 58 70 71 89 90',
  '53': '22 29 35 56',
  '24': '18 28 36 37 41 45',
  '94': '20',
  '44': '08 10 51 52 54 55 57 67 68 88',
  '32': '02 59 60 62 80',
  '11': '75 77 78 91 92 93 94 95',
  '28': '14 27 50 61 76',
  '75': '16 17 19 23 24 33 40 47 64 79 86 87',
  '76': '09 11 12 30 31 32 34 46 48 65 66 81 82',
  '52': '44 49 53 72 85',
  '93': '04 05 06 13 83 84',
}

describe('metropolitanRegionOf', () => {
  it.each(
    Object.entries(EVERY_DEPARTMENT).flatMap(([region, departments]) =>
      departments.split(' ').map((department) => [`${department}000`, region]),
    ),
  )('reads the region of %s from its department', (postalCode, region) => {
    expect(metropolitanRegionOf(inFrance(postalCode))).toBe(region)
  })

  it('gives no region to a place overseas', () => {
    expect(metropolitanRegionOf(inFrance('97400'))).toBeNull()
  })

  it('gives no region to a place outside France', () => {
    expect(metropolitanRegionOf({ postalCode: '1000', country: 'BE' })).toBeNull()
  })

  it('gives no region to a place without a postal code', () => {
    expect(metropolitanRegionOf({ postalCode: null, country: 'FR' })).toBeNull()
  })

  it('reads the region of a postal code without a country', () => {
    expect(metropolitanRegionOf({ postalCode: '67000', country: null })).toBe('44')
  })
})
