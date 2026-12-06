import type { MouseEvent, Ref } from 'react'
import { useActiveRow } from './use-active-row'
import { type KeyShortcut, type ShortcutAction, shortcutsIn, useShortcutsShown } from './use-shortcuts'

/**
 * The row the preview shows, and the handlers that preview another row, open the previewed row's card, and close the
 * preview.
 */
export type Preview<Row> = {
  previewed: string | null
  /** The row the table returns to once it shows, such as the row chosen before the member left the list. */
  landsOn?: string
  onPreview: (row: Row) => void
  /** Chooses a row without previewing it, as following one of its links does, so that going back returns to it. */
  onChoose: (row: Row) => void
  onOpen: (row: Row) => void
  onClose: () => void
}

/** What the member does with a row's contact or organization: note an exchange, plan one, or note a to-do. */
export type RowGesture = 'note' | 'plan' | 'toDo'

export type OnRowGesture<Row> = (gesture: RowGesture, row: Row) => void

/** The keys that move from row to row, and preview the row they reach while the preview is open. */
const MOVES: Record<string, { step: number; does: ShortcutAction }> = {
  ArrowDown: { step: 1, does: 'nextLine' },
  J: { step: 1, does: 'nextLine' },
  ArrowUp: { step: -1, does: 'previousLine' },
  K: { step: -1, does: 'previousLine' },
}

const OPEN = 'Enter'
const CLOSE = 'Escape'

/** The keys of the gestures on the active row. */
const GESTURES: Record<string, { gesture: RowGesture; does: ShortcutAction }> = {
  L: { gesture: 'note', does: 'note' },
  P: { gesture: 'plan', does: 'plan' },
  A: { gesture: 'toDo', does: 'toDo' },
}

/** The keys a row's preview button answers to, as the help lists them: the moves, opening, closing the preview. */
export const PREVIEWED_ROWS_SHORTCUTS: readonly KeyShortcut[] = [
  ...shortcutsIn(MOVES),
  ...shortcutsIn({ [OPEN]: { does: 'previewThenOpen' }, [CLOSE]: { does: 'closePreview' } }),
  ...shortcutsIn(GESTURES),
]

/** The keys the table reads. */
const KEYS = [...Object.keys(MOVES), OPEN, CLOSE, ...Object.keys(GESTURES)]

/** The same keys, as `aria-keyshortcuts` names them. */
export const PREVIEW_KEYS = PREVIEWED_ROWS_SHORTCUTS.flatMap(({ keys }) => keys).join(' ')

/**
 * A click previews a row the member sees, even partly: the list stays where it is. A key brings the row it moves to
 * into view instead.
 */
const WHERE_THE_LIST_IS: FocusOptions = { preventScroll: true }

/** A click on a link or a button of a row does what that control does, and opens no preview. */
export const isOnAControl = (event: MouseEvent) =>
  event.target instanceof Element && event.target.closest('a, button') !== null

/** A click on a link of a row leaves the list: it chooses the row first, so that going back returns to it. */
export const isOnALink = (event: MouseEvent) =>
  event.target instanceof Element && event.target.closest('a') !== null

/** How a row previews its contact or organization: from a click on it, or from its button, which answers the keys. */
export type Previewing = {
  previewed: boolean
  buttonRef: Ref<HTMLButtonElement>
  onPreview: () => void
}

type Options<Row> = { preview: Preview<Row>; onGesture: OnRowGesture<Row> }

/**
 * A table whose rows open their preview. One row is active, the one the preview shows once it shows one. The keys
 * move the active row, and the open preview follows it. Enter previews the active row, then opens its card. Escape
 * closes the preview. L, P and A start their gesture on the active row. The first row takes the focus once the table
 * opens, and the row it returns to once it shows.
 */
export function usePreviewedRows<Row extends { id: string }>(
  rows: readonly Row[],
  { preview, onGesture }: Options<Row>,
) {
  useShortcutsShown(PREVIEWED_ROWS_SHORTCUTS)
  const active = useActiveRow<HTMLButtonElement>(rows.length, {
    keys: KEYS,
    focusesTheFirstRow: true,
    follows: rows.findIndex((row) => row.id === preview.previewed),
    landsOn: rows.findIndex((row) => row.id === preview.landsOn),
    onKey: (key, index) => {
      const move = MOVES[key]
      const gesture = GESTURES[key]
      const row = rows[index]
      if (move) moveTo(index + move.step)
      else if (key === OPEN && row) openTheActive(row, index)
      else if (key === CLOSE) preview.onClose()
      else if (gesture && row) onGesture(gesture.gesture, row)
    },
  })
  /** Previews the active row, or opens its card once the preview shows it. */
  const openTheActive = (row: Row, index: number) => {
    if (preview.previewed === row.id) preview.onOpen(row)
    else previewAt(index)
  }
  /** Activates another row, which the preview shows while it is open. */
  const moveTo = (index: number) => {
    if (preview.previewed) previewAt(index)
    else active.holderAt(index)?.focus()
  }
  /**
   * Previews a row, whose button takes the focus, so that the keys act from there. The browser scrolls the button
   * into view, unless the focus options prevent it.
   */
  const previewAt = (index: number, focus?: FocusOptions) => {
    const row = rows[index]
    if (!row) return
    active.holderAt(index)?.focus(focus)
    preview.onPreview(row)
  }

  return {
    /** What a row needs: whether it is active, how it activates, and how it previews. */
    rowAt: (index: number) => ({
      active: index === active.active,
      onActivate: () => active.activate(index),
      onPointerEnter: () => active.pointAt(index),
      onChoose: () => {
        const row = rows[index]
        if (row) preview.onChoose(row)
      },
      previewing: {
        previewed: preview.previewed === rows[index]?.id,
        buttonRef: active.holds(index),
        onPreview: () => previewAt(index, WHERE_THE_LIST_IS),
      },
    }),
  }
}
