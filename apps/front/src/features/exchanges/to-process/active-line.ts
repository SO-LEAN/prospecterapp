import { useState } from 'react'

type Kept = { key: string; rank: number }

const THE_FIRST_LINE = 0

const NOT_PRESENT = -1

function rankOf(present: readonly string[], kept: Kept | null): number {
  if (!kept) return THE_FIRST_LINE
  const found = present.indexOf(kept.key)
  return found === NOT_PRESENT ? Math.min(kept.rank, present.length - 1) : found
}

/** Kept by its key, so it stays the same line when the list, read again, inserts lines above it. */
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
    choose: (key: string) => keepAt(present.indexOf(key)),
  }
}
