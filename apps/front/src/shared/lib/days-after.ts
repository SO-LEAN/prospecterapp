/** The day starts at midnight on the browser's clock. */
export function daysAfter(day: Date, days: number) {
  return new Date(day.getFullYear(), day.getMonth(), day.getDate() + days)
}

export const startOfDay = (moment: Date) => daysAfter(moment, 0)

const WEEK = 7

/** Numbered as `Date.getDay()` numbers weekdays. On that weekday, it is the one a week later. */
export function nextWeekday(day: Date, weekday: number) {
  return daysAfter(day, ((weekday - day.getDay() + WEEK - 1) % WEEK) + 1)
}

/** Numbered as `Date.getDay()` numbers weekdays. On that weekday, it is the one a week earlier. */
export function lastWeekday(day: Date, weekday: number) {
  return daysAfter(day, -(((day.getDay() - weekday + WEEK - 1) % WEEK) + 1))
}

/** 31 January, then 28 February. */
export function monthsAfter(day: Date, months: number) {
  const lastDayOfTheMonth = new Date(day.getFullYear(), day.getMonth() + months + 1, 0).getDate()

  return new Date(day.getFullYear(), day.getMonth() + months, Math.min(day.getDate(), lastDayOfTheMonth))
}
