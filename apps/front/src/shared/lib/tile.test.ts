import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import { TILES, tileOf } from './tile'

/** Read from the disk, from the front's root where Vitest runs: Vitest empties a stylesheet it imports. */
const styles = readFileSync('src/app/styles.css', 'utf8')

const MANY_IDS = Array.from(
  { length: 200 },
  (_, index) => `01a231c3-c320-7f30-9dfd-${String(index).padStart(12, '0')}`,
)

describe('tileOf', () => {
  it('gives an id the same tile each time', () => {
    expect(tileOf('01a231c3-c320-7f30-9dfd-315e77bcfae8')).toBe(
      tileOf('01a231c3-c320-7f30-9dfd-315e77bcfae8'),
    )
  })

  it('spreads the ids over every tile', () => {
    expect(new Set(MANY_IDS.map(tileOf))).toEqual(new Set(TILES))
  })

  it('spreads the ids evenly, none of the tiles taking twice its share', () => {
    const counts = TILES.map((tile) => MANY_IDS.filter((id) => tileOf(id) === tile).length)

    expect(Math.max(...counts)).toBeLessThan((2 * MANY_IDS.length) / TILES.length)
  })

  it.each(TILES)('paints %s with the tile and its ink that the stylesheet declares', (tile) => {
    const number = /bg-tile-(\d+) text-tile-\1-foreground/.exec(tile)?.[1]

    expect(styles).toContain(`--color-tile-${number}: var(--tile-${number});`)
    expect(styles).toContain(`--color-tile-${number}-foreground: var(--tile-${number}-foreground);`)
  })

  it('offers as many tiles as the stylesheet declares', () => {
    expect(TILES).toHaveLength(styles.match(/--color-tile-\d+:/g)?.length ?? 0)
  })
})
