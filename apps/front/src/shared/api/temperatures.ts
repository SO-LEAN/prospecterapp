import type { QueryClient } from '@tanstack/react-query'
import { queryKeys } from './keys'
import { readAgainAfterTheReactions } from './reactions'

/**
 * A temperature comes from the follow-up, which the reactions to a held exchange or to an opportunity compute again.
 * So the sheets and the lists that show the organizations' and the contacts' temperatures are read again at once, and
 * again once the reactions ran.
 */
export function readTheTemperaturesAgain(queryClient: QueryClient) {
  readAgainAfterTheReactions(
    queryClient,
    queryKeys.organization,
    queryKeys.organizationList,
    queryKeys.contact,
    queryKeys.contactList,
  )
}
