import { CHANNELS, type Channel, DIRECTIONS, type Direction } from './queries'

/** The browser remembers it for the member: the server keeps no such preference. */
const STORAGE_KEY = 'prospecter.lastNoted'

export type LastNoted = { channel: Channel; direction: Direction }

/** The member has just hung up. */
const aCallMade = (): LastNoted => ({ channel: 'call', direction: 'outbound' })

export function lastNoted(): LastNoted {
  try {
    const written: Partial<LastNoted> = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}')
    const channel = CHANNELS.find((known) => known === written.channel)
    const direction = DIRECTIONS.find((known) => known === written.direction)
    return channel && direction ? { channel, direction } : aCallMade()
  } catch {
    return aCallMade()
  }
}

export function rememberNoted({ channel, direction }: LastNoted) {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ channel, direction }))
  } catch {
    // The browser keeps nothing, so the next exchange proposes a call made.
  }
}
