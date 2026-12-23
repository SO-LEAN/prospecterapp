import type { Channel } from '@/shared/ui/event/channel'
import { type ExchangeFamily, FAMILY_OF_CHANNEL } from '@/shared/ui/event/family'
import type { DayContext } from './days'

export const EVENTS = ['meeting', 'video', 'call', 'toDo', 'written'] as const satisfies readonly (
  | ExchangeFamily
  | 'toDo'
)[]

export const CONTEXT = ['holidays', 'schoolHolidays'] as const

export const LEGEND = [...EVENTS, ...CONTEXT] as const
export type LegendEntry = (typeof LEGEND)[number]

export function shownOf<Exchange extends { exchange: { channel: Channel } }, ToDo>(
  calendar: { items: Exchange[]; toDos: ToDo[] },
  hidden: readonly LegendEntry[],
): { items: Exchange[]; toDos: ToDo[] } {
  return {
    items: calendar.items.filter(({ exchange }) => !hidden.includes(FAMILY_OF_CHANNEL[exchange.channel])),
    toDos: hidden.includes('toDo') ? [] : calendar.toDos,
  }
}

export function contextShownOf(context: DayContext, hidden: readonly LegendEntry[]): DayContext {
  return {
    weekend: context.weekend,
    holiday: hidden.includes('holidays') ? null : context.holiday,
    schoolHolidays: hidden.includes('schoolHolidays') ? [] : context.schoolHolidays,
  }
}
