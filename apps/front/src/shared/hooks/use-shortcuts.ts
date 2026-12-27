import { useContext, useEffect, useEffectEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { create } from 'zustand'
import { fr } from '@/shared/i18n/fr'
import { type KeysCard, KeysCardContext, mayReadKeysIn, useCountAsReadingKeys } from './use-active-card'

export type ShortcutAction = keyof (typeof fr)['shortcuts']['does']

/** The keys are pressed one after the other. */
export type KeyShortcut = { keys: readonly string[]; does: ShortcutAction }

/** A letter in upper case, whatever its case; a named key by its name. */
export const keyNamed = (key: string) => (key.length === 1 ? key.toUpperCase() : key)

/** ↓ for ArrowDown. */
const isNamed = (key: string): key is keyof (typeof fr)['shortcuts']['keys'] =>
  Object.hasOwn(fr.shortcuts.keys, key)

/** « Suppr » for Delete. */
export function useKeyShown(): (key: string) => string {
  const { t } = useTranslation()
  return (key) => (isNamed(key) ? t(`shortcuts.keys.${key}`) : key)
}

export function shortcutsIn(table: Record<string, { does: ShortcutAction }>): KeyShortcut[] {
  return Object.entries(table).map(([key, { does }]) => ({ keys: [keyNamed(key)], does }))
}

export function conflictsIn(shortcuts: readonly KeyShortcut[]): string[] {
  const pressed = shortcuts.map(({ keys }) => keys.join(' '))
  const startingASequence = shortcuts.filter(({ keys }) => keys.length > 1).map(({ keys }) => keys[0])
  return pressed.filter((keys, index) => pressed.indexOf(keys) !== index || startingASequence.includes(keys))
}

/** One entry per component. */
const usePublished = create<{
  entries: readonly { shortcuts: readonly KeyShortcut[]; card: KeysCard | null }[]
}>(() => ({ entries: [] }))

export function useShortcutsShown(shortcuts: readonly KeyShortcut[]) {
  const card = useContext(KeysCardContext)
  useEffect(() => {
    const entry = { shortcuts, card }
    usePublished.setState(({ entries }) => ({ entries: [...entries, entry] }))
    return () =>
      usePublished.setState(({ entries }) => ({ entries: entries.filter((other) => other !== entry) }))
  }, [shortcuts, card])
}

export function useShortcutsOnThePage(): readonly KeyShortcut[] {
  const entries = usePublished((state) => state.entries)
  return entries.flatMap(({ shortcuts }) => shortcuts)
}

export function useCardShortcuts(): readonly KeyShortcut[] {
  const card = useContext(KeysCardContext)
  const entries = usePublished((state) => state.entries)
  return entries.filter((entry) => entry.card === card).flatMap(({ shortcuts }) => shortcuts)
}

export const NO_SHORTCUTS: readonly KeyShortcut[] = []

const FIELDS = ['INPUT', 'TEXTAREA', 'SELECT']
const EDITABLE = '[contenteditable=""], [contenteditable="true"]'
const A_DIALOG =
  '[data-slot="dialog-content"], [data-slot="alert-dialog-content"], [data-slot="sheet-content"]'
/** Its own keys search it. */
const AN_OPEN_LIST = '[role="listbox"], [role="menu"]'
/** The calendar's small month leaves its keys to the page, because the calendar's keys also drive it. */
const A_DROP_DOWN = '[data-slot="popover-content"]:not([data-leaves-keys-to-the-page])'

/**
 * It ignores a key that another listener already handled. With `beforeThePage`, the page never sees a key it takes.
 * Inside a `CardWithKeys`, it reads keys only while that card is the page's active card.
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

/** Those keys belong to the field, the browser, the dialog or the drop-down. */
export function readsAPageKey(event: KeyboardEvent): boolean {
  return !(
    event.altKey ||
    event.ctrlKey ||
    event.metaKey ||
    isTyping(event.target) ||
    overThePage(event.target)
  )
}

export function overThePage(target: EventTarget | null): boolean {
  return target instanceof Element && target.closest(`${A_DIALOG}, ${AN_OPEN_LIST}, ${A_DROP_DOWN}`) !== null
}

export function isTyping(target: EventTarget | null): boolean {
  return (
    target instanceof HTMLElement && (FIELDS.includes(target.tagName) || target.closest(EDITABLE) !== null)
  )
}
