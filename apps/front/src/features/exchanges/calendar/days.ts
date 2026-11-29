import { type HolidayCalendar, type PublicHoliday, publicHolidayOn } from '@/shared/lib/public-holidays'
import { type SchoolHolidays, schoolHolidaysOn } from '@/shared/lib/school-holidays'

/**
 * What the calendar's background says about a day. Unlike the sales calendar, it keeps every fact: a public holiday
 * on a Saturday is both, and school holidays run through their weekends. A regional holiday is one that only
 * Alsace-Moselle keeps.
 */
export type DayContext = {
  weekend: boolean
  holiday: { name: PublicHoliday; regional: boolean } | null
  schoolHolidays: SchoolHolidays | null
}

const SUNDAY = 0
const SATURDAY = 6

export function contextOf(day: Date, calendar: HolidayCalendar): DayContext {
  return {
    weekend: [SATURDAY, SUNDAY].includes(day.getDay()),
    holiday: holidayOn(day, calendar),
    schoolHolidays: schoolHolidaysOn(day),
  }
}

function holidayOn(day: Date, calendar: HolidayCalendar): DayContext['holiday'] {
  const holiday = publicHolidayOn(day, calendar)

  return holiday && { name: holiday, regional: publicHolidayOn(day, 'national') === null }
}
