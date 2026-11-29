import {
  inADialog,
  isTyping,
  type KeyShortcut,
  useKeysReadBy,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import type { View } from './dates'

export type Shortcut = { kind: 'today' } | { kind: 'step'; step: 1 | -1 } | { kind: 'view'; view: View }

/** The calendar's keys: T for today, ← → for the previous and the next period, M S J A for the views, in French. */
const SHORTCUTS: Record<string, Shortcut> = {
  t: { kind: 'today' },
  ArrowLeft: { kind: 'step', step: -1 },
  ArrowRight: { kind: 'step', step: 1 },
  m: { kind: 'view', view: 'month' },
  s: { kind: 'view', view: 'week' },
  j: { kind: 'view', view: 'day' },
  a: { kind: 'view', view: 'agenda' },
}

/** The same keys, as the help lists them. */
export const CALENDAR_SHORTCUTS: readonly KeyShortcut[] = [
  { keys: ['T'], does: 'calendarToday' },
  { keys: ['←'], does: 'previousPeriod' },
  { keys: ['→'], does: 'nextPeriod' },
  { keys: ['M'], does: 'month' },
  { keys: ['S'], does: 'week' },
  { keys: ['J'], does: 'day' },
  { keys: ['A'], does: 'agenda' },
]

/**
 * No shortcut while the member types, or with a modifier, because those keys belong to the field or to the browser.
 * No shortcut in a dialog or a panel open over the calendar, such as an exchange or a planning, because its keys are
 * its own.
 */
export function shortcutOf(event: Pick<KeyboardEvent, 'key' | 'target' | 'altKey' | 'ctrlKey' | 'metaKey'>) {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || inADialog(event.target))
    return undefined
  return SHORTCUTS[event.key.length === 1 ? event.key.toLowerCase() : event.key]
}

/** Listens once and calls the latest `onShortcut`. It shows its keys in the help. */
export function useCalendarShortcuts(onShortcut: (shortcut: Shortcut) => void) {
  useKeysReadBy(shortcutOf, onShortcut)
  useShortcutsShown(CALENDAR_SHORTCUTS)
}
