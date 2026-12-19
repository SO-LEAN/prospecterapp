import { useMutation } from '@tanstack/react-query'
import { fetchClient } from '@/shared/api/client'
import { isProblem } from '@/shared/api/problem'
import { session } from '@/shared/auth/session'
import { isUserPoolRefusal } from '@/shared/auth/user-pool-refusal'
import type { CodeRequestValues, NewPasswordValues, SignInCodeValues, SignInValues } from './schema'

/** Why my account refuses me once the pool signed me in: my sign-up was refused (ADR 0262), or I was removed from it (ADR 0075). */
const REFUSALS_AT_SIGN_IN = ['signUpRefused', 'removedMember']

const isARefusalAtSignIn = (problem: unknown) =>
  isProblem(problem) && REFUSALS_AT_SIGN_IN.includes(problem.reason ?? '')

/**
 * A person whose sign-up was refused, or a member removed from their account, signs in, and their account answers why.
 * They are signed out and the form tells them. Any other failure to read the account is the signed-in pages' to tell.
 */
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

/** Sends the credentials to the user pool. The form shows every failure: a refusal (wrong password, too many attempts, a refused sign-up, a removed member), or the user pool out of reach. */
export function useSignIn() {
  return useMutation({
    mutationFn: async ({ email, password }: SignInValues) => {
      await session.signIn(email, password)
      await unlessMyAccountRefusesMe()
    },
    meta: { silentErrors: true },
  })
}

/** Ends the sign-in with the authenticator app's code. The form shows every failure. */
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

/** Asks the user pool to email a code to the member. The form shows every other failure. */
export function useRequestPasswordReset() {
  return useMutation({
    mutationFn: ({ email }: CodeRequestValues) =>
      session.requestPasswordReset(email).catch(unlessNoMemberSignsInWithIt),
    meta: { silentErrors: true },
  })
}

/** Sets the new password with the code the member received, then signs them in with it. The form shows every failure. */
export function useResetPassword(email: string) {
  return useMutation({
    mutationFn: ({ code, password }: NewPasswordValues) => session.resetPassword(email, code, password),
    meta: { silentErrors: true },
  })
}
