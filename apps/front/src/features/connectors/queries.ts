import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type Connections = components['schemas']['ConnectionsResource']
export type Connection = components['schemas']['ConnectionResource']
export type GoogleClient = components['schemas']['GoogleClientResource']

export const connectionsQuery = () => api.queryOptions('get', '/api/me/connections')

/**
 * A provider out of reach answers only after its timeout, so the check never retries. The connections keep its answer,
 * so the check is never cached.
 */
export const checkedConnectionsQuery = () => ({
  ...api.queryOptions('post', '/api/me/connections/checks'),
  staleTime: 0,
  gcTime: 0,
  retry: false,
})

export const googleConnectionOf = (connections: Connections): Connection | undefined =>
  connections.connections.find((connection) => connection.provider === 'google')

export const isAnyToReconnect = (connections: Connections) =>
  connections.connections.some((connection) => connection.state === 'toReconnect')

export const googleClientQuery = () => api.queryOptions('get', '/api/me/organization/clients/google')

export const isTheGoogleClientConfigurable = (connections: Connections) =>
  connections._links.googleClient !== undefined
