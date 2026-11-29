import { daysAfter, monthsAfter, nextWeekday, startOfDay } from './days-after'
import type { HolidayCalendar } from './public-holidays'
import { isWorkingDay, workingDayAfter } from './sales-calendar'

/** The sales date picker's shortcuts, in the order it offers them. */
export const DATE_SHORTCUTS = ['tomorrow', 'monday', 'inAWeek', 'inAMonth', 'inThreeWorkingDays'] as const

export type DateShortcut = (typeof DATE_SHORTCUTS)[number] | 'today'

/** The shortcuts a picker offers: « Aujourd'hui » first when it is asked for, as for a to-do. */
export const dateShortcuts = ({ offersToday }: { offersToday: boolean }): DateShortcut[] =>
  offersToday ? ['today', ...DATE_SHORTCUTS] : [...DATE_SHORTCUTS]

/** The day a shortcut reaches, and the working day it proposes: the same one, or the first working day after it. */
export type ResolvedShortcut = { reached: Date; proposed: Date }

const MONDAY = 1
const WEEK = 7
const WORKING_DAYS = 3

const REACHED: Record<DateShortcut, (today: Date, calendar: HolidayCalendar) => Date> = {
  today: (today) => today,
  tomorrow: (today) => daysAfter(today, 1),
  monday: (today) => nextWeekday(today, MONDAY),
  inAWeek: (today) => daysAfter(today, WEEK),
  inAMonth: (today) => monthsAfter(today, 1),
  inThreeWorkingDays: (today, calendar) =>
    Array.from({ length: WORKING_DAYS }).reduce<Date>((day) => workingDayAfter(day, calendar, 1), today),
}

/** Where a shortcut leads from now, under the account's public holidays. */
export function resolvedShortcut(
  shortcut: DateShortcut,
  now: Date,
  calendar: HolidayCalendar,
): ResolvedShortcut {
  const reached = REACHED[shortcut](startOfDay(now), calendar)

  return {
    reached,
    proposed: isWorkingDay(reached, calendar) ? reached : workingDayAfter(reached, calendar, 1),
  }
}
