import type { SalesCalendar } from '@/shared/lib/sales-calendar'
import {
  SCHOOL_ZONES,
  type SchoolHolidays,
  type SchoolZone,
  schoolHolidaysOn,
} from '@/shared/lib/school-holidays'
import { type Locality, schoolZoneOf } from '@/shared/lib/school-zones'

/** Where the prospect is: one of their organizations' address. */
export type ProspectPlace = Locality & { city?: string | null }

/** The prospect's places in a zone on holiday, named by their cities. */
export type PlacesOnHoliday = { places: string[]; zone: SchoolZone; holidays: SchoolHolidays }

/** The prospect's places whose zone is on holiday on a day, grouped by zone in the zones' order. */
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

/** A place's city, or its postal code when its address names no city. */
const nameOf = (place: ProspectPlace) => place.city || (place.postalCode ?? '')
