import {
  isTyping,
  type KeyShortcut,
  keyNamed,
  overThePage,
  type ShortcutAction,
  shortcutsIn,
  useKeysReadBy,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import type { View } from './dates'

export type Shortcut = { kind: 'today' } | { kind: 'step'; step: 1 | -1 } | { kind: 'view'; view: View }

/** The calendar's keys: T for today, ← → for the previous and the next period, M S J A for the views, in French. */
const SHORTCUTS: Record<string, { shortcut: Shortcut; does: ShortcutAction }> = {
  T: { shortcut: { kind: 'today' }, does: 'calendarToday' },
  ArrowLeft: { shortcut: { kind: 'step', step: -1 }, does: 'previousPeriod' },
  ArrowRight: { shortcut: { kind: 'step', step: 1 }, does: 'nextPeriod' },
  M: { shortcut: { kind: 'view', view: 'month' }, does: 'month' },
  S: { shortcut: { kind: 'view', view: 'week' }, does: 'week' },
  J: { shortcut: { kind: 'view', view: 'day' }, does: 'day' },
  A: { shortcut: { kind: 'view', view: 'agenda' }, does: 'agenda' },
}

/** The same keys, as the help lists them. */
export const CALENDAR_SHORTCUTS: readonly KeyShortcut[] = shortcutsIn(SHORTCUTS)

/**
 * No shortcut while the member types, or with a modifier, because those keys belong to the field or to the browser.
 * No shortcut in a dialog, a panel or a drop-down open over the calendar, such as an exchange or a planning,
 * because its keys are its own.
 */
export function shortcutOf(event: Pick<KeyboardEvent, 'key' | 'target' | 'altKey' | 'ctrlKey' | 'metaKey'>) {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || overThePage(event.target))
    return undefined
  return SHORTCUTS[keyNamed(event.key)]?.shortcut
}

/** Listens once and calls the latest `onShortcut`. It shows its keys in the help. */
export function useCalendarShortcuts(onShortcut: (shortcut: Shortcut) => void) {
  useKeysReadBy(shortcutOf, onShortcut)
  useShortcutsShown(CALENDAR_SHORTCUTS)
}
