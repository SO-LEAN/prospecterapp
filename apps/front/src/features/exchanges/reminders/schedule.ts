import type { DayExchange } from '../my-day/queries'
import type { Exchange } from '../queries'

const MINUTE_MS = 60_000

/** « Dans 5 min ». */
export const SNOOZE_MS = 5 * MINUTE_MS

/** When the application opens after its moment or the tab was asleep, a reminder comes this late at most. */
const LATE_AT_MOST_MS = MINUTE_MS

export type ReminderSettings = { enabled: boolean; minutesBefore: number }

/** Keyed by exchange. A reminder shows again at `again`, when it is set. */
export type Reminded = Record<string, { occurredAt: string; again: string | null }>

/** A moved exchange makes a new reminder, whatever happened to the former one. */
export const reminderOf = (exchange: Pick<Exchange, 'id' | 'occurredAt'>) =>
  `${exchange.id}@${exchange.occurredAt}`

export function remindersDue(
  items: DayExchange[],
  settings: ReminderSettings,
  reminded: Reminded,
  now: Date,
): DayExchange[] {
  return items.filter((item) => {
    const moment = momentOf(item, settings, reminded)
    if (moment === null) {
      return false
    }
    const start = new Date(item.exchange.occurredAt).getTime()
    return moment <= now.getTime() && now.getTime() < Math.max(start, moment) + LATE_AT_MOST_MS
  })
}

export function nextReminderAt(
  items: DayExchange[],
  settings: ReminderSettings,
  reminded: Reminded,
  now: Date,
): Date | null {
  const toCome = items
    .map((item) => momentOf(item, settings, reminded))
    .filter((moment): moment is number => moment !== null && moment > now.getTime())

  return toCome.length > 0 ? new Date(Math.min(...toCome)) : null
}

function momentOf(item: DayExchange, settings: ReminderSettings, reminded: Reminded): number | null {
  const { exchange } = item
  if (!settings.enabled || exchange.status !== 'planned') {
    return null
  }
  const shown = reminded[reminderOf(exchange)]
  if (shown) {
    return shown.again === null ? null : new Date(shown.again).getTime()
  }
  return new Date(exchange.occurredAt).getTime() - settings.minutesBefore * MINUTE_MS
}
