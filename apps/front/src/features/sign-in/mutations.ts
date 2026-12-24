import { useMutation } from '@tanstack/react-query'
import { fetchClient } from '@/shared/api/client'
import { isProblem } from '@/shared/api/problem'
import { session } from '@/shared/auth/session'
import { isUserPoolRefusal } from '@/shared/auth/user-pool-refusal'
import type { CodeRequestValues, NewPasswordValues, SignInCodeValues, SignInValues } from './schema'

/** Why my account refuses me once the pool signed me in: my sign-up was refused (ADR 0262), or I was removed from it (ADR 0075). */
const REFUSALS_AT_SIGN_IN = ['signUpRefused', 'memberRemoved']

const isARefusalAtSignIn = (problem: unknown) =>
  isProblem(problem) && REFUSALS_AT_SIGN_IN.includes(problem.reason ?? '')

/** Any other failure to read the account is the signed-in pages' to tell. */
async function unlessMyAccountRefusesMe() {
  const refusal = await fetchClient.GET('/api/me').then(
    ({ error }) => error,
    (error: unknown) => error,
  )
  if (isARefusalAtSignIn(refusal)) {
    await session.signOut()
    throw refusal
  }
}

export function useSignIn() {
  return useMutation({
    mutationFn: async ({ email, password }: SignInValues) => {
      await session.signIn(email, password)
      await unlessMyAccountRefusesMe()
    },
    meta: { silentErrors: true },
  })
}

export function useSignInWithCode() {
  return useMutation({
    mutationFn: async ({ code }: SignInCodeValues) => {
      await session.signInWithCode(code)
      await unlessMyAccountRefusesMe()
    },
    meta: { silentErrors: true },
  })
}

/** An email no member signs in with gets the same answer as a member's, so that nobody learns who is a member. */
const unlessNoMemberSignsInWithIt = (error: unknown) => {
  if (!isUserPoolRefusal(error) || error.code !== 'UserNotFoundException') {
    throw error
  }
}

export function useRequestPasswordReset() {
  return useMutation({
    mutationFn: ({ email }: CodeRequestValues) =>
      session.requestPasswordReset(email).catch(unlessNoMemberSignsInWithIt),
    meta: { silentErrors: true },
  })
}

export function useResetPassword(email: string) {
  return useMutation({
    mutationFn: ({ code, password }: NewPasswordValues) => session.resetPassword(email, code, password),
    meta: { silentErrors: true },
  })
}
