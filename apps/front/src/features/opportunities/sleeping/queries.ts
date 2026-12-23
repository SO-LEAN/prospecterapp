import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { readerTimeZone } from '@/shared/lib/time-zone'

export type SleepingOpportunities = components['schemas']['SleepingOpportunitiesResource']

/** A move or an exchange logged elsewhere wakes one up, so the list is read again each time it shows. */
export const sleepingOpportunitiesQuery = () =>
  api.queryOptions(
    'get',
    '/api/me/sleeping-opportunities',
    { params: { query: { timeZone: readerTimeZone() } } },
    { staleTime: 0 },
  )
