import { useEffect, useEffectEvent } from 'react'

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
 */
export function useKeysReadBy<Key>(
  read: (event: KeyboardEvent) => Key | undefined,
  onKey: (key: Key) => void,
) {
  const readNow = useEffectEvent(read)
  const onKeyNow = useEffectEvent(onKey)

  useEffect(() => {
    const listener = (event: KeyboardEvent) => {
      const key = readNow(event)
      if (key === undefined || event.defaultPrevented) return
      event.preventDefault()
      onKeyNow(key)
    }
    window.addEventListener('keydown', listener)
    return () => window.removeEventListener('keydown', listener)
  }, [])
}

export function inADialog(target: EventTarget | null): boolean {
  return target instanceof Element && target.closest(A_DIALOG) !== null
}

export function isTyping(target: EventTarget | null): boolean {
  return (
    target instanceof HTMLElement && (FIELDS.includes(target.tagName) || target.closest(EDITABLE) !== null)
  )
}
