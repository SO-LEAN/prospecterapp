import type { Channel } from '@/shared/ui/event/channel'
import { type ExchangeFamily, FAMILY_OF_CHANNEL } from '@/shared/ui/event/family'
import type { DayContext } from './days'

/** What the calendar shows on its days: each family of exchanges, and the to-dos. */
export const EVENTS = ['meeting', 'video', 'call', 'toDo', 'written'] as const satisfies readonly (
  | ExchangeFamily
  | 'toDo'
)[]

/** What the calendar's background shows about its days. */
export const CONTEXT = ['holidays', 'schoolHolidays'] as const

/** What the calendar's legend names and filters, in its order. */
export const LEGEND = [...EVENTS, ...CONTEXT] as const
export type LegendEntry = (typeof LEGEND)[number]

/** A period's exchanges and to-dos, without those the member hides from the legend. */
export function shownOf<Exchange extends { exchange: { channel: Channel } }, ToDo>(
  calendar: { items: Exchange[]; toDos: ToDo[] },
  hidden: readonly LegendEntry[],
): { items: Exchange[]; toDos: ToDo[] } {
  return {
    items: calendar.items.filter(({ exchange }) => !hidden.includes(FAMILY_OF_CHANNEL[exchange.channel])),
    toDos: hidden.includes('toDo') ? [] : calendar.toDos,
  }
}

/** A day's context, without what the member hides from the legend. */
export function contextShownOf(context: DayContext, hidden: readonly LegendEntry[]): DayContext {
  return {
    weekend: context.weekend,
    holiday: hidden.includes('holidays') ? null : context.holiday,
    schoolHolidays: hidden.includes('schoolHolidays') ? [] : context.schoolHolidays,
  }
}
