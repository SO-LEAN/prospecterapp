import { countryNames } from '@/shared/i18n'

const frequent = ['FR', 'BE', 'CH', 'LU', 'DE', 'GB', 'ES', 'IT']

/** The ISO 3166-1 codes in force, which the API accepts. The browser also names withdrawn codes. */
const isoCodes =
  `AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV
BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM
FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM
JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR
MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS
RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ
UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW`.split(/\s+/)

export type Country = { code: string; name: string }

const all: Country[] = isoCodes.map((code) => ({ code, name: countryNames.of(code) ?? code }))

export const frequentCountries: Country[] = frequent.flatMap((code) =>
  all.filter((country) => country.code === code),
)

export const otherCountries: Country[] = all
  .filter((country) => !frequent.includes(country.code))
  .sort((a, b) => a.name.localeCompare(b.name, 'fr'))

export function countryName(code: string | null | undefined): string | null {
  return code ? (countryNames.of(code) ?? code) : null
}

/**
 * The code of the country a member wrote by its ISO code or by its French name, as the list shows it, whatever its
 * capitals and accents. Null for a country the list lacks.
 */
export function countryCodeOf(written: string): string | null {
  const typed = written.trim()

  return (
    all.find((country) => isTheSameName(country.code, typed) || isTheSameName(country.name, typed))?.code ??
    null
  )
}

/** Two names that differ only by their capitals or their accents. */
const isTheSameName = (name: string, written: string) =>
  name.localeCompare(written, 'fr', { sensitivity: 'base' }) === 0
