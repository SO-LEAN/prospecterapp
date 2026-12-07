import type { TFunction } from 'i18next'
import { SCHOOL_ZONES, type SchoolZone, type ZonesOnHoliday } from './school-holidays'

/** "vacances de Noël" and "zone B", "vacances d’hiver" and "zones A et C": school holidays, then their zones. */
export const namesOfZonesOnHoliday = (
  { holidays, zones }: ZonesOnHoliday,
  t: TFunction,
): [string, string] => [t(`dates.schoolHolidays.${holidays}`), zonesOf(zones, t)]

/**
 * "vacances d’hiver, zone C", "vacances de Noël, toutes zones": a day's school holidays, with their zones. A day that
 * holds two holidays separates them with a middle dot.
 */
export const nameOfSchoolHolidays = (zonesOnHoliday: ZonesOnHoliday[], t: TFunction): string =>
  zonesOnHoliday.map((each) => nameOfHolidaysWithTheirZones(each, t)).join(' · ')

function nameOfHolidaysWithTheirZones(onHoliday: ZonesOnHoliday, t: TFunction): string {
  const [holidays, zones] = namesOfZonesOnHoliday(onHoliday, t)
  const everyZone = onHoliday.zones.length === SCHOOL_ZONES.length

  return [holidays, everyZone ? t('dates.everyZone') : zones].join(', ')
}

/** "zone B", "zones A, B et C". */
const zonesOf = (zones: SchoolZone[], t: TFunction) =>
  t('dates.schoolZones', { count: zones.length, zones: listOfZones(zones) })

const ZONES_LIST = new Intl.ListFormat('fr', { type: 'conjunction' })

/** "B", "A, B et C". */
export const listOfZones = (zones: readonly SchoolZone[]) => ZONES_LIST.format(zones)
