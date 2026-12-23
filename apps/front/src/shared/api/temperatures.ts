import type { QueryClient } from '@tanstack/react-query'
import { queryKeys } from './keys'
import { readAgainAfterTheReactions } from './reactions'

/** The reactions to a held exchange or to an opportunity compute the temperatures again. */
export function readTheTemperaturesAgain(queryClient: QueryClient) {
  readAgainAfterTheReactions(
    queryClient,
    queryKeys.organization,
    queryKeys.organizationList,
    queryKeys.contact,
    queryKeys.contactList,
  )
}
