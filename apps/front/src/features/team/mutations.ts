import { useQueryClient } from '@tanstack/react-query'
import { useCommand } from '@/shared/api/commands'
import { myTeamQuery } from './queries'

/** Invites a member into my account. The API answers my team with them, which replaces the cached one. */
export function useRegisterMember() {
  const queryClient = useQueryClient()

  return useCommand('registerMember', {
    meta: { silentValidation: true },
    onSuccess: (team) => queryClient.setQueryData(myTeamQuery().queryKey, team),
  })
}

/** Changes a member's roles. The API answers my team with them, which replaces the cached one. */
export function useChangeRoles() {
  const queryClient = useQueryClient()

  return useCommand('changeRoles', {
    meta: { silentValidation: true },
    onSuccess: (team) => queryClient.setQueryData(myTeamQuery().queryKey, team),
  })
}

/** Removes a member from my account. The API answers my team without them, which replaces the cached one. */
export function useRemoveMember() {
  const queryClient = useQueryClient()

  return useCommand('removeMember', {
    onSuccess: (team) => queryClient.setQueryData(myTeamQuery().queryKey, team),
  })
}
