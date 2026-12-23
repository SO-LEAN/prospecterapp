import { useQuery } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { readerTimeZone } from '@/shared/lib/time-zone'

export type WhoToFollowUp = components['schemas']['WhoToFollowUpResource']
export type OrganizationToFollowUp = WhoToFollowUp['items'][number]

/**
 * The missed calls first, then those left quiet for the longest. An action or an exchange logged elsewhere recomputes
 * the organization's follow-up in a reaction, after the request has answered. So the list is read again each time it
 * shows.
 */
export const whoToFollowUpQuery = () =>
  api.queryOptions(
    'get',
    '/api/me/organizations-to-follow-up',
    { params: { query: { timeZone: readerTimeZone() } } },
    { staleTime: 0 },
  )

export function useIdsToFollowUp(): ReadonlySet<string> {
  const { data } = useQuery({ ...whoToFollowUpQuery(), retry: false })

  return new Set(data?.items.map((organization) => organization.id))
}
