import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { theMomentOfTheTest } from '@/test/the-moment-of-the-tests'

const theUserPool = vi.hoisted(() => ({
  signIn: vi.fn<(email: string, password: string) => Promise<void>>(),
  signInWithCode: vi.fn<(code: string) => Promise<void>>(),
  signOut: vi.fn<() => Promise<void>>(),
  accessToken: vi.fn<() => Promise<string | null>>(),
  renewedAccessToken: vi.fn<() => Promise<string | null>>(),
}))

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', async (importOriginal) => {
  const { session } = await importOriginal<typeof import('@/shared/auth/session')>()
  return { session: { ...session, ...theUserPool } }
})

afterEach(() => {
  vi.resetAllMocks()
})

const CODE_REQUIRED = { code: 'CodeRequired', message: "An authenticator app's code is required" }
/** What my account answers once I signed in, when my sign-up was refused (ADR 0262). */
const SIGN_UP_REFUSED = { type: 'about:blank', title: 'Forbidden', status: 403, reason: 'signUpRefused' }
/** What my account answers once I signed in, when an administrator removed me from it (ADR 0075). */
const ACCESS_REMOVED = { type: 'about:blank', title: 'Unauthorized', status: 401, reason: 'removedMember' }
const THE_CODE_FIELD = 'Code de l’application d’authentification'

async function signInWithMyPassword() {
  await userEvent.type(await screen.findByLabelText('E-mail'), 'prospector@solean-it.io')
  await userEvent.type(screen.getByLabelText('Mot de passe'), 'password')
  await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))
}

/** The sign-in screen (`routes/auth/sign-in.tsx`), as the Filon draws it, on the SPA's routes. */
describe('the sign-in screen', () => {
  it('asks the visitor to sign in', async () => {
    await renderTheSpaAt('/auth/sign-in')

    expect(await screen.findByRole('heading', { level: 1, name: 'Se connecter' })).toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it("shows Prospecter's brand, its petrol tile and its name, above its card", async () => {
    await renderTheSpaAt('/auth/sign-in')

    await screen.findByRole('heading', { level: 1, name: 'Se connecter' })
    const top = screen.getByRole('main').firstElementChild?.firstElementChild
    expect(top?.querySelector('rect')).toHaveAttribute('fill', '#0E7C84')
    expect(top).toHaveTextContent('Prospecter')
  })

  it("ends with SoLean IT's copyright of the current year", async () => {
    await renderTheSpaAt('/auth/sign-in')

    await screen.findByRole('heading', { level: 1, name: 'Se connecter' })
    const foot = screen.getByRole('contentinfo')
    expect(foot).toHaveTextContent(`© SoLean IT ${theMomentOfTheTest().getFullYear()}`)
    expect(foot.previousElementSibling).toHaveTextContent('Se connecter')
  })

  it('reassures the visitor that their password stays in their browser', async () => {
    await renderTheSpaAt('/auth/sign-in')

    expect(
      await screen.findByText('Votre mot de passe ne quitte jamais votre navigateur.'),
    ).toBeInTheDocument()
  })

  it('tells a wrong password under the form alone, without a toast', async () => {
    theUserPool.signIn.mockRejectedValue({
      code: 'NotAuthorizedException',
      message: 'Incorrect username or password.',
    })
    await renderTheSpaAt('/auth/sign-in')

    await userEvent.type(await screen.findByLabelText('E-mail'), 'prospector@solean-it.io')
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'wrong password')
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('E-mail ou mot de passe incorrect.')
    expect(
      screen.queryByText('Impossible de joindre le serveur. Vérifiez votre connexion.'),
    ).not.toBeInTheDocument()
  })

  it('tells a person whose sign-up awaits its validation that their account is not open yet', async () => {
    theUserPool.signIn.mockRejectedValue({ code: 'NotAuthorizedException', message: 'User is disabled.' })
    await renderTheSpaAt('/auth/sign-in')

    await signInWithMyPassword()

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Votre compte n’est pas encore ouvert : votre inscription attend sa validation.',
    )
  })

  it('tells a person whose sign-up was refused, then signs them out', async () => {
    theUserPool.signIn.mockResolvedValue()
    theApi.mockImplementation(async () => Response.json(SIGN_UP_REFUSED, { status: 403 }))
    const router = await renderTheSpaAt('/auth/sign-in')

    await signInWithMyPassword()

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Votre inscription a été refusée : votre compte ne sera pas ouvert.',
    )
    expect(theUserPool.signOut).toHaveBeenCalled()
    expect(router.state.location.pathname).toBe('/auth/sign-in')
    expect(theApi.mock.calls.map(([request]) => new URL((request as Request).url).pathname)).toEqual([
      '/api/me',
    ])
  })

  it('tells a member removed from their account that their access was removed, then signs them out', async () => {
    theUserPool.signIn.mockResolvedValue()
    theUserPool.renewedAccessToken.mockResolvedValue('a renewed token')
    theApi.mockImplementation(async () => Response.json(ACCESS_REMOVED, { status: 401 }))
    const router = await renderTheSpaAt('/auth/sign-in')

    await signInWithMyPassword()

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Votre accès à ce compte a été retiré : demandez à son administrateur de vous inviter à nouveau.',
    )
    expect(theUserPool.signOut).toHaveBeenCalled()
    expect(router.state.location.pathname).toBe('/auth/sign-in')
  })

  it.each([
    [
      'answers another problem',
      async () => Response.json({ title: 'Internal Server Error', status: 500 }, { status: 500 }),
    ],
    ['is out of reach', async () => Promise.reject(new TypeError('Failed to fetch'))],
  ])('signs a member in when their account %s, leaving it to the pages to tell', async (_, answer) => {
    theUserPool.signIn.mockResolvedValue()
    theApi.mockImplementation(answer)
    const router = await renderTheSpaAt('/auth/sign-in?returnTo=%2Fbooking%2Fa-code')

    await signInWithMyPassword()

    await waitFor(() => expect(router.state.location.pathname).toBe('/booking/a-code'))
    expect(theUserPool.signOut).not.toHaveBeenCalled()
  })

  it('signs a member without an authenticator app in with their password alone', async () => {
    theUserPool.signIn.mockResolvedValue()
    const router = await renderTheSpaAt('/auth/sign-in?returnTo=%2Fbooking%2Fa-code')

    await signInWithMyPassword()

    await waitFor(() => expect(router.state.location.pathname).toBe('/booking/a-code'))
    expect(theUserPool.signInWithCode).not.toHaveBeenCalled()
  })

  it('asks a member who turned their authenticator app on for its code, after their password', async () => {
    theUserPool.signIn.mockRejectedValue(CODE_REQUIRED)
    await renderTheSpaAt('/auth/sign-in')

    await signInWithMyPassword()

    expect(await screen.findByLabelText(THE_CODE_FIELD)).toHaveFocus()
    expect(screen.queryByLabelText('Mot de passe')).not.toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('signs the member in with a valid code, then opens the page they asked for', async () => {
    theUserPool.signIn.mockRejectedValue(CODE_REQUIRED)
    theUserPool.signInWithCode.mockResolvedValue()
    const router = await renderTheSpaAt('/auth/sign-in?returnTo=%2Fbooking%2Fa-code')
    await signInWithMyPassword()

    await userEvent.type(await screen.findByLabelText(THE_CODE_FIELD), ' 123456 ')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

    expect(theUserPool.signInWithCode).toHaveBeenCalledWith('123456')
    await waitFor(() => expect(router.state.location.pathname).toBe('/booking/a-code'))
  })

  it('tells a person whose sign-up was refused after their code, then signs them out', async () => {
    theUserPool.signIn.mockRejectedValue(CODE_REQUIRED)
    theUserPool.signInWithCode.mockResolvedValue()
    theApi.mockImplementation(async () => Response.json(SIGN_UP_REFUSED, { status: 403 }))
    await renderTheSpaAt('/auth/sign-in')
    await signInWithMyPassword()

    await userEvent.type(await screen.findByLabelText(THE_CODE_FIELD), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Votre inscription a été refusée : votre compte ne sera pas ouvert.',
    )
    expect(theUserPool.signOut).toHaveBeenCalled()
  })

  it.each(['12345a', 'a123456', '1234567'])(
    'asks for six digits before sending the code %s',
    async (code) => {
      theUserPool.signIn.mockRejectedValue(CODE_REQUIRED)
      await renderTheSpaAt('/auth/sign-in')
      await signInWithMyPassword()

      await userEvent.type(await screen.findByLabelText(THE_CODE_FIELD), code)
      await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

      expect(await screen.findByText('Saisissez les six chiffres de votre application.')).toBeInTheDocument()
      expect(screen.getByLabelText(THE_CODE_FIELD)).toHaveAttribute('aria-invalid', 'true')
      expect(theUserPool.signInWithCode).not.toHaveBeenCalled()
    },
  )

  it('tells a wrong code, the member still signed out and free to try another one', async () => {
    theUserPool.signIn.mockRejectedValue(CODE_REQUIRED)
    theUserPool.signInWithCode.mockRejectedValueOnce({
      code: 'CodeMismatchException',
      message: 'Invalid code received for user',
    })
    theUserPool.signInWithCode.mockResolvedValueOnce()
    const router = await renderTheSpaAt('/auth/sign-in?returnTo=%2Fbooking%2Fa-code')
    await signInWithMyPassword()

    await userEvent.type(await screen.findByLabelText(THE_CODE_FIELD), '000000')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Code incorrect : réessayez.')
    expect(screen.getByLabelText(THE_CODE_FIELD)).toHaveValue('')
    expect(screen.getByLabelText(THE_CODE_FIELD)).toHaveFocus()
    expect(router.state.location.pathname).toBe('/auth/sign-in')
    await userEvent.type(screen.getByLabelText(THE_CODE_FIELD), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))
    await waitFor(() => expect(router.state.location.pathname).toBe('/booking/a-code'))
  })

  it('says the sign-in failed when the user pool is out of reach, the code kept', async () => {
    theUserPool.signIn.mockRejectedValue(CODE_REQUIRED)
    theUserPool.signInWithCode.mockRejectedValue(new TypeError('Failed to fetch'))
    await renderTheSpaAt('/auth/sign-in')
    await signInWithMyPassword()

    await userEvent.type(await screen.findByLabelText(THE_CODE_FIELD), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('La connexion a échoué, réessayez.')
    expect(screen.getByLabelText(THE_CODE_FIELD)).toHaveValue('123456')
  })

  it('asks the member to wait once they tried too many codes', async () => {
    theUserPool.signIn.mockRejectedValue(CODE_REQUIRED)
    theUserPool.signInWithCode.mockRejectedValue({
      code: 'TooManyRequestsException',
      message: 'Too many requests',
    })
    await renderTheSpaAt('/auth/sign-in')
    await signInWithMyPassword()

    await userEvent.type(await screen.findByLabelText(THE_CODE_FIELD), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Trop de tentatives échouées : réessayez dans une minute.',
    )
  })

  it('asks for the password again once the sign-in expired, saying why', async () => {
    theUserPool.signIn.mockRejectedValue(CODE_REQUIRED)
    theUserPool.signInWithCode.mockRejectedValue({
      code: 'NotAuthorizedException',
      message: 'Invalid session for the user, session is expired.',
    })
    await renderTheSpaAt('/auth/sign-in')
    await signInWithMyPassword()

    await userEvent.type(await screen.findByLabelText(THE_CODE_FIELD), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Valider le code' }))

    expect(await screen.findByLabelText('Mot de passe')).toBeInTheDocument()
    expect(screen.queryByLabelText(THE_CODE_FIELD)).not.toBeInTheDocument()
    expect(screen.getByRole('alert')).toHaveTextContent(
      'La connexion a expiré : saisissez à nouveau votre mot de passe.',
    )
  })
})
