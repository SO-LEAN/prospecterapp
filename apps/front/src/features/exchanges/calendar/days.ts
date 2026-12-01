import { type HolidayCalendar, type PublicHoliday, publicHolidayOn } from '@/shared/lib/public-holidays'
import { isWeekend } from '@/shared/lib/sales-calendar'
import { type SchoolHolidays, type SchoolZone, schoolHolidaysOn } from '@/shared/lib/school-holidays'

/** School holidays that some of the zones shown share on a day. */
export type ZonesOnHoliday = { holidays: SchoolHolidays; zones: SchoolZone[] }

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
    schoolHolidays: zonesOnHolidayOn(day, zones),
  }
}

function holidayOn(day: Date, calendar: HolidayCalendar): DayContext['holiday'] {
  const holiday = publicHolidayOn(day, calendar)

  return holiday && { name: holiday, regional: publicHolidayOn(day, 'national') === null }
}

/** The zones on holiday on a day, grouped by their holidays, in the zones' order. */
function zonesOnHolidayOn(day: Date, zones: readonly SchoolZone[]): ZonesOnHoliday[] {
  const onHoliday = zones.flatMap((zone) => {
    const holidays = schoolHolidaysOn(day, zone)
    return holidays ? [{ holidays, zone }] : []
  })
  const holidaysOfTheDay = new Set(onHoliday.map(({ holidays }) => holidays))

  return [...holidaysOfTheDay].map((holidays) => ({
    holidays,
    zones: onHoliday.filter((each) => each.holidays === holidays).map(({ zone }) => zone),
  }))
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
