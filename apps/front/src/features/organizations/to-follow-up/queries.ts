import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { readerTimeZone } from '@/shared/lib/time-zone'

export type WhoToFollowUp = components['schemas']['WhoToFollowUpResource']
export type OrganizationToFollowUp = WhoToFollowUp['items'][number]

/**
 * The organizations of my account to follow up: the missed calls first, then those left quiet for the longest. The
 * core decides who they are; the screen only shows them. An action or an exchange noted elsewhere recomputes the
 * organization's follow-up in a reaction, after the request that noted it has answered. So the list is read again each
 * time it shows.
 */
export const whoToFollowUpQuery = () =>
  api.queryOptions(
    'get',
    '/api/me/organizations-to-follow-up',
    { params: { query: { timeZone: readerTimeZone() } } },
    { staleTime: 0 },
  )
