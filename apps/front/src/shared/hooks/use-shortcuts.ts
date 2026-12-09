import { useContext, useEffect, useEffectEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { create } from 'zustand'
import { fr } from '@/shared/i18n/fr'
import { type KeysCard, KeysCardContext, mayReadKeysIn, useCountAsReadingKeys } from './use-active-card'

/** What a shortcut does, as the help names it. */
export type ShortcutAction = keyof (typeof fr)['shortcuts']['does']

/** A shortcut as the help shows it: the keys pressed one after the other, and what it does. */
export type KeyShortcut = { keys: readonly string[]; does: ShortcutAction }

/** A key as a table reads it and the help lists it: a letter in upper case, whatever its case, a named key by its name. */
export const keyNamed = (key: string) => (key.length === 1 ? key.toUpperCase() : key)

/** A key that the help, a card's key list and a button show by a symbol or a word, such as ↓ for ArrowDown. */
const isNamed = (key: string): key is keyof (typeof fr)['shortcuts']['keys'] =>
  Object.hasOwn(fr.shortcuts.keys, key)

/** Shows a key by its symbol or its word when it has one (« Suppr » for Delete), and any other as it is. */
export function useKeyShown(): (key: string) => string {
  const { t } = useTranslation()
  return (key) => (isNamed(key) ? t(`shortcuts.keys.${key}`) : key)
}

/** The shortcuts of a table that maps each key it reads to what the key does. */
export function shortcutsIn(table: Record<string, { does: ShortcutAction }>): KeyShortcut[] {
  return Object.entries(table).map(([key, { does }]) => ({ keys: [keyNamed(key)], does }))
}

/** The keys that have two meanings among a screen's shortcuts. */
export function conflictsIn(shortcuts: readonly KeyShortcut[]): string[] {
  const pressed = shortcuts.map(({ keys }) => keys.join(' '))
  const startingASequence = shortcuts.filter(({ keys }) => keys.length > 1).map(({ keys }) => keys[0])
  return pressed.filter((keys, index) => pressed.indexOf(keys) !== index || startingASequence.includes(keys))
}

/** The shortcuts each mounted component publishes, as one entry per component, with the enclosing card. */
const usePublished = create<{
  entries: readonly { shortcuts: readonly KeyShortcut[]; card: KeysCard | null }[]
}>(() => ({ entries: [] }))

/** Publishes a component's shortcuts to the help and to the enclosing card's key list while the component is mounted. */
export function useShortcutsShown(shortcuts: readonly KeyShortcut[]) {
  const card = useContext(KeysCardContext)
  useEffect(() => {
    const entry = { shortcuts, card }
    usePublished.setState(({ entries }) => ({ entries: [...entries, entry] }))
    return () =>
      usePublished.setState(({ entries }) => ({ entries: entries.filter((other) => other !== entry) }))
  }, [shortcuts, card])
}

/** The shortcuts the components shown on the page read now. */
export function useShortcutsOnThePage(): readonly KeyShortcut[] {
  const entries = usePublished((state) => state.entries)
  return entries.flatMap(({ shortcuts }) => shortcuts)
}

/** The shortcuts that the enclosing card's components read now. */
export function useCardShortcuts(): readonly KeyShortcut[] {
  const card = useContext(KeysCardContext)
  const entries = usePublished((state) => state.entries)
  return entries.filter((entry) => entry.card === card).flatMap(({ shortcuts }) => shortcuts)
}

/** What a component that reads no key of its own publishes. */
export const NO_SHORTCUTS: readonly KeyShortcut[] = []

const FIELDS = ['INPUT', 'TEXTAREA', 'SELECT']
const EDITABLE = '[contenteditable=""], [contenteditable="true"]'
/** A dialog or a side panel over the page. */
const A_DIALOG =
  '[data-slot="dialog-content"], [data-slot="alert-dialog-content"], [data-slot="sheet-content"]'
/** An open drop-down list or menu, whose own keys search it. */
const AN_OPEN_LIST = '[role="listbox"], [role="menu"]'
/**
 * An open drop-down, such as a date picker. A drop-down marked `data-leaves-keys-to-the-page` is left out: the
 * calendar's small month is, because the calendar's keys also drive it.
 */
const A_DROP_DOWN = '[data-slot="popover-content"]:not([data-leaves-keys-to-the-page])'

/**
 * Listens once on the window and reads each key pressed with `read`. It takes each key that `read` reads, and calls the
 * latest `onKey` with it. It ignores a key that `read` does not read, and a key that another listener already handled.
 * With `beforeThePage`, it reads each key before the page does, and the page never sees a key it takes. Inside a card
 * with keys (`CardWithKeys`), it reads keys only while that card is the page's active card.
 */
export function useKeysReadBy<Key>(
  read: (event: KeyboardEvent) => Key | undefined,
  onKey: (key: Key) => void,
  { beforeThePage = false }: { beforeThePage?: boolean } = {},
) {
  const readNow = useEffectEvent(read)
  const onKeyNow = useEffectEvent(onKey)
  const card = useContext(KeysCardContext)
  useCountAsReadingKeys()

  useEffect(() => {
    const listener = (event: KeyboardEvent) => {
      if (!mayReadKeysIn(card)) return
      const key = readNow(event)
      if (key === undefined || event.defaultPrevented) return
      event.preventDefault()
      if (beforeThePage) event.stopPropagation()
      onKeyNow(key)
    }
    window.addEventListener('keydown', listener, { capture: beforeThePage })
    return () => window.removeEventListener('keydown', listener, { capture: beforeThePage })
  }, [beforeThePage, card])
}

/**
 * Whether a page may read the key: not while the member types in a field or holds a modifier, nor in a dialog, a panel
 * or a drop-down open over the page. Those keys belong to the field, the browser, the dialog or the drop-down.
 */
export function readsAPageKey(event: KeyboardEvent): boolean {
  return !(
    event.altKey ||
    event.ctrlKey ||
    event.metaKey ||
    isTyping(event.target) ||
    overThePage(event.target)
  )
}

/** Whether the target is in a dialog, a panel or a drop-down open over the page. */
export function overThePage(target: EventTarget | null): boolean {
  return target instanceof Element && target.closest(`${A_DIALOG}, ${AN_OPEN_LIST}, ${A_DROP_DOWN}`) !== null
}

export function isTyping(target: EventTarget | null): boolean {
  return (
    target instanceof HTMLElement && (FIELDS.includes(target.tagName) || target.closest(EDITABLE) !== null)
  )
}
