import { describe, expect, it } from 'vitest'
import { schoolZoneOf } from './school-zones'

/**
 * Each zone's académies and their departments, from the ministry's « zones de vacances » (education.gouv.fr), checked
 * on 7 December 2026.
 */
const ACADEMIES = [
  ['A', 'Besançon', ['25', '39', '70', '90']],
  ['A', 'Bordeaux', ['24', '33', '40', '47', '64']],
  ['A', 'Clermont-Ferrand', ['03', '15', '43', '63']],
  ['A', 'Dijon', ['21', '58', '71', '89']],
  ['A', 'Grenoble', ['07', '26', '38', '73', '74']],
  ['A', 'Limoges', ['19', '23', '87']],
  ['A', 'Lyon', ['01', '42', '69']],
  ['A', 'Poitiers', ['16', '17', '79', '86']],
  ['B', 'Aix-Marseille', ['04', '05', '13', '84']],
  ['B', 'Amiens', ['02', '60', '80']],
  ['B', 'Lille', ['59', '62']],
  ['B', 'Nancy-Metz', ['54', '55', '57', '88']],
  ['B', 'Nantes', ['44', '49', '53', '72', '85']],
  ['B', 'Nice', ['06', '83']],
  ['B', 'Normandie', ['14', '27', '50', '61', '76']],
  ['B', 'Orléans-Tours', ['18', '28', '36', '37', '41', '45']],
  ['B', 'Reims', ['08', '10', '51', '52']],
  ['B', 'Rennes', ['22', '29', '35', '56']],
  ['B', 'Strasbourg', ['67', '68']],
  ['C', 'Créteil', ['77', '93', '94']],
  ['C', 'Montpellier', ['11', '30', '34', '48', '66']],
  ['C', 'Paris', ['75']],
  ['C', 'Toulouse', ['09', '12', '31', '32', '46', '65', '81', '82']],
  ['C', 'Versailles', ['78', '91', '92', '95']],
] as const

const DEPARTMENTS = ACADEMIES.flatMap(([zone, academy, departments]) =>
  departments.map((department) => ({ zone, academy, department })),
)

describe('schoolZoneOf', () => {
  it('places Lyon in zone A, by its department', () => {
    expect(schoolZoneOf({ postalCode: '69002', country: 'FR' })).toBe('A')
  })

  it.each(DEPARTMENTS)(
    'places the department $department, of $academy, in zone $zone',
    ({ zone, department }) => {
      expect(schoolZoneOf({ postalCode: `${department}100`, country: 'FR' })).toBe(zone)
    },
  )

  it('places no town abroad, even one whose postal code reads like a department', () => {
    expect(schoolZoneOf({ postalCode: '6900', country: 'BE' })).toBeNull()
  })

  it('takes an address without a country to be in France', () => {
    expect(schoolZoneOf({ postalCode: '67000', country: null })).toBe('B')
  })

  it.each([
    ['Corsica', '20000'],
    ['an overseas department', '97400'],
  ])('places %s in no zone A, B or C', (_where, postalCode) => {
    expect(schoolZoneOf({ postalCode, country: 'FR' })).toBeNull()
  })

  it('places no address without a postal code', () => {
    expect(schoolZoneOf({ postalCode: null, country: 'FR' })).toBeNull()
  })
})
