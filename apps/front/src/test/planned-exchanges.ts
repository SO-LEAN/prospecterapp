import type { QueryClient } from '@tanstack/react-query'
import { busyQueriesOn } from '@/shared/api/busy'
import type { components } from '@/shared/api/schema'

type PlannedExchange = components['schemas']['PlannedExchangesResource']['items'][number]

const ADA = '0190a1c0-0000-7000-8000-000000000001'

/** A meeting I planned with Ada Lovelace. */
export const aPlannedMeeting = (occurredAt: string, durationInMinutes = 30): PlannedExchange => ({
  exchange: {
    id: '0190a1c0-0000-7000-8000-000000000010',
    channel: 'meeting',
    direction: 'outbound',
    canceller: null,
    occurredAt,
    status: 'planned',
    durationInMinutes,
    text: null,
    textFlagged: false,
    textToRedact: false,
    toRedact: false,
    organizationIds: [],
    attachmentCount: 0,
    contactToAttach: false,
    bookedByLink: false,
    createdByAnAI: false,
    _links: { self: { href: '/api/exchanges/0190a1c0-0000-7000-8000-000000000010', method: 'GET' } },
  },
  interlocutor: { kind: 'person', id: ADA, name: 'Ada Lovelace', presence: 'present' },
})

/** Puts the exchanges I planned on a day in the cache, as the API would answer them, each in its first window. */
export function plannedOn(queryClient: QueryClient, day: string, exchanges: PlannedExchange[] = []) {
  busyQueriesOn(day).forEach((query, window) => {
    queryClient.setQueryData(query.queryKey, { items: window === 0 ? exchanges : [] })
  })
}
