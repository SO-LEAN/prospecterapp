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
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Session } from './session'

vi.mock('aws-amplify', () => ({ Amplify: { configure: vi.fn() } }))
vi.mock('aws-amplify/auth', async (original) => ({
  AuthError: (await original<typeof import('aws-amplify/auth')>()).AuthError,
  confirmResetPassword: vi.fn(),
  confirmSignIn: vi.fn(),
  fetchAuthSession: vi.fn(),
  fetchMFAPreference: vi.fn(),
  resetPassword: vi.fn(),
  setUpTOTP: vi.fn(),
  signIn: vi.fn(),
  signOut: vi.fn(),
  updateMFAPreference: vi.fn(),
  updatePassword: vi.fn(),
  verifyTOTPSetup: vi.fn(),
}))
vi.mock('aws-amplify/auth/cognito', () => ({
  cognitoUserPoolsTokenProvider: { setKeyValueStorage: vi.fn() },
}))

const THE_USER_POOL = {
  region: 'eu-west-3',
  userPoolId: 'eu-west-3_pool',
  clientId: 'client-of-the-spa',
  endpoint: 'https://api.prospecter.localhost/cognito/',
}

const signedInWith = (accessToken: string) =>
  vi.mocked(fetchAuthSession).mockResolvedValue({
    tokens: { accessToken: { toString: () => accessToken, payload: {} } },
  })

async function theSession() {
  vi.resetModules()
  return (await import('./session')).session
}

beforeEach(() => {
  vi.stubGlobal(
    'fetch',
    vi.fn(async () => Response.json(THE_USER_POOL)),
  )
  vi.mocked(signIn).mockResolvedValue({ isSignedIn: true, nextStep: { signInStep: 'DONE' } })
  vi.mocked(resetPassword).mockResolvedValue({
    isPasswordReset: false,
    nextStep: { resetPasswordStep: 'CONFIRM_RESET_PASSWORD_WITH_CODE', codeDeliveryDetails: {} },
  })
  vi.mocked(confirmResetPassword).mockResolvedValue()
  vi.mocked(confirmSignIn).mockResolvedValue({ isSignedIn: true, nextStep: { signInStep: 'DONE' } })
  vi.mocked(updatePassword).mockResolvedValue()
  vi.mocked(verifyTOTPSetup).mockResolvedValue()
  vi.mocked(updateMFAPreference).mockResolvedValue()
  vi.mocked(fetchMFAPreference).mockResolvedValue({})
  vi.mocked(setUpTOTP).mockResolvedValue({
    sharedSecret: 'JBSWY3DPEHPK3PXP',
    getSetupUri: () => new URL('otpauth://totp/Prospecter?secret=JBSWY3DPEHPK3PXP'),
  })
})

afterEach(() => {
  vi.unstubAllGlobals()
  vi.clearAllMocks()
})

describe('session', () => {
  it('signs in on the user pool the API names, its tokens kept in the storage of the tab', async () => {
    const session = await theSession()

    await session.signIn('prospector@solean-it.io', 'password')

    expect(Amplify.configure).toHaveBeenCalledWith({
      Auth: {
        Cognito: {
          userPoolId: 'eu-west-3_pool',
          userPoolClientId: 'client-of-the-spa',
          userPoolEndpoint: 'https://api.prospecter.localhost/cognito/',
        },
      },
    })
    expect(cognitoUserPoolsTokenProvider.setKeyValueStorage).toHaveBeenCalledWith(sessionStorage)
  })

  it('reaches the Cognito of AWS when the API names no endpoint', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => Response.json({ ...THE_USER_POOL, endpoint: null })),
    )
    const session = await theSession()

    await session.signIn('prospector@solean-it.io', 'password')

    expect(Amplify.configure).toHaveBeenCalledWith({
      Auth: { Cognito: { userPoolId: 'eu-west-3_pool', userPoolClientId: 'client-of-the-spa' } },
    })
  })

  it('signs in by SRP, the password never leaving the browser', async () => {
    const session = await theSession()

    await session.signIn('prospector@solean-it.io', 'password')

    expect(signIn).toHaveBeenCalledWith({
      username: 'prospector@solean-it.io',
      password: 'password',
      options: { authFlowType: 'USER_SRP_AUTH' },
    })
  })

  it('ends the session of the tab before signing in again', async () => {
    const session = await theSession()

    await session.signIn('prospector@solean-it.io', 'password')

    expect(signOut).toHaveBeenCalledBefore(vi.mocked(signIn))
  })

  it('tells the refusal of Cognito by its code', async () => {
    vi.mocked(signIn).mockRejectedValue(
      new AuthError({ name: 'NotAuthorizedException', message: 'Password attempts exceeded' }),
    )
    const session = await theSession()

    await expect(session.signIn('prospector@solean-it.io', 'wrong')).rejects.toEqual({
      code: 'NotAuthorizedException',
      message: 'Password attempts exceeded',
    })
  })

  it('refuses to sign in a member who must choose a new password', async () => {
    vi.mocked(signIn).mockResolvedValue({
      isSignedIn: false,
      nextStep: { signInStep: 'CONFIRM_SIGN_IN_WITH_NEW_PASSWORD_REQUIRED' },
    })
    const session = await theSession()

    await expect(session.signIn('prospector@solean-it.io', 'password')).rejects.toEqual({
      code: 'NewPasswordRequired',
      message: 'A new password is required',
    })
  })

  it('asks a member who turned their authenticator app on for its code', async () => {
    vi.mocked(signIn).mockResolvedValue({
      isSignedIn: false,
      nextStep: { signInStep: 'CONFIRM_SIGN_IN_WITH_TOTP_CODE' },
    })
    const session = await theSession()

    await expect(session.signIn('prospector@solean-it.io', 'password')).rejects.toEqual({
      code: 'CodeRequired',
      message: "An authenticator app's code is required",
    })
  })

  it("signs in with the authenticator app's code", async () => {
    const session = await theSession()

    await session.signInWithCode('123456')

    expect(confirmSignIn).toHaveBeenCalledWith({ challengeResponse: '123456' })
  })

  it('configures the user pool before signing in with the code', async () => {
    const session = await theSession()

    await session.signInWithCode('123456')

    expect(Amplify.configure).toHaveBeenCalledBefore(vi.mocked(confirmSignIn))
  })

  it('refuses a sign-in with the code that Cognito asks another step of', async () => {
    vi.mocked(confirmSignIn).mockResolvedValue({
      isSignedIn: false,
      nextStep: { signInStep: 'RESET_PASSWORD' },
    })
    const session = await theSession()

    await expect(session.signInWithCode('123456')).rejects.toEqual({
      code: 'RESET_PASSWORD',
      message: 'Another step is required to sign in',
    })
  })

  it('tells why the user pool refuses the code, by its code', async () => {
    vi.mocked(confirmSignIn).mockRejectedValue(
      new AuthError({ name: 'CodeMismatchException', message: 'Invalid code received for user' }),
    )
    const session = await theSession()

    await expect(session.signInWithCode('000000')).rejects.toEqual({
      code: 'CodeMismatchException',
      message: 'Invalid code received for user',
    })
  })

  it('refuses to sign in a member Cognito asks another step of', async () => {
    vi.mocked(signIn).mockResolvedValue({
      isSignedIn: false,
      nextStep: { signInStep: 'RESET_PASSWORD' },
    })
    const session = await theSession()

    await expect(session.signIn('prospector@solean-it.io', 'password')).rejects.toMatchObject({
      code: 'RESET_PASSWORD',
    })
  })

  it('asks the user pool once', async () => {
    const session = await theSession()

    await session.signIn('prospector@solean-it.io', 'password')
    await session.accessToken()

    expect(fetch).toHaveBeenCalledOnce()
    expect(Amplify.configure).toHaveBeenCalledOnce()
  })

  it('gives the access token of the tab, renewed by the library once expired', async () => {
    signedInWith('the access token')
    const session = await theSession()

    expect(await session.accessToken()).toBe('the access token')
    expect(fetchAuthSession).toHaveBeenCalledWith({ forceRefresh: false })
  })

  it('gives no access token when nobody is signed in', async () => {
    vi.mocked(fetchAuthSession).mockResolvedValue({})
    const session = await theSession()

    expect(await session.accessToken()).toBeNull()
  })

  it('gives no access token when it cannot be read', async () => {
    vi.mocked(fetchAuthSession).mockRejectedValue(new Error('Network error'))
    const session = await theSession()

    expect(await session.accessToken()).toBeNull()
  })

  it('renews the access token the API refused with the refresh token', async () => {
    signedInWith('a renewed access token')
    const session = await theSession()

    expect(await session.renewedAccessToken()).toBe('a renewed access token')
    expect(fetchAuthSession).toHaveBeenCalledWith({ forceRefresh: true })
  })

  it('signs out of the app alone, its own refresh token revoked, the AIs of the member still signed in', async () => {
    const session = await theSession()

    await session.signOut()

    expect(signOut).toHaveBeenCalledWith({ global: false })
  })

  it('signs out everywhere, the AIs of the member included', async () => {
    const session = await theSession()

    await session.signOutEverywhere()

    expect(signOut).toHaveBeenCalledWith({ global: true })
  })

  it('asks the user pool to email a code to the member who signs in with this email', async () => {
    const session = await theSession()

    await session.requestPasswordReset('prospector@solean-it.io')

    expect(resetPassword).toHaveBeenCalledWith({ username: 'prospector@solean-it.io' })
  })

  it('tells why the user pool refuses to email a code, by its code', async () => {
    vi.mocked(resetPassword).mockRejectedValue(
      new AuthError({ name: 'LimitExceededException', message: 'Attempt limit exceeded' }),
    )
    const session = await theSession()

    await expect(session.requestPasswordReset('prospector@solean-it.io')).rejects.toEqual({
      code: 'LimitExceededException',
      message: 'Attempt limit exceeded',
    })
  })

  it('sets the new password with the code the member received', async () => {
    const session = await theSession()

    await session.resetPassword('prospector@solean-it.io', '654321', 'a new password')

    expect(confirmResetPassword).toHaveBeenCalledWith({
      username: 'prospector@solean-it.io',
      confirmationCode: '654321',
      newPassword: 'a new password',
    })
  })

  it('signs the member in by SRP with their new password, once set', async () => {
    const session = await theSession()

    await session.resetPassword('prospector@solean-it.io', '654321', 'a new password')

    expect(signIn).toHaveBeenCalledWith({
      username: 'prospector@solean-it.io',
      password: 'a new password',
      options: { authFlowType: 'USER_SRP_AUTH' },
    })
    expect(confirmResetPassword).toHaveBeenCalledBefore(vi.mocked(signIn))
  })

  it('tells why the user pool refuses the new password, by its code, without signing in', async () => {
    vi.mocked(confirmResetPassword).mockRejectedValue(
      new AuthError({ name: 'CodeMismatchException', message: 'Invalid verification code provided' }),
    )
    const session = await theSession()

    await expect(
      session.resetPassword('prospector@solean-it.io', '000000', 'a new password'),
    ).rejects.toEqual({
      code: 'CodeMismatchException',
      message: 'Invalid verification code provided',
    })
    expect(signIn).not.toHaveBeenCalled()
  })

  it('changes the password of the member signed in, proving the current one', async () => {
    const session = await theSession()

    await session.changePassword('the current password', 'a new password')

    expect(updatePassword).toHaveBeenCalledWith({
      oldPassword: 'the current password',
      newPassword: 'a new password',
    })
  })

  it('tells why the user pool refuses to change the password, by its code', async () => {
    vi.mocked(updatePassword).mockRejectedValue(
      new AuthError({ name: 'NotAuthorizedException', message: 'Incorrect username or password.' }),
    )
    const session = await theSession()

    await expect(session.changePassword('a wrong password', 'a new password')).rejects.toEqual({
      code: 'NotAuthorizedException',
      message: 'Incorrect username or password.',
    })
  })

  it('configures the user pool before changing the password', async () => {
    const session = await theSession()

    await session.changePassword('the current password', 'a new password')

    expect(Amplify.configure).toHaveBeenCalledBefore(vi.mocked(updatePassword))
  })

  it('tells that the member turned their authenticator app on', async () => {
    vi.mocked(fetchMFAPreference).mockResolvedValue({ enabled: ['TOTP'], preferred: 'TOTP' })
    const session = await theSession()

    expect(await session.authenticatorAppIsOn()).toBe(true)
  })

  it('tells that the member has no authenticator app on', async () => {
    vi.mocked(fetchMFAPreference).mockResolvedValue({})
    const session = await theSession()

    expect(await session.authenticatorAppIsOn()).toBe(false)
  })

  it('gives the secret of a new authenticator app, and the address its QR code holds', async () => {
    vi.mocked(setUpTOTP).mockResolvedValue({
      sharedSecret: 'JBSWY3DPEHPK3PXP',
      getSetupUri: (appName, accountName) =>
        new URL(`otpauth://totp/${appName}:${accountName}?secret=JBSWY3DPEHPK3PXP&issuer=${appName}`),
    })
    const session = await theSession()

    expect(await session.associateAuthenticatorApp('grace@babbage.example')).toEqual({
      secret: 'JBSWY3DPEHPK3PXP',
      setupUri: 'otpauth://totp/Prospecter:grace@babbage.example?secret=JBSWY3DPEHPK3PXP&issuer=Prospecter',
    })
  })

  it('turns the authenticator app on with its first code, then asks for its code at each sign-in', async () => {
    const session = await theSession()

    await session.turnAuthenticatorAppOn('123456')

    expect(verifyTOTPSetup).toHaveBeenCalledWith({ code: '123456' })
    expect(updateMFAPreference).toHaveBeenCalledWith({ totp: 'PREFERRED' })
    expect(verifyTOTPSetup).toHaveBeenCalledBefore(vi.mocked(updateMFAPreference))
  })

  it('tells why the user pool refuses the first code, by its code, the app still off', async () => {
    vi.mocked(verifyTOTPSetup).mockRejectedValue(
      new AuthError({ name: 'EnableSoftwareTokenMFAException', message: 'Code mismatch' }),
    )
    const session = await theSession()

    await expect(session.turnAuthenticatorAppOn('000000')).rejects.toEqual({
      code: 'EnableSoftwareTokenMFAException',
      message: 'Code mismatch',
    })
    expect(updateMFAPreference).not.toHaveBeenCalled()
  })

  it.each([
    [
      'reading whether the authenticator app is on',
      fetchMFAPreference,
      (session: Session) => session.authenticatorAppIsOn(),
    ],
    [
      'adding an authenticator app',
      setUpTOTP,
      (session: Session) => session.associateAuthenticatorApp('grace@babbage.example'),
    ],
    [
      'turning the authenticator app on',
      verifyTOTPSetup,
      (session: Session) => session.turnAuthenticatorAppOn('123456'),
    ],
    [
      'turning the authenticator app off',
      updateMFAPreference,
      (session: Session) => session.turnAuthenticatorAppOff(),
    ],
  ])('configures the user pool before %s', async (_, call, act) => {
    const session = await theSession()

    await act(session)

    expect(Amplify.configure).toHaveBeenCalledBefore(vi.mocked(call))
  })

  it('turns the authenticator app off, so the sign-in asks for the password alone', async () => {
    const session = await theSession()

    await session.turnAuthenticatorAppOff()

    expect(updateMFAPreference).toHaveBeenCalledWith({ totp: 'DISABLED' })
  })

  it('tells why the user pool refuses to turn the authenticator app off, by its code', async () => {
    vi.mocked(updateMFAPreference).mockRejectedValue(
      new AuthError({ name: 'NotAuthorizedException', message: 'Access Token has been revoked' }),
    )
    const session = await theSession()

    await expect(session.turnAuthenticatorAppOff()).rejects.toEqual({
      code: 'NotAuthorizedException',
      message: 'Access Token has been revoked',
    })
  })
})
