import { useQueryClient } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import { useCommand } from '@/shared/api/commands'
import { checkedConnectionsQuery, connectionsQuery, type GoogleClient, googleClientQuery } from './queries'

export function useConnectGoogle(
  goTo: (address: string) => void = (address) => window.location.assign(address),
) {
  return useCommand('connectGoogle', {
    onSuccess: ({ address }) => goTo(address),
  })
}

export function useImportGmail(
  goTo: (address: string) => void = (address) => window.location.assign(address),
) {
  return useCommand('importGmail', {
    onSuccess: ({ address }) => goTo(address),
  })
}

export function useStopGmailImport() {
  const queryClient = useQueryClient()

  return useCommand('stopGmailImport', {
    onSuccess: (connections) => queryClient.setQueryData(connectionsQuery().queryKey, connections),
  })
}

export function useGiveGoogleItsAnswer() {
  const queryClient = useQueryClient()

  return api.useMutation('post', '/api/me/connections/google', {
    meta: { silentClientErrors: true },
    onSuccess: (connections) => queryClient.setQueryData(connectionsQuery().queryKey, connections),
  })
}

export function useRetryFailedPushes() {
  const queryClient = useQueryClient()

  return useCommand('retryFailedPushes', {
    onSuccess: (connections) => queryClient.setQueryData(connectionsQuery().queryKey, connections),
  })
}

export function useDisconnectGoogle() {
  const queryClient = useQueryClient()

  return useCommand('disconnectGoogle', {
    onSuccess: (connections) => queryClient.setQueryData(connectionsQuery().queryKey, connections),
  })
}

/**
 * Members connected through the former client must reconnect (ADR 0125), so their connections are read again.
 */
function useKeepTheGoogleClient() {
  const queryClient = useQueryClient()

  return (client: GoogleClient) => {
    queryClient.setQueryData(googleClientQuery().queryKey, client)
    void queryClient.invalidateQueries({ queryKey: connectionsQuery().queryKey })
    void queryClient.invalidateQueries({ queryKey: checkedConnectionsQuery().queryKey })
  }
}

export function useConfigureGoogleClient() {
  const keep = useKeepTheGoogleClient()

  return useCommand('configureGoogleClient', { onSuccess: keep })
}

export function useRemoveGoogleClient() {
  const keep = useKeepTheGoogleClient()

  return useCommand('removeGoogleClient', { onSuccess: keep })
}

export function useConfigureGmailNotifications() {
  const keep = useKeepTheGoogleClient()

  return useCommand('configureGmailNotifications', {
    onSuccess: keep,
  })
}

export function useRemoveGmailNotifications() {
  const keep = useKeepTheGoogleClient()

  return useCommand('removeGmailNotifications', {
    onSuccess: keep,
  })
}
