import { useEffect, useRef, useState } from 'react'
import { isTyping, keyNamed, overThePage, useKeysReadBy } from './use-shortcuts'

/** A list reads them only from the page or from one of its rows. */
const A_CONTROLS_OWN_KEYS = ['ArrowDown', 'ArrowUp', 'Enter']

/** It reads a key that a link or a button answers itself only from the page or from a row's holder. */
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

const IN_THE_MIDDLE: ScrollIntoViewOptions = { block: 'center' }

const isThePageOrOneOf = (target: EventTarget | null, holders: readonly (HTMLElement | null)[]) =>
  target === document.body || holders.some((holder) => holder === target)

type Keys = {
  /** `keyNamed` names the keys. */
  keys: readonly string[]
  onKey: (key: string, active: number) => void
  /** The first row's holder takes the focus once the list opens, so that the keys act at once. */
  focusesTheFirstRow?: boolean
  /** The row the list shows elsewhere, as its preview does; -1 for none. */
  follows?: number
  /** The value -1 means none. The list returns to the row once: the same row shown later leaves the focus where it is. */
  landsOn?: number
}

/** The list reads its keys on the whole page, so that they act before anything holds the focus. */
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
    activate: setActivated,
    pointAt: (index: number) => {
      setActivated(index)
      if (!isTyping(document.activeElement)) holders.current[index]?.focus({ preventScroll: true })
    },
    holderAt: (index: number) => holders.current[index] ?? null,
    holds: (index: number) => (holder: Holder | null) => {
      holders.current[index] = holder
    },
  }
}
