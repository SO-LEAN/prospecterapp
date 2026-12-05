import { type HolidayCalendar, type PublicHoliday, publicHolidayOn } from '@/shared/lib/public-holidays'
import { isWeekend } from '@/shared/lib/sales-calendar'
import {
  type SchoolHolidays,
  type SchoolZone,
  type ZonesOnHoliday,
  zonesOnHoliday,
} from '@/shared/lib/school-holidays'
import { addDays } from './dates'

/**
 * What the calendar's background says about a day. Unlike the sales calendar, it keeps every fact: a public holiday
 * on a Saturday is both, and school holidays run through their weekends. A regional holiday is one that only
 * Alsace-Moselle keeps.
 */
export type DayContext = {
  weekend: boolean
  holiday: { name: PublicHoliday; regional: boolean } | null
  schoolHolidays: ZonesOnHoliday[]
}

export function contextOf(day: Date, calendar: HolidayCalendar, zones: readonly SchoolZone[]): DayContext {
  return {
    weekend: isWeekend(day),
    holiday: holidayOn(day, calendar),
    schoolHolidays: zonesOnHoliday(day, zones),
  }
}

function holidayOn(day: Date, calendar: HolidayCalendar): DayContext['holiday'] {
  const holiday = publicHolidayOn(day, calendar)

  return holiday && { name: holiday, regional: publicHolidayOn(day, 'national') === null }
}

/** A band of school holidays at the foot of a day. It names its holidays and its zones where it starts. */
export type SchoolHolidaysBand = ZonesOnHoliday & { named: boolean }

/**
 * A day's bands of school holidays. A band is named on the day it starts, and on the first day of a row, so that
 * each row of the calendar says which holidays it shows.
 */
export function bandsOf(
  context: DayContext,
  dayBefore: DayContext,
  startsARow: boolean,
): SchoolHolidaysBand[] {
  return context.schoolHolidays.map((band) => ({
    ...band,
    named: startsARow || !dayBefore.schoolHolidays.some((before) => isTheSameBand(before, band)),
  }))
}

const isTheSameBand = (one: ZonesOnHoliday, other: ZonesOnHoliday) =>
  one.holidays === other.holidays && one.zones.join() === other.zones.join()

/** A zone's band of school holidays at the foot of a day. */
export type ZoneBand = {
  zone: SchoolZone
  holidays: SchoolHolidays
  starts: boolean
  ends: boolean
  named: boolean
}

/** What a day's bands read: each day's context, and the zones the member chose. */
type BandsReading = { contextOfDay: (day: Date) => DayContext; zones: readonly SchoolZone[] }

/**
 * A day's bands of school holidays, one for each zone shown, in the zones' order. A zone at school leaves a gap, so
 * that each zone keeps its row across the days. A day that no zone spends on holiday has no band. A band starts on
 * its zone's first day of holidays and ends on its last day. It is named where it starts and on the first day of a
 * row.
 */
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

/** The school holidays a zone is on in a day's context, or none. */
const holidaysOf = (zone: SchoolZone, { schoolHolidays }: DayContext) =>
  schoolHolidays.find(({ zones }) => zones.includes(zone))?.holidays ?? null
