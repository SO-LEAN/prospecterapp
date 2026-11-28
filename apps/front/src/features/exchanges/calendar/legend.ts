import type { Channel } from '@/shared/ui/event/channel'
import { type ExchangeFamily, FAMILY_OF_CHANNEL } from '@/shared/ui/event/family'

/** What the calendar's legend names and filters, in its order: each family of exchanges, and the to-dos. */
export const LEGEND = ['meeting', 'video', 'call', 'toDo', 'written'] as const satisfies readonly (
  | ExchangeFamily
  | 'toDo'
)[]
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
