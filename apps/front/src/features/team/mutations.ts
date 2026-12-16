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
