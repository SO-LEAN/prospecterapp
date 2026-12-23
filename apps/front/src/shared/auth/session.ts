import { Amplify } from 'aws-amplify'
import {
  AuthError,
  confirmResetPassword,
  confirmSignIn,
  fetchAuthSession,
  fetchMFAPreference,
  resetPassword,
  setUpTOTP,
  signIn,
  signOut,
  updateMFAPreference,
  updatePassword,
  verifyTOTPSetup,
} from 'aws-amplify/auth'
import { cognitoUserPoolsTokenProvider } from 'aws-amplify/auth/cognito'
import { sessionStorage } from 'aws-amplify/utils'
import createFetchClient from 'openapi-fetch'
import type { paths } from '@/shared/api/schema'
import { env } from '@/shared/config/env'
import type { UserPoolRefusal } from './user-pool-refusal'

/**
 * By SRP, the password never leaves the browser (ADR 0052). The tokens live in sessionStorage: each tab has its own.
 */
export interface Session {
  /** A member who turned their authenticator app on is refused with `CodeRequired`. */
  signIn(email: string, password: string): Promise<void>
  /** The member may try another code. */
  signInWithCode(code: string): Promise<void>
  /** An unknown email gets the same answer. */
  requestPasswordReset(email: string): Promise<void>
  /** It signs the member in with the new password once it is set. */
  resetPassword(email: string, code: string, newPassword: string): Promise<void>
  changePassword(currentPassword: string, newPassword: string): Promise<void>
  authenticatorAppIsOn(): Promise<boolean>
  associateAuthenticatorApp(loginEmail: string): Promise<AuthenticatorAppSetup>
  turnAuthenticatorAppOn(code: string): Promise<void>
  turnAuthenticatorAppOff(): Promise<void>
  /** The member's AIs stay signed in. */
  signOut(): Promise<void>
  /** Revokes all the member's refresh tokens, their AIs' tokens included. */
  signOutEverywhere(): Promise<void>
  /** The token is renewed once it expires. */
  accessToken(): Promise<string | null>
  renewedAccessToken(): Promise<string | null>
}

export type AuthenticatorAppSetup = { secret: string; setupUri: string }

/** What the authenticator app shows beside the member's codes. */
const APP_NAME = 'Prospecter'

const NEW_PASSWORD_REQUIRED: UserPoolRefusal = {
  code: 'NewPasswordRequired',
  message: 'A new password is required',
}

const CODE_REQUIRED: UserPoolRefusal = {
  code: 'CodeRequired',
  message: "An authenticator app's code is required",
}

const whereToSignIn = createFetchClient<paths>({ baseUrl: env.apiUrl })

let configured: Promise<void> | null = null

/** Amplify keeps its tokens in the tab's storage. */
function onTheUserPool(): Promise<void> {
  configured ??= whereToSignIn.GET('/api/user-pool').then(({ data, error }) => {
    if (!data) {
      configured = null
      throw error
    }
    Amplify.configure({
      Auth: {
        Cognito: {
          userPoolId: data.userPoolId,
          userPoolClientId: data.clientId,
          ...(data.endpoint ? { userPoolEndpoint: data.endpoint } : {}),
        },
      },
    })
    cognitoUserPoolsTokenProvider.setKeyValueStorage(sessionStorage)
  })
  return configured
}

const refusalOf = (error: unknown): unknown =>
  error instanceof AuthError
    ? ({ code: error.name, message: error.message } satisfies UserPoolRefusal)
    : error

const toldByItsCode = <T>(call: Promise<T>): Promise<T> =>
  call.catch((error: unknown) => {
    throw refusalOf(error)
  })

function refusedUnlessDone(signInStep: string) {
  if (signInStep !== 'DONE') {
    throw {
      code: signInStep,
      message: 'Another step is required to sign in',
    } satisfies UserPoolRefusal
  }
}

async function accessTokenOfTheTab(forceRefresh: boolean): Promise<string | null> {
  await onTheUserPool()
  try {
    const { tokens } = await fetchAuthSession({ forceRefresh })
    return tokens?.accessToken.toString() ?? null
  } catch {
    return null
  }
}

export const session: Session = {
  async signIn(email, password) {
    await onTheUserPool()
    await signOut()
    const { nextStep } = await toldByItsCode(
      signIn({ username: email, password, options: { authFlowType: 'USER_SRP_AUTH' } }),
    )
    if (nextStep.signInStep === 'CONFIRM_SIGN_IN_WITH_NEW_PASSWORD_REQUIRED') {
      throw NEW_PASSWORD_REQUIRED
    }
    if (nextStep.signInStep === 'CONFIRM_SIGN_IN_WITH_TOTP_CODE') {
      throw CODE_REQUIRED
    }
    refusedUnlessDone(nextStep.signInStep)
  },

  async signInWithCode(code) {
    await onTheUserPool()
    const { nextStep } = await toldByItsCode(confirmSignIn({ challengeResponse: code }))
    refusedUnlessDone(nextStep.signInStep)
  },

  async requestPasswordReset(email) {
    await onTheUserPool()
    await toldByItsCode(resetPassword({ username: email }))
  },

  async resetPassword(email, code, newPassword) {
    await onTheUserPool()
    await toldByItsCode(confirmResetPassword({ username: email, confirmationCode: code, newPassword }))
    await session.signIn(email, newPassword)
  },

  async changePassword(currentPassword, newPassword) {
    await onTheUserPool()
    await toldByItsCode(updatePassword({ oldPassword: currentPassword, newPassword }))
  },

  async authenticatorAppIsOn() {
    await onTheUserPool()
    const { enabled } = await toldByItsCode(fetchMFAPreference())
    return enabled?.includes('TOTP') ?? false
  },

  async associateAuthenticatorApp(loginEmail) {
    await onTheUserPool()
    const setup = await toldByItsCode(setUpTOTP())
    return { secret: setup.sharedSecret, setupUri: setup.getSetupUri(APP_NAME, loginEmail).toString() }
  },

  async turnAuthenticatorAppOn(code) {
    await onTheUserPool()
    await toldByItsCode(verifyTOTPSetup({ code }))
    await toldByItsCode(updateMFAPreference({ totp: 'PREFERRED' }))
  },

  async turnAuthenticatorAppOff() {
    await onTheUserPool()
    await toldByItsCode(updateMFAPreference({ totp: 'DISABLED' }))
  },

  async signOut() {
    await onTheUserPool()
    await signOut({ global: false })
  },

  async signOutEverywhere() {
    await onTheUserPool()
    await signOut({ global: true })
  },

  accessToken: () => accessTokenOfTheTab(false),

  renewedAccessToken: () => accessTokenOfTheTab(true),
}
