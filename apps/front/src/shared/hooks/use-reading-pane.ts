import { useEffect, useState } from 'react'
import { A_WIDE_SCREEN, useMatchesMedia } from './use-matches-media'

export type ChosenRow = { id: string; following?: string; preceding?: string }

type Choice = {
  chosen: ChosenRow | undefined
  choose: (row: ChosenRow) => void
  /** True when the list holds all its rows, or can read no more of them. */
  complete: boolean
}

/** `docs/architecture/front.md` describes the reading pane. */
export function useReadingPane<Row extends { id: string }>(
  rows: readonly Row[],
  { chosen, choose, complete }: Choice,
) {
  const wide = useMatchesMedia(A_WIDE_SCREEN)
  const [opened, setOpened] = useState<boolean>()
  const open = opened ?? wide
  const { landsOn, seeks } = useReturnToTheChosenRow(rows, { chosen, choose, complete })

  return {
    landsOn,
    seeks,
    previewed: open ? (rows.find((row) => row.id === chosen?.id) ?? (wide ? rows[0] : undefined)) : undefined,
    preview: (row: Row) => {
      setOpened(true)
      choose(rowsAround(rows, row))
    },
    /** Following a row's link chooses the row without previewing it. */
    choose: (row: Row) => choose(rowsAround(rows, row)),
    close: () => setOpened(false),
  }
}

/** It lands once, then seeks no more. */
function useReturnToTheChosenRow(rows: readonly { id: string }[], { chosen, choose, complete }: Choice) {
  const [sought, setSought] = useState(chosen)
  const [landsOn, setLandsOn] = useState<string>()
  const returnsTo = sought === undefined ? NOWHERE : rowToReturnTo(rows, sought, complete)

  useEffect(() => {
    if (returnsTo === undefined) return
    setSought(undefined)
    if (returnsTo === NOWHERE) return
    setLandsOn(returnsTo)
    choose(rowsAround(rows, { id: returnsTo }))
  }, [returnsTo, rows, choose])

  return { landsOn, seeks: returnsTo === undefined }
}

function rowsAround(rows: readonly { id: string }[], { id }: { id: string }): ChosenRow {
  const index = rows.findIndex((row) => row.id === id)
  return { id, following: rows[index + 1]?.id, preceding: rows[index - 1]?.id }
}

const NOWHERE = null

/**
 * Once the chosen row left the list, it returns to the row that followed it, or else, once the list holds all its
 * rows, to the row that preceded it. Until then, the row is unknown.
 */
function rowToReturnTo(
  rows: readonly { id: string }[],
  { id, following, preceding }: ChosenRow,
  complete: boolean,
): string | typeof NOWHERE | undefined {
  const holds = (sought: string | undefined) => rows.some((row) => row.id === sought)
  if (holds(id)) return id
  if (holds(following)) return following
  if (!complete) return undefined
  return holds(preceding) ? preceding : NOWHERE
}
