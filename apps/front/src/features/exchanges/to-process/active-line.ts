import { useState } from 'react'

/** The active line, by its key, and its rank when it was last seen among the lines present. */
type Kept = { key: string; rank: number }

const THE_FIRST_LINE = 0

const NOT_PRESENT = -1

/**
 * The rank of the kept line among the lines present: the first one until a line is kept. Once the kept line leaves,
 * the line that takes its place, or the last one when it was the last.
 */
function rankOf(present: readonly string[], kept: Kept | null): number {
  if (!kept) return THE_FIRST_LINE
  const found = present.indexOf(kept.key)
  return found === NOT_PRESENT ? Math.min(kept.rank, present.length - 1) : found
}

/**
 * The line the keys act on among the lines present, kept by its key: the first one as the list opens, then the line
 * I designate last (`choose`) or J and K move to (`move`). It stays the same line when the list, read again, inserts
 * lines above it. Once it leaves, the line that takes its place becomes active, kept by its key in turn.
 */
export function useActiveLine(present: readonly string[]) {
  const [kept, setKept] = useState<Kept | null>(null)
  const current = rankOf(present, kept)
  const active = present[current]
  if (active !== undefined && (kept?.key !== active || kept.rank !== current))
    setKept({ key: active, rank: current })

  const keepAt = (rank: number) => {
    const key = present[rank]
    if (key !== undefined) setKept({ key, rank })
  }

  return {
    active,
    move: (step: 1 | -1) => keepAt(Math.min(Math.max(0, current + step), present.length - 1)),
    /** Makes the line I point at, press or move the focus into the active one. */
    choose: (key: string) => keepAt(present.indexOf(key)),
  }
}
