import { useEffect, useState } from 'react'
import { useMatchesMedia } from './use-matches-media'

/** A screen wide enough for the preview beside the list, as `BesideTheList` lays them out. */
const A_WIDE_SCREEN = '(min-width: 64rem)'

/** The row the member chose in a list, with the rows that followed and preceded it then. */
export type ChosenRow = { id: string; following?: string; preceding?: string }

type Choice = {
  chosen: ChosenRow | undefined
  choose: (row: ChosenRow) => void
  /** Whether the list holds all its rows, or no more of them can be read. */
  complete: boolean
}

/**
 * The row a list's preview shows. On a wide screen the preview reads like a mail client's reading pane: it shows the
 * first row from the first display, until the member chooses another row or closes it. On a narrow screen, where it
 * covers the list, it shows only the row the member previews, even once a row is chosen. Previewing a row chooses
 * it, with the rows around it.
 */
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
    /** Chooses a row without previewing it, as following one of its links does. */
    choose: (row: Row) => choose(rowsAround(rows, row)),
    close: () => setOpened(false),
  }
}

/**
 * The row a list returns to once it opens, such as after going back to it: the row chosen then, which it seeks
 * through its slices. It lands once, then seeks no more. It chooses the row it lands on, with the rows around it now.
 */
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

/** A row as chosen, with the rows that follow and precede it in the list. */
function rowsAround(rows: readonly { id: string }[], { id }: { id: string }): ChosenRow {
  const index = rows.findIndex((row) => row.id === id)
  return { id, following: rows[index + 1]?.id, preceding: rows[index - 1]?.id }
}

/** The list returns to no row. */
const NOWHERE = null

/**
 * The row a list returns to: the chosen row once it holds it. Once the chosen row left the list, it returns to the row
 * that followed it, or else, once the list holds all its rows, to the row that preceded it. It returns to no row once it
 * holds all its rows and none of these three. Until then, the row is unknown.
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
