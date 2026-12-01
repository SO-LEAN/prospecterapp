/** The tiles of `app/styles.css`, each with its ink, written whole so that Tailwind generates them. */
export const TILES = [
  'bg-tile-1 text-tile-1-foreground',
  'bg-tile-2 text-tile-2-foreground',
  'bg-tile-3 text-tile-3-foreground',
  'bg-tile-4 text-tile-4-foreground',
  'bg-tile-5 text-tile-5-foreground',
  'bg-tile-6 text-tile-6-foreground',
  'bg-tile-7 text-tile-7-foreground',
  'bg-tile-8 text-tile-8-foreground',
  'bg-tile-9 text-tile-9-foreground',
  'bg-tile-10 text-tile-10-foreground',
] as const

export type Tile = (typeof TILES)[number]

const FNV_OFFSET_BASIS = 0x811c9dc5
const FNV_PRIME = 0x01000193

/**
 * The tile of an organization or a contact, from a hash of their id: it never changes, even when they are renamed.
 * The hash is FNV-1a on 32 bits, which spreads ids that differ by one character.
 */
export function tileOf(id: string): Tile {
  return TILES[hashOf(id) % TILES.length] as Tile
}

function hashOf(text: string) {
  let hash = FNV_OFFSET_BASIS
  for (let at = 0; at < text.length; at++) {
    hash = Math.imul(hash ^ text.charCodeAt(at), FNV_PRIME)
  }
  return hash >>> 0
}
