import { useEffect, useEffectEvent } from 'react'
import type { fr } from '@/shared/i18n/fr'

/** What a shortcut does, as the help names it. */
export type ShortcutAction = keyof (typeof fr)['shortcuts']['does']

/** A shortcut as the help shows it: the keys pressed one after the other, and what it does. */
export type KeyShortcut = { keys: readonly string[]; does: ShortcutAction }

/** The keys that have two meanings among a screen's shortcuts. */
export function conflictsIn(shortcuts: readonly KeyShortcut[]): string[] {
  const pressed = shortcuts.map(({ keys }) => keys.join(' '))
  const startingASequence = shortcuts.filter(({ keys }) => keys.length > 1).map(({ keys }) => keys[0])
  return pressed.filter((keys, index) => pressed.indexOf(keys) !== index || startingASequence.includes(keys))
}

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

export function inADialog(target: EventTarget | null): boolean {
  return target instanceof Element && target.closest(A_DIALOG) !== null
}

export function isTyping(target: EventTarget | null): boolean {
  return (
    target instanceof HTMLElement && (FIELDS.includes(target.tagName) || target.closest(EDITABLE) !== null)
  )
}
