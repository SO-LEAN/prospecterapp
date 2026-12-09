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

export type QueueKey = { kind: 'move'; step: 1 | -1 } | { kind: 'gesture'; key: GestureKey }

/** The keys that move from line to line. */
const MOVES: Record<string, { step: 1 | -1; does: ShortcutAction }> = {
  J: { step: 1, does: 'nextLine' },
  K: { step: -1, does: 'previousLine' },
}

/**
 * The keys of the gestures on the active line, one per intention: F marks a to-do or an exchange done, M marks an
 * exchange missed, R postpones a to-do or moves an exchange, X cancels an exchange, Delete erases a to-do, T attaches a
 * contact. Each line's button names its key with `aria-keyshortcuts`.
 */
const GESTURES = {
  F: { does: 'done' },
  M: { does: 'missed' },
  R: { does: 'postponeOrMove' },
  X: { does: 'cancel' },
  Delete: { does: 'erase' },
  T: { does: 'attach' },
} as const satisfies Record<string, { does: ShortcutAction }>

export type GestureKey = keyof typeof GESTURES

/** The same keys, as the help lists them. */
export const QUEUE_SHORTCUTS: readonly KeyShortcut[] = [...shortcutsIn(MOVES), ...shortcutsIn(GESTURES)]

const isAGestureKey = (key: string): key is GestureKey => Object.hasOwn(GESTURES, key)

/**
 * Reads the key pressed as a move or a gesture on « À traiter », whatever its case. It reads no key while the member
 * types or holds a modifier, or in a dialog, a panel or a drop-down open over the page. Those keys belong to the field,
 * the browser, the dialog or the drop-down.
 */
export function queueKeyOf(
  event: Pick<KeyboardEvent, 'key' | 'target' | 'altKey' | 'ctrlKey' | 'metaKey'>,
): QueueKey | undefined {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || overThePage(event.target))
    return undefined
  const key = keyNamed(event.key)
  const move = MOVES[key]
  if (move) return { kind: 'move', step: move.step }
  if (isAGestureKey(key)) return { kind: 'gesture', key }
  return undefined
}

/** Listens once and calls the latest `onKey`, on a key that no one else handled. It shows its keys in the help. */
export function useQueueKeys(onKey: (key: QueueKey) => void) {
  useKeysReadBy(queueKeyOf, onKey)
  useShortcutsShown(QUEUE_SHORTCUTS)
}
