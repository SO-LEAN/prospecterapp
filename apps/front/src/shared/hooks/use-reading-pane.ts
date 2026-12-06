import { useState } from 'react'
import { useMatchesMedia } from './use-matches-media'

/** A screen wide enough for the preview beside the list, as `BesideTheList` lays them out. */
const A_WIDE_SCREEN = '(min-width: 64rem)'

/** The row the member chose in a list, with the rows that followed and preceded it then. */
export type ChosenRow = { id: string; following?: string; preceding?: string }

type Choice = {
  chosen: ChosenRow | undefined
  choose: (row: ChosenRow) => void
}

/**
 * The row a list's preview shows. On a wide screen the preview reads like a mail client's reading pane: it shows the
 * first row from the first display, until the member chooses another row or closes it. On a narrow screen, where it
 * covers the list, it shows only the row the member previews, even once a row is chosen. Previewing a row chooses it, with the rows around it.
 */
export function useReadingPane<Row extends { id: string }>(rows: readonly Row[], { chosen, choose }: Choice) {
  const wide = useMatchesMedia(A_WIDE_SCREEN)
  const [opened, setOpened] = useState<boolean>()
  const open = opened ?? wide

  return {
    previewed: open ? (rows.find((row) => row.id === chosen?.id) ?? (wide ? rows[0] : undefined)) : undefined,
    preview: (row: Row) => {
      setOpened(true)
      choose(rowsAround(rows, row))
    },
    close: () => setOpened(false),
  }
}

/** A row as chosen, with the rows that follow and precede it in the list. */
function rowsAround(rows: readonly { id: string }[], { id }: { id: string }): ChosenRow {
  const index = rows.findIndex((row) => row.id === id)
  return { id, following: rows[index + 1]?.id, preceding: rows[index - 1]?.id }
}
