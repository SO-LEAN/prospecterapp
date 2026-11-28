import { useMutation } from '@tanstack/react-query'
import { session } from '@/shared/auth/session'
import type { SignInValues } from './schema'

/** Sends the credentials to the user pool. The form shows every failure: a refusal (wrong password, too many attempts), or the user pool out of reach. */
export function useSignIn() {
  return useMutation({
    mutationFn: ({ email, password }: SignInValues) => session.signIn(email, password),
    meta: { silentErrors: true },
  })
}
