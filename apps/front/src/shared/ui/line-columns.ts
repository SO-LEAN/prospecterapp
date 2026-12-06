/**
 * The columns a list's lines share, so that their tiles and their titles line up whatever each line is: an exchange
 * or a to-do in « À traiter ».
 */

/** A to-do's box, or the empty space a line without a box leaves for it. */
export const BOX_COLUMN = 'size-4 shrink-0'

/** The line itself: its tile, when it happens, its title, then its gestures, which go below when it is too narrow. */
export const LINE_COLUMNS = '@container flex flex-wrap items-start gap-x-3 gap-y-2 px-2 py-2'

/** When the line happens, or is due: its day, and its hours below. */
export const WHEN_COLUMN = 'w-24 shrink-0'

/** What the line says: it takes the width its neighbours leave. */
export const TITLE_COLUMN = 'min-w-0 flex-1 @md:basis-56'

/** The line's gestures, at its end, or below its title on the right when the line is too narrow for both. */
export const GESTURES_COLUMN =
  'relative z-10 flex basis-full flex-wrap items-center justify-end gap-2 @md:ml-auto @md:basis-auto'
