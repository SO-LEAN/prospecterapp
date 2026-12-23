import type { Window } from './mutations'

export const WEEKDAYS = [
  'monday',
  'tuesday',
  'wednesday',
  'thursday',
  'friday',
  'saturday',
  'sunday',
] as const
export type Weekday = (typeof WEEKDAYS)[number]

const WORKING_DAYS: readonly Weekday[] = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday']

export type Hours = { from: string; to: string }
export type DayWindows = { on: boolean; windows: Hours[] }
export type WeekWindows = Record<Weekday, DayWindows>

const A_DAY_OFF: DayWindows = { on: false, windows: [{ from: '09:00', to: '12:00' }] }
const QUARTERS_IN_AN_HOUR = 4

export const QUARTER_HOURS = Array.from({ length: 24 * QUARTERS_IN_AN_HOUR }, (_, quarter) => {
  const hours = String(Math.floor(quarter / QUARTERS_IN_AN_HOUR)).padStart(2, '0')
  const minutes = String((quarter % QUARTERS_IN_AN_HOUR) * 15).padStart(2, '0')
  return `${hours}:${minutes}`
})
const LAST_QUARTER_HOUR = '23:45'

export function weekOf(windows: Window[]): WeekWindows {
  return Object.fromEntries(
    WEEKDAYS.map((day) => {
      const ofTheDay = windows
        .filter((window) => window.weekday === day)
        .map(({ from, to }) => ({ from, to }))
      return [day, ofTheDay.length > 0 ? { on: true, windows: ofTheDay } : A_DAY_OFF]
    }),
  ) as WeekWindows
}

export function windowsOf(week: WeekWindows): Window[] {
  return WEEKDAYS.filter((day) => week[day].on).flatMap((day) =>
    week[day].windows.map(({ from, to }) => ({ weekday: day, from, to })),
  )
}

export function canTakeAnotherWindow(day: DayWindows): boolean {
  return day.on && day.windows.at(-1)?.to !== LAST_QUARTER_HOUR
}

export function withAddedWindow(day: DayWindows): DayWindows {
  const from = day.windows.at(-1)?.to ?? LAST_QUARTER_HOUR
  const to = QUARTER_HOURS[QUARTER_HOURS.indexOf(from) + QUARTERS_IN_AN_HOUR] ?? LAST_QUARTER_HOUR
  return { ...day, windows: [...day.windows, { from, to }] }
}

export function withChangedWindow(day: DayWindows, index: number, hours: Partial<Hours>): DayWindows {
  return {
    ...day,
    windows: day.windows.map((window, at) => (at === index ? { ...window, ...hours } : window)),
  }
}

export function withoutWindow(day: DayWindows, index: number): DayWindows {
  return { ...day, windows: day.windows.filter((_, at) => at !== index) }
}

export function copiedToWorkingDays(week: WeekWindows): WeekWindows {
  const first = WEEKDAYS.map((day) => week[day]).find((day) => day.on)
  if (!first) {
    return week
  }
  const copy = () => ({ on: true, windows: first.windows.map((hours) => ({ ...hours })) })
  return { ...week, ...Object.fromEntries(WORKING_DAYS.map((day) => [day, copy()])) }
}
