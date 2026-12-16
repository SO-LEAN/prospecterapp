import { useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { type Command, useCommand } from '@/shared/api/commands'
import { signUpKeys } from './queries'

type Decision = Extract<Command, 'acceptSignUp' | 'attachSignUp' | 'refuseSignUp' | 'freezeSignUp'>

const TOLD = {
  acceptSignUp: 'superAdministrator.signUps.accepted',
  attachSignUp: 'superAdministrator.signUps.attached',
  refuseSignUp: 'superAdministrator.signUps.wasRefused',
  freezeSignUp: 'superAdministrator.signUps.frozen',
} as const

/** A decision on a sign-up moves it from one list to another, so every list is read again. */
export function useSignUpDecision(decision: Decision) {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand(decision, {
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: signUpKeys.all })
      toast.success(t(TOLD[decision]))
    },
  })
}
