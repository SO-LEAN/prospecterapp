import type { TFunction } from 'i18next'
import type { SchoolZone, ZonesOnHoliday } from './school-holidays'

/** "vacances de Noël" and "zone B", "vacances d’hiver" and "zones A et C": school holidays, then their zones. */
export const namesOfZonesOnHoliday = (
  { holidays, zones }: ZonesOnHoliday,
  t: TFunction,
): [string, string] => [t(`dates.schoolHolidays.${holidays}`), zonesOf(zones, t)]

const ZONES_LIST = new Intl.ListFormat('fr', { type: 'conjunction' })

/** "zone B", "zones A, B et C". */
const zonesOf = (zones: SchoolZone[], t: TFunction) =>
  t('dates.schoolZones', { count: zones.length, zones: ZONES_LIST.format(zones) })
