import { useEffect } from 'react'
import { z } from 'zod'

/** The tab remembers them: each tab signs in alone, and the server keeps no such history. */
const STORAGE_KEY = 'prospecter.recentlyViewed'

const RECENT_CARDS = 5

/** Its name is read from its card's query, never kept here. */
const cardViewed = z.object({ kind: z.enum(['organization', 'person']), id: z.string() })

export type CardViewed = z.infer<typeof cardViewed>

export function rememberTheCard(card: CardViewed) {
  const others = theCardsViewed().filter(({ id }) => id !== card.id)
  try {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify([card, ...others].slice(0, RECENT_CARDS)))
  } catch {
    // the browser keeps nothing: the palette offers no card viewed
  }
}

export function useRememberTheCard({ kind, id }: CardViewed) {
  useEffect(() => rememberTheCard({ kind, id }), [kind, id])
}

export function theCardsViewed(): CardViewed[] {
  try {
    const held = z.array(z.unknown()).parse(JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? '[]'))
    return held.flatMap((one) => cardViewed.safeParse(one).data ?? [])
  } catch {
    return []
  }
}

export function forgetTheCardsViewed() {
  sessionStorage.removeItem(STORAGE_KEY)
}
