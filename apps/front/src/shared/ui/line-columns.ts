/**
 * The columns a list's lines share, so that their tiles and their titles line up whatever each line is: an exchange,
 * a to-do or a contact to attach in « À traiter », where a to-do's pill and a contact's figure take an exchange's
 * tile's place.
 *
 * A list marked `data-lines-table` (`LINES_TABLE`) lays its lines out as a table's rows: its columns are set on the
 * whole list, and each line takes them through a subgrid. Every element between the list and a line passes them on
 * (`A_ROW_OF_THE_TABLE`). Elsewhere, each line lays its columns out alone.
 */

/**
 * The table's columns: the tile, when the line happens (`w-24`), what it says, then its gestures. Its lines' container
 * queries read its width, because a subgrid cannot be a container.
 */
export const LINES_TABLE = '@container grid grid-cols-[auto_6rem_minmax(0,1fr)_auto] gap-x-3'

/** An element between the table and its line, which passes the table's columns on to the line. */
export const A_ROW_OF_THE_TABLE =
  'in-data-lines-table:col-span-full in-data-lines-table:grid in-data-lines-table:grid-cols-subgrid'

/** The line itself: its tile, when it happens, its title, then its gestures, which go below when it is too narrow. */
export const LINE_COLUMNS = `@container flex flex-wrap items-start gap-x-3 gap-y-2 px-2 py-2 ${A_ROW_OF_THE_TABLE} in-data-lines-table:@container-normal`

/** When the line happens, or is due: its day, and its hours below. */
export const WHEN_COLUMN = 'w-24 shrink-0'

/** What the line says: it takes the width its neighbours leave, and the gestures' width too once they go below. */
export const TITLE_COLUMN =
  'min-w-0 flex-1 @md:basis-56 in-data-lines-table:col-[3/-1] @md:in-data-lines-table:col-3'

/**
 * The line's gestures, at its end, or below its title on the right when the line is too narrow for both. In a table,
 * they start their column on every line, so that each gesture keeps its place from one line to the next.
 */
export const GESTURES_COLUMN =
  'relative z-10 flex basis-full flex-wrap items-center justify-end gap-2 @md:ml-auto @md:basis-auto in-data-lines-table:col-span-full @md:in-data-lines-table:col-4 @md:in-data-lines-table:ml-0 @md:in-data-lines-table:justify-start'
