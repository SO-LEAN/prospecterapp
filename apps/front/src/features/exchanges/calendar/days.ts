import {
  isWeekend,
  type PublicHoliday,
  publicHolidayOn,
  type SalesCalendar,
} from '@/shared/lib/sales-calendar'
import {
  type SchoolHolidays,
  type SchoolZone,
  type ZonesOnHoliday,
  zonesOnHoliday,
} from '@/shared/lib/school-holidays'
import { addDays } from './dates'

/**
 * Unlike the sales calendar, it keeps every fact: a public holiday on a Saturday is both, and school holidays run
 * through their weekends.
 */
export type DayContext = {
  weekend: boolean
  holiday: { name: PublicHoliday; regional: boolean } | null
  schoolHolidays: ZonesOnHoliday[]
}

export function contextOf(day: Date, calendar: SalesCalendar, zones: readonly SchoolZone[]): DayContext {
  return {
    weekend: isWeekend(day),
    holiday: holidayOn(day, calendar),
    schoolHolidays: zonesOnHoliday(day, zones, calendar),
  }
}

function holidayOn(day: Date, calendar: SalesCalendar): DayContext['holiday'] {
  const holiday = publicHolidayOn(day, calendar)

  return holiday && { name: holiday.holiday, regional: holiday.regional }
}

export type ZoneBand = {
  zone: SchoolZone
  holidays: SchoolHolidays
  starts: boolean
  ends: boolean
  named: boolean
}

type BandsReading = { contextOfDay: (day: Date) => DayContext; zones: readonly SchoolZone[] }

/** In the zones' order. A zone at school leaves a gap, so that each zone keeps its row across the days. */
export function zoneBandsOf(
  day: Date,
  startsARow: boolean,
  { contextOfDay, zones }: BandsReading,
): (ZoneBand | null)[] {
  const context = contextOfDay(day)
  if (context.schoolHolidays.length === 0) return []
  const dayBefore = contextOfDay(addDays(day, -1))
  const dayAfter = contextOfDay(addDays(day, 1))

  return zones.map((zone) => {
    const holidays = holidaysOf(zone, context)
    const starts = holidaysOf(zone, dayBefore) !== holidays
    return (
      holidays && {
        zone,
        holidays,
        starts,
        ends: holidaysOf(zone, dayAfter) !== holidays,
        named: startsARow || starts,
      }
    )
  })
}

const holidaysOf = (zone: SchoolZone, { schoolHolidays }: DayContext) =>
  schoolHolidays.find(({ zones }) => zones.includes(zone))?.holidays ?? null
