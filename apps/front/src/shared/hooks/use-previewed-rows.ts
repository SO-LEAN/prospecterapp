import type { MouseEvent, Ref } from 'react'
import { useActiveRow } from './use-active-row'
import { type KeyShortcut, type ShortcutAction, shortcutsIn, useShortcutsShown } from './use-shortcuts'

export type Preview<Row> = {
  previewed: string | null
  /** The table returns to this row once it shows, such as the row chosen before the member left the list. */
  landsOn?: string
  onPreview: (row: Row) => void
  /** Following a row's link chooses the row without previewing it, so that going back returns to it. */
  onChoose: (row: Row) => void
  onOpen: (row: Row) => void
  onClose: () => void
}

export type RowGesture = 'note' | 'plan' | 'toDo'

export type OnRowGesture<Row> = (gesture: RowGesture, row: Row) => void

/** They preview the row they reach while the preview is open. */
const MOVES: Record<string, { step: number; does: ShortcutAction }> = {
  ArrowDown: { step: 1, does: 'nextLine' },
  J: { step: 1, does: 'nextLine' },
  ArrowUp: { step: -1, does: 'previousLine' },
  K: { step: -1, does: 'previousLine' },
}

const OPEN = 'Enter'
const CLOSE = 'Escape'

const GESTURES: Record<string, { gesture: RowGesture; does: ShortcutAction }> = {
  L: { gesture: 'note', does: 'note' },
  P: { gesture: 'plan', does: 'plan' },
  A: { gesture: 'toDo', does: 'toDo' },
}

/** The help lists these keys. */
export const PREVIEWED_ROWS_SHORTCUTS: readonly KeyShortcut[] = [
  ...shortcutsIn(MOVES),
  ...shortcutsIn({ [OPEN]: { does: 'previewThenOpen' }, [CLOSE]: { does: 'closePreview' } }),
  ...shortcutsIn(GESTURES),
]

const KEYS = [...Object.keys(MOVES), OPEN, CLOSE, ...Object.keys(GESTURES)]

/** `aria-keyshortcuts` names the keys this way. */
export const PREVIEW_KEYS = PREVIEWED_ROWS_SHORTCUTS.flatMap(({ keys }) => keys).join(' ')

/** A click previews a row the member sees, even partly: the list stays where it is. */
const WHERE_THE_LIST_IS: FocusOptions = { preventScroll: true }

export const isOnAControl = (event: MouseEvent) =>
  event.target instanceof Element && event.target.closest('a, button') !== null

/** It chooses the row first, so that going back returns to it. */
export const isOnALink = (event: MouseEvent) =>
  event.target instanceof Element && event.target.closest('a') !== null

export type Previewing = {
  previewed: boolean
  buttonRef: Ref<HTMLButtonElement>
  onPreview: () => void
}

type Options<Row> = { preview: Preview<Row>; onGesture: OnRowGesture<Row> }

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
  const openTheActive = (row: Row, index: number) => {
    if (preview.previewed === row.id) preview.onOpen(row)
    else previewAt(index)
  }
  const moveTo = (index: number) => {
    if (preview.previewed) previewAt(index)
    else active.holderAt(index)?.focus()
  }
  /** The button takes the focus, so that the keys act from there. */
  const previewAt = (index: number, focus?: FocusOptions) => {
    const row = rows[index]
    if (!row) return
    active.holderAt(index)?.focus(focus)
    preview.onPreview(row)
  }

  return {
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
