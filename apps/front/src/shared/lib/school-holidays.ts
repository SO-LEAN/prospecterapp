import type { components } from '@/shared/api/schema'
import { isoDayOf } from './iso-day'
import type { SalesCalendar } from './sales-calendar'

export type SchoolHolidays = components['schemas']['SchoolHolidaysResource']['holidays']

export const SCHOOL_ZONES = ['A', 'B', 'C'] as const
export type SchoolZone = (typeof SCHOOL_ZONES)[number]

/** Prospecter started in this zone: Strasbourg and Nancy-Metz. */
export const DEFAULT_SCHOOL_ZONE: SchoolZone = 'B'

export type ZonesOnHoliday = { holidays: SchoolHolidays; zones: SchoolZone[] }

/** The zones come in their order. */
export function zonesOnHoliday(
  day: Date,
  zones: readonly SchoolZone[],
  calendar: SalesCalendar,
): ZonesOnHoliday[] {
  const onHoliday = zones.flatMap((zone) => {
    const holidays = schoolHolidaysOn(day, zone, calendar)
    return holidays ? [{ holidays, zone }] : []
  })
  const holidaysOfTheDay = new Set(onHoliday.map(({ holidays }) => holidays))

  return [...holidaysOfTheDay].map((holidays) => ({
    holidays,
    zones: onHoliday.filter((each) => each.holidays === holidays).map(({ zone }) => zone),
  }))
}

export function schoolHolidaysOn(
  day: Date,
  zone: SchoolZone,
  calendar: SalesCalendar,
): SchoolHolidays | null {
  const written = isoDayOf(day)

  return (
    calendar.schoolHolidays.find(
      (period) => period.zone === zone && period.from <= written && written < period.until,
    )?.holidays ?? null
  )
}
