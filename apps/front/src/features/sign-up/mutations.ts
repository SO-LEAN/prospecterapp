import { api } from '@/shared/api/client'

/** Signs the organization up. The API answers a known email as a first sign-up. The form shows every failure. */
export function useSignUp() {
  return api.useMutation('post', '/api/sign-ups', { meta: { silentErrors: true } })
}

/** Confirms the email with the code Cognito sent. The form shows every failure. */
export function useConfirmSignUp() {
  return api.useMutation('post', '/api/sign-ups/{id}/confirmation', { meta: { silentErrors: true } })
}
