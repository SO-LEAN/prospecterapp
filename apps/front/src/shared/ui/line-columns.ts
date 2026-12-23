/**
 * A list marked `data-lines-table` (`LINES_TABLE`) lays its lines out as a table's rows through a subgrid. Every
 * element between the list and a line passes the columns on (`A_ROW_OF_THE_TABLE`). Elsewhere, each line lays its
 * columns out alone.
 *
 * In a table, the text and the gestures stay side by side when the list is 53rem wide or more: the tile, the moment,
 * the four gesture columns of `GestureColumns` and their gaps, with the text's legible 14rem (`@md:basis-56`). On a
 * narrower list, every line's gestures go below its text.
 */

/** Its lines' container queries read its width, because a subgrid cannot be a container. */
export const LINES_TABLE =
  '@container grid grid-cols-[auto_calc(var(--spacing)*24)_minmax(0,1fr)_auto] gap-x-3'

export const A_ROW_OF_THE_TABLE =
  'in-data-lines-table:col-span-full in-data-lines-table:grid in-data-lines-table:grid-cols-subgrid'

export const LINE_COLUMNS = `@container flex flex-wrap items-start gap-x-3 gap-y-2 px-2 py-2 ${A_ROW_OF_THE_TABLE} in-data-lines-table:@container-normal`

export const WHEN_COLUMN = 'w-24 shrink-0'

export const TITLE_COLUMN =
  'min-w-0 flex-1 @md:basis-56 in-data-lines-table:col-[3/-1] @min-[53rem]:in-data-lines-table:col-3'

/** In a table, they start their column on every line, so that each gesture keeps its place from one line to the next. */
export const GESTURES_COLUMN =
  'relative z-10 flex basis-full flex-wrap items-center justify-end gap-2 @md:ml-auto @md:basis-auto in-data-lines-table:col-span-full @min-[53rem]:in-data-lines-table:col-4 @min-[53rem]:in-data-lines-table:ml-0 @min-[53rem]:in-data-lines-table:justify-start'
