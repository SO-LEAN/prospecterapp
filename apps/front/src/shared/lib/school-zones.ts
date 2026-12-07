import type { SchoolZone } from './school-holidays'

/** Where a place is, as far as its school holiday zone goes. */
export type Locality = { postalCode?: string | null; country?: string | null }

/**
 * Each zone's departments, by their académies: A for Besançon, Bordeaux, Clermont-Ferrand, Dijon, Grenoble, Limoges,
 * Lyon and Poitiers; B for Aix-Marseille, Amiens, Lille, Nancy-Metz, Nantes, Nice, Normandie, Orléans-Tours, Reims,
 * Rennes and Strasbourg; C for Créteil, Montpellier, Paris, Toulouse and Versailles. Corsica and the overseas
 * departments have none of these zones.
 */
const DEPARTMENTS: Record<SchoolZone, readonly string[]> = {
  A: [
    ...['25', '39', '70', '90'],
    ...['24', '33', '40', '47', '64'],
    ...['03', '15', '43', '63'],
    ...['21', '58', '71', '89'],
    ...['07', '26', '38', '73', '74'],
    ...['19', '23', '87'],
    ...['01', '42', '69'],
    ...['16', '17', '79', '86'],
  ],
  B: [
    ...['04', '05', '13', '84'],
    ...['02', '60', '80'],
    ...['59', '62'],
    ...['54', '55', '57', '88'],
    ...['44', '49', '53', '72', '85'],
    ...['06', '83'],
    ...['14', '27', '50', '61', '76'],
    ...['18', '28', '36', '37', '41', '45'],
    ...['08', '10', '51', '52'],
    ...['22', '29', '35', '56'],
    ...['67', '68'],
  ],
  C: [
    ...['77', '93', '94'],
    ...['11', '30', '34', '48', '66'],
    ...['75'],
    ...['09', '12', '31', '32', '46', '65', '81', '82'],
    ...['78', '91', '92', '95'],
  ],
}

const ZONE_OF_DEPARTMENT = new Map(
  Object.entries(DEPARTMENTS).flatMap(([zone, departments]) =>
    departments.map((department) => [department, zone as SchoolZone] as const),
  ),
)

const FRANCE = 'FR'

/**
 * The school holiday zone of a place in France, by its department: the first two digits of its postal code. An address
 * that names no country is taken to be in France.
 */
export function schoolZoneOf({ postalCode, country }: Locality): SchoolZone | null {
  if ((country ?? FRANCE) !== FRANCE) return null

  return ZONE_OF_DEPARTMENT.get(postalCode?.slice(0, 2) ?? '') ?? null
}
