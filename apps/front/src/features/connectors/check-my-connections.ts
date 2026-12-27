import type { QueryClient } from '@tanstack/react-query'
import { isProblem } from '@/shared/api/problem'
import { checkedConnectionsQuery, connectionsQuery } from './queries'

export type ConnectionsCheck = 'checked' | 'googleUnreachable' | 'notOffered'

const isGoogleUnreachable = (failure: unknown) => isProblem(failure) && failure.reason === 'googleUnreachable'

/**
 * While Google does not answer, my connections stay as last seen, so I can still disconnect them (ADR 0120).
 */
export async function checkMyConnections(queryClient: QueryClient): Promise<ConnectionsCheck> {
  const lastSeen = await queryClient.ensureQueryData(connectionsQuery())
  if (!lastSeen._links.check) return 'notOffered'

  try {
    const checked = await queryClient.fetchQuery(checkedConnectionsQuery())
    queryClient.setQueryData(connectionsQuery().queryKey, checked)
    return 'checked'
  } catch (failure) {
    if (!isGoogleUnreachable(failure)) throw failure
    return 'googleUnreachable'
  }
}
