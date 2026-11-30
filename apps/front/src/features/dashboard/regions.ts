/** A region of metropolitan France, by its INSEE code, as Reporting names it. */
export type RegionCode = string

type Place = { postalCode?: string | null; country?: string | null }

/**
 * Each metropolitan region's departments, by the first two digits of their postal codes. Corsica's are all 20. The
 * table is built when a region is read, never while the module loads: its mutants would then run against every test
 * (docs/architecture/tests.md, "A static mutant").
 */
function departmentsByRegion(): [RegionCode, string[]][] {
  return [
    ['84', ['01', '03', '07', '15', '26', '38', '42', '43', '63', '69', '73', '74']],
    ['27', ['21', '25', '39', '58', '70', '71', '89', '90']],
    ['53', ['22', '29', '35', '56']],
    ['24', ['18', '28', '36', '37', '41', '45']],
    ['94', ['20']],
    ['44', ['08', '10', '51', '52', '54', '55', '57', '67', '68', '88']],
    ['32', ['02', '59', '60', '62', '80']],
    ['11', ['75', '77', '78', '91', '92', '93', '94', '95']],
    ['28', ['14', '27', '50', '61', '76']],
    ['75', ['16', '17', '19', '23', '24', '33', '40', '47', '64', '79', '86', '87']],
    ['76', ['09', '11', '12', '30', '31', '32', '34', '46', '48', '65', '66', '81', '82']],
    ['52', ['44', '49', '53', '72', '85']],
    ['93', ['04', '05', '06', '13', '83', '84']],
  ]
}

const FRANCE = 'FR'

/**
 * The metropolitan region a place is in, read from its postal code, or none for a place overseas or abroad. It only
 * tones the sketch's dots: Reporting counts the regions.
 */
export function metropolitanRegionOf({ postalCode, country }: Place): RegionCode | null {
  if (country && country !== FRANCE) return null

  const department = postalCode?.slice(0, 2)

  return (
    departmentsByRegion().find(([, departments]) => department && departments.includes(department))?.[0] ??
    null
  )
}
