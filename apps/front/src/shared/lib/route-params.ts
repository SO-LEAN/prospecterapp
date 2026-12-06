import { notFound } from '@tanstack/react-router'
import { z } from 'zod'
import { isProblem } from '@/shared/api/problem'

const uuid = z.uuid()

/** A `$…Id` URL segment must be a UUID. Anything else is a 404 before any request. */
export const uuidParams = <Key extends string>(key: Key) => ({
  parse: (params: Record<Key, string>): Record<Key, string> => {
    if (!uuid.safeParse(params[key]).success) {
      throw notFound()
    }
    return params
  },
  stringify: (params: Record<Key, string>): Record<Key, string> => params,
})

/** What the exchange's panel opens on, besides the exchange itself: its report, to mark it done, or its move. */
export const OPENED_ON = ['report', 'move'] as const

/**
 * `?exchange=<id>` on any page opens that exchange's panel over the page, possibly `&on=` its report or its move. A
 * value that is not a UUID, or not one of them, is ignored.
 */
export const openedExchangeSearch = z.object({
  exchange: uuid.optional().catch(undefined),
  on: z.enum(OPENED_ON).optional().catch(undefined),
})

/** `?selected=<id>` on a list names the row the member chose, so that going back or a shared link finds it again. */
export const chosenRowSearch = z.object({
  selected: uuid.optional().catch(undefined),
})

/** A resource that the API does not know, or does not show to me, is a missing page, like a malformed id. */
export const notFoundWhenTheApiSaysSo = (error: unknown): never => {
  if (isProblem(error) && error.status === 404) {
    throw notFound()
  }
  throw error
}
