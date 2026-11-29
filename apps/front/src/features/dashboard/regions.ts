/** France's regions since 2016, and its overseas departments and territories as one. */
export type Region =
  | 'auvergneRhoneAlpes'
  | 'bourgogneFrancheComte'
  | 'bretagne'
  | 'centreValDeLoire'
  | 'corse'
  | 'grandEst'
  | 'hautsDeFrance'
  | 'ileDeFrance'
  | 'normandie'
  | 'nouvelleAquitaine'
  | 'occitanie'
  | 'paysDeLaLoire'
  | 'provenceAlpesCoteDAzur'
  | 'overseas'

type Place = { postalCode?: string | null; country?: string | null }

/**
 * Each region's departments, by the first two digits of their postal codes. Corsica's are all 20. The table is built
 * when a region is read, never while the module loads: its mutants would then run against every test
 * (docs/architecture/tests.md, "A static mutant").
 */
function departmentsByRegion(): [Region, string[]][] {
  return [
    ['auvergneRhoneAlpes', ['01', '03', '07', '15', '26', '38', '42', '43', '63', '69', '73', '74']],
    ['bourgogneFrancheComte', ['21', '25', '39', '58', '70', '71', '89', '90']],
    ['bretagne', ['22', '29', '35', '56']],
    ['centreValDeLoire', ['18', '28', '36', '37', '41', '45']],
    ['corse', ['20']],
    ['grandEst', ['08', '10', '51', '52', '54', '55', '57', '67', '68', '88']],
    ['hautsDeFrance', ['02', '59', '60', '62', '80']],
    ['ileDeFrance', ['75', '77', '78', '91', '92', '93', '94', '95']],
    ['normandie', ['14', '27', '50', '61', '76']],
    ['nouvelleAquitaine', ['16', '17', '19', '23', '24', '33', '40', '47', '64', '79', '86', '87']],
    ['occitanie', ['09', '11', '12', '30', '31', '32', '34', '46', '48', '65', '66', '81', '82']],
    ['paysDeLaLoire', ['44', '49', '53', '72', '85']],
    ['provenceAlpesCoteDAzur', ['04', '05', '06', '13', '83', '84']],
    ['overseas', ['97', '98']],
  ]
}

const FRANCE = 'FR'

/** The French region a place is in, read from its postal code, or none for a place abroad. */
export function regionOf({ postalCode, country }: Place): Region | null {
  if (country && country !== FRANCE) return null

  const department = postalCode?.slice(0, 2)

  return (
    departmentsByRegion().find(([, departments]) => department && departments.includes(department))?.[0] ??
    null
  )
}

export type RegionCount = { region: Region; count: number }

const LEADING_REGIONS = 3

/**
 * The three regions that hold the most places, with their counts, and how many places the other regions hold
 * together. A place without a region, abroad or without a postal code, is counted nowhere.
 */
export function leadingRegionsOf(places: Place[]): { leading: RegionCount[]; others: number } {
  const counts = countsByRegion(places).sort((one, another) => another.count - one.count)

  return { leading: counts.slice(0, LEADING_REGIONS), others: sumOf(counts.slice(LEADING_REGIONS)) }
}

const sumOf = (counts: RegionCount[]) => counts.reduce((sum, { count }) => sum + count, 0)

function countsByRegion(places: Place[]): RegionCount[] {
  const counts = new Map<Region, number>()
  for (const region of places.map(regionOf)) {
    if (region) counts.set(region, (counts.get(region) ?? 0) + 1)
  }

  return [...counts].map(([region, count]) => ({ region, count }))
}
