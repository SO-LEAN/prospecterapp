import { useEffect, useEffectEvent } from 'react'
import { create } from 'zustand'
import type { fr } from '@/shared/i18n/fr'

/** What a shortcut does, as the help names it. */
export type ShortcutAction = keyof (typeof fr)['shortcuts']['does']

/** A shortcut as the help shows it: the keys pressed one after the other, and what it does. */
export type KeyShortcut = { keys: readonly string[]; does: ShortcutAction }

/** A key as a table reads it and the help lists it: a letter in upper case, whatever its case, a named key by its name. */
export const keyNamed = (key: string) => (key.length === 1 ? key.toUpperCase() : key)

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

/** The shortcuts each mounted component publishes, as one entry per component. */
const usePublished = create<{ entries: readonly { shortcuts: readonly KeyShortcut[] }[] }>(() => ({
  entries: [],
}))

/** Publishes the shortcuts a component reads to the help, while the component is mounted. */
export function useShortcutsShown(shortcuts: readonly KeyShortcut[]) {
  useEffect(() => {
    const entry = { shortcuts }
    usePublished.setState(({ entries }) => ({ entries: [...entries, entry] }))
    return () =>
      usePublished.setState(({ entries }) => ({ entries: entries.filter((other) => other !== entry) }))
  }, [shortcuts])
}

/** The shortcuts the components shown on the page read now. */
export function useShortcutsOnThePage(): readonly KeyShortcut[] {
  const entries = usePublished((state) => state.entries)
  return entries.flatMap(({ shortcuts }) => shortcuts)
}

/** What a component that reads no key of its own publishes. */
export const NO_SHORTCUTS: readonly KeyShortcut[] = []

const FIELDS = ['INPUT', 'TEXTAREA', 'SELECT']
const EDITABLE = '[contenteditable=""], [contenteditable="true"]'
/**
 * A dialog or a side panel over the page. It excludes the small month's popover, which the calendar's keys also
 * drive.
 */
const A_DIALOG =
  '[data-slot="dialog-content"], [data-slot="alert-dialog-content"], [data-slot="sheet-content"]'

/**
 * Listens once on the window and reads each key pressed with `read`. It takes each key that `read` reads, and calls the
 * latest `onKey` with it. It ignores a key that `read` does not read, and a key that another listener already handled.
 * With `beforeThePage`, it reads each key before the page does, and the page never sees a key it takes.
 */
export function useKeysReadBy<Key>(
  read: (event: KeyboardEvent) => Key | undefined,
  onKey: (key: Key) => void,
  { beforeThePage = false }: { beforeThePage?: boolean } = {},
) {
  const readNow = useEffectEvent(read)
  const onKeyNow = useEffectEvent(onKey)

  useEffect(() => {
    const listener = (event: KeyboardEvent) => {
      const key = readNow(event)
      if (key === undefined || event.defaultPrevented) return
      event.preventDefault()
      if (beforeThePage) event.stopPropagation()
      onKeyNow(key)
    }
    window.addEventListener('keydown', listener, { capture: beforeThePage })
    return () => window.removeEventListener('keydown', listener, { capture: beforeThePage })
  }, [beforeThePage])
}

/**
 * Whether a page may read the key: not while the member types in a field or holds a modifier, nor in a dialog or a
 * panel open over the page. Those keys belong to the field, the browser or the dialog.
 */
export function readsAPageKey(event: KeyboardEvent): boolean {
  return !(
    event.altKey ||
    event.ctrlKey ||
    event.metaKey ||
    isTyping(event.target) ||
    inADialog(event.target)
  )
}

export function inADialog(target: EventTarget | null): boolean {
  return target instanceof Element && target.closest(A_DIALOG) !== null
}

export function isTyping(target: EventTarget | null): boolean {
  return (
    target instanceof HTMLElement && (FIELDS.includes(target.tagName) || target.closest(EDITABLE) !== null)
  )
}
