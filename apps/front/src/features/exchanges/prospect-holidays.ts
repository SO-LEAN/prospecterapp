import type { SalesCalendar } from '@/shared/lib/sales-calendar'
import {
  SCHOOL_ZONES,
  type SchoolHolidays,
  type SchoolZone,
  schoolHolidaysOn,
} from '@/shared/lib/school-holidays'
import { type Locality, schoolZoneOf } from '@/shared/lib/school-zones'

export type ProspectPlace = Locality & { city?: string | null }

export type PlacesOnHoliday = { places: string[]; zone: SchoolZone; holidays: SchoolHolidays }

/** Grouped by zone, in the zones' order. */
export function placesOnHoliday(
  places: readonly ProspectPlace[],
  day: Date,
  calendar: SalesCalendar,
): PlacesOnHoliday[] {
  return SCHOOL_ZONES.flatMap((zone) => {
    const holidays = schoolHolidaysOn(day, zone, calendar)
    const inTheZone = places.filter((place) => schoolZoneOf(place) === zone)
    return holidays && inTheZone.length > 0
      ? [{ places: [...new Set(inTheZone.map(nameOf))], zone, holidays }]
      : []
  })
}

const nameOf = (place: ProspectPlace) => place.city || (place.postalCode ?? '')
