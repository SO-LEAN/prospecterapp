import { useEffect, useRef, useState } from 'react'
import { isTyping, keyNamed, overThePage, useKeysReadBy } from './use-shortcuts'

/** The keys a focused link or button answers itself. A list reads them only from the page or from one of its rows. */
const A_CONTROLS_OWN_KEYS = ['ArrowDown', 'ArrowUp', 'Enter']

/**
 * Reads a key of the list, whatever its case. It reads no key pressed with a modifier, typed in a field, or pressed in
 * a dialog, a panel or a drop-down list over the list. It reads a key that a link or a button answers itself only from the page or from
 * a row's holder.
 */
function keyOfTheList(
  event: KeyboardEvent,
  keys: readonly string[],
  holders: readonly (HTMLElement | null)[],
): string | undefined {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || overThePage(event.target))
    return undefined
  const key = keyNamed(event.key)
  if (!keys.includes(key)) return undefined
  return !A_CONTROLS_OWN_KEYS.includes(key) || isThePageOrOneOf(event.target, holders) ? key : undefined
}

/** The row a list lands on shows in the middle of the screen, with the rows around it. */
const IN_THE_MIDDLE: ScrollIntoViewOptions = { block: 'center' }

const isThePageOrOneOf = (target: EventTarget | null, holders: readonly (HTMLElement | null)[]) =>
  target === document.body || holders.some((holder) => holder === target)

type Keys = {
  /** The keys the list reads, as `keyNamed` names them. */
  keys: readonly string[]
  /** Acts on the active row with a key the list reads. */
  onKey: (key: string, active: number) => void
  /** Gives the first row's holder the focus once the list opens, so that the keys act at once. */
  focusesTheFirstRow?: boolean
  /** The row the list shows elsewhere, as its preview does, which the active row becomes; -1 for none. */
  follows?: number
  /**
   * The row the list returns to once it shows, such as the row chosen before leaving the list; -1 for none. The list
   * returns to it once: the same row shown elsewhere later, by a new search, leaves the focus where it is.
   */
  landsOn?: number
}

/**
 * A list's active row, the one its keys act on: the first row until another one is activated. Each row has a holder,
 * the control that takes the focus for it. The list reads its keys on the whole page, so they act before anything
 * holds the focus. A list may give its first row the focus once it opens, unless the member types in a field.
 */
export function useActiveRow<Holder extends HTMLElement>(
  rows: number,
  { keys, onKey, focusesTheFirstRow = false, follows = -1, landsOn = -1 }: Keys,
) {
  const [activated, setActivated] = useState(0)
  const active = Math.min(activated, rows - 1)
  const holders = useRef<(Holder | null)[]>([])
  useEffect(() => {
    if (focusesTheFirstRow && !isTyping(document.activeElement))
      holders.current[0]?.focus({ preventScroll: true })
  }, [focusesTheFirstRow])
  useEffect(() => {
    if (follows >= 0) setActivated(follows)
  }, [follows])
  const landed = useRef(false)
  useEffect(() => {
    if (landsOn < 0 || landed.current) return
    landed.current = true
    setActivated(landsOn)
    const holder = holders.current[landsOn]
    holder?.focus({ preventScroll: true })
    holder?.scrollIntoView(IN_THE_MIDDLE)
  }, [landsOn])
  useKeysReadBy(
    (event) => keyOfTheList(event, keys, holders.current),
    (key) => onKey(key, active),
  )

  return {
    active,
    /** Activates a row, as the focus does when it enters it. */
    activate: setActivated,
    /** Activates the row the pointer moves over, and gives it the focus, unless the member types in a field. */
    pointAt: (index: number) => {
      setActivated(index)
      if (!isTyping(document.activeElement)) holders.current[index]?.focus({ preventScroll: true })
    },
    /** The control that takes the focus for a row, once it is rendered. */
    holderAt: (index: number) => holders.current[index] ?? null,
    /** Keeps a row's holder. */
    holds: (index: number) => (holder: Holder | null) => {
      holders.current[index] = holder
    },
  }
}
