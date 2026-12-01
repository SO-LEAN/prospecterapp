import type { TFunction } from 'i18next'
import type { SchoolZone, ZonesOnHoliday } from './school-holidays'

/** "vacances de Noël" and "zone B", "vacances d’hiver" and "zones A et C": school holidays, then their zones. */
export const namesOfZonesOnHoliday = (
  { holidays, zones }: ZonesOnHoliday,
  t: TFunction,
): [string, string] => [t(`dates.schoolHolidays.${holidays}`), zonesOf(zones, t)]

/** "zone B", "zones A, B et C". */
const zonesOf = (zones: SchoolZone[], t: TFunction) =>
  t('dates.schoolZones', { count: zones.length, zones: listOfZones(zones) })

const ZONES_LIST = new Intl.ListFormat('fr', { type: 'conjunction' })

/** "B", "A, B et C". */
export const listOfZones = (zones: readonly SchoolZone[]) => ZONES_LIST.format(zones)
