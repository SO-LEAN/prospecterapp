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
 * The members sign in with the Cognito user pool that the API names (ADR 0052). They sign in by SRP, so the password
 * never leaves the browser. The tokens live in sessionStorage: each tab has its own, and they go when the tab closes.
 * Once the access token expires, the refresh token renews it.
 */
export interface Session {
  /** Signs in by SRP. A member who turned their authenticator app on is refused with `CodeRequired`. */
  signIn(email: string, password: string): Promise<void>
  /** Ends the sign-in that asked the member for their authenticator app's code. They may try another code. */
  signInWithCode(code: string): Promise<void>
  /** Asks the user pool to email a code to the member who signs in with this email. An unknown email gets the same answer. */
  requestPasswordReset(email: string): Promise<void>
  /** Sets a new password with the code the member received, then signs them in with it. */
  resetPassword(email: string, code: string, newPassword: string): Promise<void>
  /** Changes the signed-in member's password once the user pool has checked the current one. */
  changePassword(currentPassword: string, newPassword: string): Promise<void>
  /** Whether the signed-in member turned their authenticator app on. */
  authenticatorAppIsOn(): Promise<boolean>
  /** Starts adding an authenticator app to the member's sign-in. The app reads its secret from the QR code. */
  associateAuthenticatorApp(loginEmail: string): Promise<AuthenticatorAppSetup>
  /** Turns the authenticator app on with its first code. From then on, each sign-in asks for its code. */
  turnAuthenticatorAppOn(code: string): Promise<void>
  /** Turns the authenticator app off. From then on, the sign-in asks for the password alone. */
  turnAuthenticatorAppOff(): Promise<void>
  /** Signs out of the app alone. It revokes the app's refresh token, and the member's AIs stay signed in. */
  signOut(): Promise<void>
  /** Signs out everywhere. It revokes all the member's refresh tokens, their AIs' tokens included. */
  signOutEverywhere(): Promise<void>
  /** The access token for API calls, renewed once expired. It is null when nobody is signed in. */
  accessToken(): Promise<string | null>
  /** A new access token, after the API refused the current one. It is null when the token cannot be renewed. */
  renewedAccessToken(): Promise<string | null>
}

/** What a member's authenticator app needs: the secret typed by hand, or the setup address its QR code holds. */
export type AuthenticatorAppSetup = { secret: string; setupUri: string }

/** The name the member's authenticator app shows beside their codes. */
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

/** Configures Amplify once with the user pool that the API names. Amplify keeps its tokens in the tab's storage. */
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

/** Runs the call and turns a Cognito refusal into its code. */
const toldByItsCode = <T>(call: Promise<T>): Promise<T> =>
  call.catch((error: unknown) => {
    throw refusalOf(error)
  })

/** Refuses, by its name, any step Cognito still asks for before the member is signed in. */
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
