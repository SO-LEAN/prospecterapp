import { CHANNELS, type Channel, DIRECTIONS, type Direction } from './queries'

/** The browser remembers it for the member: the server keeps no such preference. */
const STORAGE_KEY = 'prospecter.lastNoted'

/** The channel and the direction of the last exchange the member logged, which the next one proposes. */
export type LastNoted = { channel: Channel; direction: Direction }

/** What the first exchange proposes, the member having just hung up. */
const aCallMade = (): LastNoted => ({ channel: 'call', direction: 'outbound' })

/** The last exchange logged in this browser, else a call made. A value the browser holds but that no longer exists is ignored. */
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

/** The next exchange will propose this channel and this direction. When the browser keeps nothing, it proposes a call made. */
export function rememberNoted({ channel, direction }: LastNoted) {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ channel, direction }))
  } catch {
    // the browser keeps nothing: the next exchange proposes a call made
  }
}
