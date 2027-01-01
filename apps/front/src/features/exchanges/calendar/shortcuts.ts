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
import { currentLanguage, type Language, useLanguage } from '@/shared/i18n/language'
import type { View } from './dates'

export type Shortcut = { kind: 'today' } | { kind: 'step'; step: 1 | -1 } | { kind: 'view'; view: View }

type Shortcuts = Record<string, { shortcut: Shortcut; does: ShortcutAction }>

const MOVES: Shortcuts = {
  T: { shortcut: { kind: 'today' }, does: 'calendarToday' },
  ArrowLeft: { shortcut: { kind: 'step', step: -1 }, does: 'previousPeriod' },
  ArrowRight: { shortcut: { kind: 'step', step: 1 }, does: 'nextPeriod' },
}

/** Each view's key is its name's first letter, in the language the front speaks. */
const VIEWS_BY_KEY: Record<Language, Record<string, View>> = {
  en: { M: 'month', W: 'week', D: 'day', A: 'agenda' },
  fr: { M: 'month', S: 'week', J: 'day', A: 'agenda' },
}

const calendarShortcutsIn = (language: Language): Shortcuts => ({
  ...MOVES,
  ...Object.fromEntries(
    Object.entries(VIEWS_BY_KEY[language]).map(([key, view]) => [
      key,
      { shortcut: { kind: 'view', view }, does: view },
    ]),
  ),
})

const SHORTCUTS: Record<Language, Shortcuts> = {
  en: calendarShortcutsIn('en'),
  fr: calendarShortcutsIn('fr'),
}

export const CALENDAR_SHORTCUTS: Record<Language, readonly KeyShortcut[]> = {
  en: shortcutsIn(SHORTCUTS.en),
  fr: shortcutsIn(SHORTCUTS.fr),
}

/**
 * No shortcut while the member types, or with a modifier, because those keys belong to the field or to the browser.
 * No shortcut in a dialog, a panel or a drop-down open over the calendar, because its keys are its own.
 */
export function shortcutOf(event: Pick<KeyboardEvent, 'key' | 'target' | 'altKey' | 'ctrlKey' | 'metaKey'>) {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || overThePage(event.target))
    return undefined
  return SHORTCUTS[currentLanguage()][keyNamed(event.key)]?.shortcut
}

export function useCalendarShortcuts(onShortcut: (shortcut: Shortcut) => void) {
  useKeysReadBy(shortcutOf, onShortcut)
  useShortcutsShown(CALENDAR_SHORTCUTS[useLanguage()])
}
