import { describe, expect, it } from 'vitest'
import { leadingRegionsOf, regionOf } from './regions'

const inFrance = (postalCode: string) => ({ postalCode, country: 'FR' })

/** Every department, by the first two digits of its postal codes, in its region. */
const EVERY_DEPARTMENT = {
  auvergneRhoneAlpes: '01 03 07 15 26 38 42 43 63 69 73 74',
  bourgogneFrancheComte: '21 25 39 58 70 71 89 90',
  bretagne: '22 29 35 56',
  centreValDeLoire: '18 28 36 37 41 45',
  corse: '20',
  grandEst: '08 10 51 52 54 55 57 67 68 88',
  hautsDeFrance: '02 59 60 62 80',
  ileDeFrance: '75 77 78 91 92 93 94 95',
  normandie: '14 27 50 61 76',
  nouvelleAquitaine: '16 17 19 23 24 33 40 47 64 79 86 87',
  occitanie: '09 11 12 30 31 32 34 46 48 65 66 81 82',
  paysDeLaLoire: '44 49 53 72 85',
  provenceAlpesCoteDAzur: '04 05 06 13 83 84',
  overseas: '97 98',
}

describe('regionOf', () => {
  it.each(
    Object.entries(EVERY_DEPARTMENT).flatMap(([region, departments]) =>
      departments.split(' ').map((department) => [`${department}000`, region]),
    ),
  )('reads the region of %s from its department', (postalCode, region) => {
    expect(regionOf(inFrance(postalCode))).toBe(region)
  })

  it('gives no region to a place outside France', () => {
    expect(regionOf({ postalCode: '1000', country: 'BE' })).toBeNull()
  })

  it('gives no region to a place without a postal code', () => {
    expect(regionOf({ postalCode: null, country: 'FR' })).toBeNull()
  })

  it('reads the region of a postal code without a country', () => {
    expect(regionOf({ postalCode: '67000', country: null })).toBe('grandEst')
  })
})

describe('leadingRegionsOf', () => {
  const placesIn = (postalCode: string, count: number) =>
    Array.from({ length: count }, () => inFrance(postalCode))

  it('counts the places of the three leading regions, the most first, then those of the other regions, abroad left out', () => {
    const places = [
      ...placesIn('67000', 5),
      ...placesIn('75015', 9),
      ...placesIn('35000', 1),
      ...placesIn('69001', 2),
      ...placesIn('13001', 1),
      { postalCode: '1000', country: 'BE' },
    ]

    expect(leadingRegionsOf(places)).toEqual({
      leading: [
        { region: 'ileDeFrance', count: 9 },
        { region: 'grandEst', count: 5 },
        { region: 'auvergneRhoneAlpes', count: 2 },
      ],
      others: 2,
    })
  })
})
