import type { QueryClient } from '@tanstack/react-query'
import { queryKeys } from './keys'
import { readAgainAfterTheReactions } from './reactions'

/** The gesture's reactions redact an erased contact's exchanges (ADR 0079). */
export function readTheExchangesAgain(queryClient: QueryClient) {
  readAgainAfterTheReactions(
    queryClient,
    queryKeys.organizationTimelines,
    queryKeys.organizationUpcomingExchanges,
    queryKeys.exchangesToRedact,
    queryKeys.exchange,
    queryKeys.myCalendar,
    queryKeys.myDay,
    queryKeys.exchangesToProcess,
  )
}
