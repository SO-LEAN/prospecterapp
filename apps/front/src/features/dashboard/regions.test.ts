import { describe, expect, it } from 'vitest'
import { leadingRegionsOf, regionOf } from './regions'

const inFrance = (postalCode: string) => ({ postalCode, country: 'FR' })

describe('regionOf', () => {
  it.each([
    ['75015', 'ileDeFrance'],
    ['67000', 'grandEst'],
    ['69001', 'auvergneRhoneAlpes'],
    ['35000', 'bretagne'],
    ['20000', 'corse'],
    ['97400', 'overseas'],
    ['21000', 'bourgogneFrancheComte'],
    ['45000', 'centreValDeLoire'],
    ['59000', 'hautsDeFrance'],
    ['76000', 'normandie'],
    ['33000', 'nouvelleAquitaine'],
    ['31000', 'occitanie'],
    ['44000', 'paysDeLaLoire'],
    ['13001', 'provenceAlpesCoteDAzur'],
  ])('reads the region of %s from its department', (postalCode, region) => {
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
