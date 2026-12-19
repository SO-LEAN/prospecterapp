import type { QueryClient, QueryKey } from '@tanstack/react-query'
import { vi } from 'vitest'
import { AFTER_THE_REACTIONS_MS } from '@/shared/api/reactions'

const AN_ORGANIZATION_SHEET: QueryKey = [
  'get',
  '/api/organizations/{id}',
  { params: { path: { id: '0190a1c0-0000-7000-8000-0000000000a1' } } },
]
const A_CONTACT_SHEET: QueryKey = [
  'get',
  '/api/contacts/{id}',
  { params: { path: { id: '0190a1c0-0000-7000-8000-0000000000a2' } } },
]

/**
 * Puts an organization's sheet and a contact's sheet in the cache, as read before a gesture. The gesture's reactions
 * compute their temperatures a moment later. Tells whether the gesture has both sheets read again once those reactions
 * may have run.
 */
export function theTemperaturesInTheCacheOf(queryClient: QueryClient) {
  const readBeforeTheReactions = () => {
    queryClient.setQueryData(AN_ORGANIZATION_SHEET, { temperature: 'none' })
    queryClient.setQueryData(A_CONTACT_SHEET, { temperature: 'none' })
  }
  readBeforeTheReactions()

  return {
    async areReadAgainAfterTheReactions() {
      readBeforeTheReactions()
      await vi.advanceTimersByTimeAsync(AFTER_THE_REACTIONS_MS)
      return [AN_ORGANIZATION_SHEET, A_CONTACT_SHEET].every(
        (sheet) => queryClient.getQueryState(sheet)?.isInvalidated === true,
      )
    },
  }
}
