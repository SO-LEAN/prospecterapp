import { useState } from 'react'
import { useMatchesMedia } from './use-matches-media'

/** A screen wide enough for the preview beside the list, as `BesideTheList` lays them out. */
const A_WIDE_SCREEN = '(min-width: 64rem)'

/** The member closed the preview. */
const CLOSED = null

/**
 * The row a list's preview shows. On a wide screen the preview reads like a mail client's reading pane: it shows the
 * first row from the first display, until the member chooses another row or closes it. On a narrow screen, where it
 * covers the list, it shows only the row the member chooses.
 */
export function useReadingPane<Row extends { id: string }>(rows: readonly Row[]) {
  const wide = useMatchesMedia(A_WIDE_SCREEN)
  const [chosen, choose] = useState<string | typeof CLOSED>()

  return {
    previewed:
      chosen === CLOSED ? undefined : (rows.find((row) => row.id === chosen) ?? (wide ? rows[0] : undefined)),
    preview: (row: Row) => choose(row.id),
    close: () => choose(CLOSED),
  }
}
