import { hashKey, type QueryClient, type QueryKey } from '@tanstack/react-query'

/** The reactions run in the API's worker, a second or so after the gesture (ADR 0101). */
export const AFTER_THE_REACTIONS_MS = 2_500

const toReadAfterTheReactions = new WeakMap<
  QueryClient,
  { queryKeys: Map<string, QueryKey>; timer: number }
>()

/** Successive gestures are read once, after the last gesture's reactions. */
export function readAgainAfterTheReactions(queryClient: QueryClient, ...queryKeys: readonly QueryKey[]) {
  readTheDisplayedOnes(queryClient, queryKeys, { cancelRefetch: false })
  readOnceTheReactionsRan(queryClient, queryKeys)
}

/**
 * At once, a query that is already being read is not read again: its current read is the one awaited. Once the
 * reactions ran, a read still under way started before them, so the query is read anew.
 */
function readTheDisplayedOnes(
  queryClient: QueryClient,
  queryKeys: Iterable<QueryKey>,
  { cancelRefetch }: { cancelRefetch: boolean },
) {
  for (const queryKey of queryKeys) {
    void queryClient.invalidateQueries({ queryKey, refetchType: 'active' }, { cancelRefetch })
  }
}

function readOnceTheReactionsRan(queryClient: QueryClient, queryKeys: readonly QueryKey[]) {
  const awaiting = toReadAfterTheReactions.get(queryClient)
  window.clearTimeout(awaiting?.timer)
  const toRead = awaiting?.queryKeys ?? new Map<string, QueryKey>()
  for (const queryKey of queryKeys) {
    toRead.set(hashKey(queryKey), queryKey)
  }
  const timer = window.setTimeout(() => {
    toReadAfterTheReactions.delete(queryClient)
    readTheDisplayedOnes(queryClient, toRead.values(), { cancelRefetch: true })
  }, AFTER_THE_REACTIONS_MS)
  toReadAfterTheReactions.set(queryClient, { queryKeys: toRead, timer })
}
