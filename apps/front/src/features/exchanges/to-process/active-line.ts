import { useState } from 'react'

/** The line chosen last, by its key, and its rank when it was last seen among the lines present. */
type Chosen = { key: string; rank: number }

const THE_FIRST_LINE = 0

const NOT_PRESENT = -1

/**
 * The rank of the chosen line among the lines present: the first one until a line is chosen. Once the chosen line
 * leaves, the line that takes its place, or the last one when it was the last.
 */
function rankOf(present: readonly string[], chosen: Chosen | null): number {
  if (!chosen) return THE_FIRST_LINE
  const found = present.indexOf(chosen.key)
  return found === NOT_PRESENT ? Math.min(chosen.rank, present.length - 1) : found
}

/**
 * The line the keys act on among the lines present, kept by its key: the first one as the list opens, then the one J
 * or K moved to. It stays the same line when the list, read again, inserts lines above it. Once it leaves, the line
 * that takes its place becomes active.
 */
export function useActiveLine(present: readonly string[]) {
  const [chosen, setChosen] = useState<Chosen | null>(null)
  const current = rankOf(present, chosen)
  const last = present.length - 1
  if (chosen && present[current] === chosen.key && current !== chosen.rank)
    setChosen({ ...chosen, rank: current })

  const chooseAt = (rank: number) => {
    const key = present[rank]
    const alreadyChosen = chosen?.key === key && chosen?.rank === rank
    if (key !== undefined && !alreadyChosen) setChosen({ key, rank })
  }

  return {
    active: present[current],
    move: (step: 1 | -1) => chooseAt(Math.min(Math.max(0, current + step), last)),
    /** Makes the line I point at, or move the focus into, the active one. */
    choose: (key: string) => chooseAt(present.indexOf(key)),
  }
}
