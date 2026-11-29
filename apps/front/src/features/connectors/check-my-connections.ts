import type { QueryClient } from '@tanstack/react-query'
import { isProblem } from '@/shared/api/problem'
import { checkedConnectionsQuery, connectionsQuery } from './queries'

/**
 * What checking my connections can tell. When Google is out of reach, they stay as last seen. When my connections do not
 * offer the check, they stay as last seen too.
 */
export type ConnectionsCheck = 'checked' | 'googleUnreachable' | 'notOffered'

const isGoogleUnreachable = (failure: unknown) => isProblem(failure) && failure.reason === 'googleUnreachable'

/**
 * Asks each provider whether it still grants my connection's access when the connectors page opens, while my
 * connections carry `check`. So it reads them first, from the cache when the app's banner already read them. Then it
 * keeps the providers' answers as the state that the banner reads (ADR 0120). While Google does not answer, my
 * connections are read as last seen. So the section still shows them and lets me disconnect.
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
