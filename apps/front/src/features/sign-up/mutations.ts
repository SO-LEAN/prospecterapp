import { api } from '@/shared/api/client'

/** For an email it already knows, the API answers as it does for a first sign-up. */
export function useSignUp() {
  return api.useMutation('post', '/api/sign-ups', { meta: { silentErrors: true } })
}

export function useConfirmSignUp() {
  return api.useMutation('post', '/api/sign-ups/{id}/confirmation', { meta: { silentErrors: true } })
}
