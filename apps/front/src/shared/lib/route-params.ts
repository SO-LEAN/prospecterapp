import { notFound } from '@tanstack/react-router'
import { z } from 'zod'
import { isProblem } from '@/shared/api/problem'

const uuid = z.uuid()

/** Any other value is a 404 before any request. */
export const uuidParams = <Key extends string>(key: Key) => ({
  parse: (params: Record<Key, string>): Record<Key, string> => {
    if (!uuid.safeParse(params[key]).success) {
      throw notFound()
    }
    return params
  },
  stringify: (params: Record<Key, string>): Record<Key, string> => params,
})

export const OPENED_ON = ['report', 'move'] as const

/** A value that is not a UUID, or not one of `OPENED_ON`, is ignored. */
export const openedExchangeSearch = z.object({
  exchange: uuid.optional().catch(undefined),
  on: z.enum(OPENED_ON).optional().catch(undefined),
})

/** The address names the chosen row, so that going back or a shared link finds it again. */
export const chosenRowSearch = z.object({
  selected: uuid.optional().catch(undefined),
})

/** A resource the API does not show is a missing page, as a malformed id is. */
export const notFoundWhenTheApiSaysSo = (error: unknown): never => {
  if (isProblem(error) && error.status === 404) {
    throw notFound()
  }
  throw error
}
