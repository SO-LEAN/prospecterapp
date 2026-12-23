import { useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useCommand } from '@/shared/api/commands'
import { myTeamQuery } from './queries'

export function useRegisterMember() {
  const queryClient = useQueryClient()

  return useCommand('registerMember', {
    meta: { silentValidation: true },
    onSuccess: (team) => queryClient.setQueryData(myTeamQuery().queryKey, team),
  })
}

export function useChangeRoles() {
  const queryClient = useQueryClient()

  return useCommand('changeRoles', {
    meta: { silentValidation: true },
    onSuccess: (team) => queryClient.setQueryData(myTeamQuery().queryKey, team),
  })
}

export function useRemoveMember() {
  const queryClient = useQueryClient()

  return useCommand('removeMember', {
    onSuccess: (team) => queryClient.setQueryData(myTeamQuery().queryKey, team),
  })
}

export function useResetSecondFactor(name: string) {
  const { t } = useTranslation()
  const queryClient = useQueryClient()

  return useCommand('resetSecondFactor', {
    onSuccess: (team) => {
      queryClient.setQueryData(myTeamQuery().queryKey, team)
      toast.success(t('settings.team.secondFactorReset.done', { name }))
    },
  })
}
