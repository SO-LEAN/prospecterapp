import {
  inADialog,
  isTyping,
  type KeyShortcut,
  useKeysReadBy,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'

export type QueueKey = { kind: 'move'; step: 1 | -1 } | { kind: 'gesture'; key: GestureKey }

/** The keys that move from line to line. */
const MOVES: Record<string, 1 | -1> = { j: 1, k: -1 }

/**
 * The keys of the gestures on the active line: F done, M missed, D move for an exchange, E done and R postpone for a
 * to-do. Each line's button names its key with `aria-keyshortcuts`.
 */
const GESTURE_KEYS = ['F', 'M', 'D', 'E', 'R'] as const

export type GestureKey = (typeof GESTURE_KEYS)[number]

/** The same keys, as the help lists them. */
export const QUEUE_SHORTCUTS: readonly KeyShortcut[] = [
  { keys: ['J'], does: 'nextLine' },
  { keys: ['K'], does: 'previousLine' },
  { keys: ['F'], does: 'exchangeDone' },
  { keys: ['M'], does: 'missed' },
  { keys: ['D'], does: 'move' },
  { keys: ['E'], does: 'toDoDone' },
  { keys: ['R'], does: 'postpone' },
]

const isAGestureKey = (key: string): key is GestureKey => (GESTURE_KEYS as readonly string[]).includes(key)

/**
 * Reads the key pressed as a move or a gesture on « À traiter », whatever its case. It reads no key while the member
 * types or holds a modifier, or in a dialog or a panel open over the page. Those keys belong to the field, the browser
 * or the dialog.
 */
export function queueKeyOf(
  event: Pick<KeyboardEvent, 'key' | 'target' | 'altKey' | 'ctrlKey' | 'metaKey'>,
): QueueKey | undefined {
  if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || inADialog(event.target))
    return undefined
  const step = MOVES[event.key.toLowerCase()]
  if (step) return { kind: 'move', step }
  const key = event.key.toUpperCase()
  if (isAGestureKey(key)) return { kind: 'gesture', key }
  return undefined
}

/** Listens once and calls the latest `onKey`, on a key that no one else handled. It shows its keys in the help. */
export function useQueueKeys(onKey: (key: QueueKey) => void) {
  useKeysReadBy(queueKeyOf, onKey)
  useShortcutsShown(QUEUE_SHORTCUTS)
}
