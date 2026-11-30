/** The day some days after a day, at midnight on the browser's clock. */
export function daysAfter(day: Date, days: number) {
  return new Date(day.getFullYear(), day.getMonth(), day.getDate() + days)
}

/** The day of a moment, at midnight on the browser's clock. */
export const startOfDay = (moment: Date) => daysAfter(moment, 0)

const WEEK = 7

/**
 * The next given weekday after a day, numbered as `Date.getDay()` numbers weekdays. When the day is already that
 * weekday, it is the one a week later.
 */
export function nextWeekday(day: Date, weekday: number) {
  return daysAfter(day, ((weekday - day.getDay() + WEEK - 1) % WEEK) + 1)
}

/**
 * The last given weekday before a day, numbered as `Date.getDay()` numbers weekdays. When the day is already that
 * weekday, it is the one a week earlier.
 */
export function lastWeekday(day: Date, weekday: number) {
  return daysAfter(day, -(((day.getDay() - weekday + WEEK - 1) % WEEK) + 1))
}

/** The same day some months later, or the last day of a shorter month: 31 January, then 28 February. */
export function monthsAfter(day: Date, months: number) {
  const lastDayOfTheMonth = new Date(day.getFullYear(), day.getMonth() + months + 1, 0).getDate()

  return new Date(day.getFullYear(), day.getMonth() + months, Math.min(day.getDate(), lastDayOfTheMonth))
}
