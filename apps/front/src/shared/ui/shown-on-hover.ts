/**
 * Hidden until its line (`group/line`) is hovered or holds the keyboard focus. A touch screen, which cannot hover,
 * always shows it: a record's feed shows a line's gestures this way.
 */
export const SHOWN_ON_HOVER =
  'opacity-0 transition-opacity group-focus-within/line:opacity-100 group-hover/line:opacity-100 pointer-coarse:opacity-100'
