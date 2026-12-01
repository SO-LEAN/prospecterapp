import { useEffect } from 'react'
import { z } from 'zod'

/** The tab remembers them: each tab signs in alone, and the server keeps no such history. */
const STORAGE_KEY = 'prospecter.recentlyViewed'

/** As many cards as the palette offers before the pages. */
const RECENT_CARDS = 5

/** A card the tab viewed: only what finds it again. Its name is read from its card's query, never kept here. */
const cardViewed = z.object({ kind: z.enum(['organization', 'person']), id: z.string() })

export type CardViewed = z.infer<typeof cardViewed>

/** The card comes first among the cards viewed. */
export function rememberTheCard(card: CardViewed) {
  const others = theCardsViewed().filter(({ id }) => id !== card.id)
  try {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify([card, ...others].slice(0, RECENT_CARDS)))
  } catch {
    // the browser keeps nothing: the palette offers no card viewed
  }
}

/** The card the page shows comes first among the cards viewed. */
export function useRememberTheCard({ kind, id }: CardViewed) {
  useEffect(() => rememberTheCard({ kind, id }), [kind, id])
}

/** The cards this tab viewed, the latest first. What the tab holds that is no card is left out. */
export function theCardsViewed(): CardViewed[] {
  try {
    const held = z.array(z.unknown()).parse(JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? '[]'))
    return held.flatMap((one) => cardViewed.safeParse(one).data ?? [])
  } catch {
    return []
  }
}

/** The tab forgets the cards it viewed, as when its member signs out. */
export function forgetTheCardsViewed() {
  sessionStorage.removeItem(STORAGE_KEY)
}
