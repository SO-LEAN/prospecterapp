import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { useImpersonation } from '@/shared/auth/impersonation'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * « Réglages › Connexion » in a member's place: the super administrator recovers the member's sign-in through the API,
 * which acts on the member's user. The user pool's gestures would act on the super administrator (ADR 0232, 0262).
 */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

const theUserPool = vi.hoisted(() => ({
  changePassword: vi.fn<(current: string, next: string) => Promise<void>>(),
  authenticatorAppIsOn: vi.fn(async () => false),
  turnAuthenticatorAppOff: vi.fn(async () => {}),
  signOut: vi.fn(async () => {}),
  signOutEverywhere: vi.fn(async () => {}),
}))

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => 'an access token',
    renewedAccessToken: async () => null,
    ...theUserPool,
  },
}))

const link = (href: string, method: string) => ({ href, method })

const JULIE = '0190a1c0-0000-7000-8000-00000000c001'

const julie: Account = {
  name: { firstName: 'Julie', lastName: 'Martin' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Atelier Martin' } },
  twoFactorRequired: false,
  _links: { self: link('/api/me', 'GET') },
}

/** Julie's sign-in, as the super administrator in her place reads it: the API offers its recovery. */
const julieSignIn = (authenticatorAppIsOn: boolean) => ({
  loginEmail: 'julie@example.com',
  authenticatorAppIsOn,
  _links: {
    self: link('/api/me/sign-in', 'GET'),
    changeMyLoginEmail: link('/api/me/sign-in/login-email', 'PATCH'),
    setMyPassword: link('/api/me/sign-in/password', 'PUT'),
    ...(authenticatorAppIsOn
      ? { turnMyAuthenticatorAppOff: link('/api/me/sign-in/authenticator-app', 'DELETE') }
      : {}),
    signMeOutEverywhere: link('/api/me/sign-in/global-sign-out', 'POST'),
  },
})

type Sent = { method: string; path: string; body: unknown }

/** The API serves Julie's account and sign-in, and records each command sent. */
function theApiAnswers({
  authenticatorAppIsOn = false,
  answering = {} as Record<string, () => Response>,
} = {}) {
  const sent: Sent[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (request.method !== 'GET') {
      const body = await request.text()
      sent.push({ method: request.method, path: pathname, body: body ? JSON.parse(body) : null })
      return answering[pathname]?.() ?? new Response(null, { status: 204 })
    }
    const answers: Record<string, unknown> = {
      '/api/me': julie,
      '/api/me/sign-in': julieSignIn(authenticatorAppIsOn),
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections', 'GET') } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
  return sent
}

/** How many times the SPA read the member's account. */
function readsOfTheAccount() {
  return theApi.mock.calls.filter(([input]) => {
    const request = input as Request
    return request.method === 'GET' && new URL(request.url).pathname === '/api/me'
  }).length
}

async function setTheNewPassword(password: string, confirmation = password) {
  await renderTheSpaAt('/settings/sign-in')
  await screen.findByText('julie@example.com')
  await userEvent.click(screen.getByRole('button', { name: /^Modifier\s:\sMot de passe$/ }))
  await userEvent.type(screen.getByLabelText('Nouveau mot de passe'), password)
  await userEvent.type(screen.getByLabelText('Confirmer le nouveau mot de passe'), confirmation)
  await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))
}

describe('the sign-in in a member’s place', () => {
  beforeEach(() => useImpersonation.getState().start({ id: JULIE, loginEmail: 'julie@example.com' }))

  afterEach(() => {
    act(() => toast.dismiss())
    theApi.mockReset()
    useImpersonation.getState().stop()
    for (const gesture of Object.values(theUserPool)) gesture.mockClear()
  })

  it('sets a new password, typed twice, without the current one', async () => {
    const sent = theApiAnswers()
    await renderTheSpaAt('/settings/sign-in')
    await screen.findByText('julie@example.com')

    await userEvent.click(screen.getByRole('button', { name: /^Modifier\s:\sMot de passe$/ }))
    expect(screen.queryByLabelText('Mot de passe actuel')).not.toBeInTheDocument()
    await userEvent.type(screen.getByLabelText('Nouveau mot de passe'), 'a long new password')
    await userEvent.type(screen.getByLabelText('Confirmer le nouveau mot de passe'), 'a long new password')
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('Modification enregistrée')).toBeInTheDocument()
    expect(sent).toEqual([
      { method: 'PUT', path: '/api/me/sign-in/password', body: { password: 'a long new password' } },
    ])
    expect(theUserPool.changePassword).not.toHaveBeenCalled()
  })

  it('refuses two different entries before calling the API', async () => {
    const sent = theApiAnswers()

    await setTheNewPassword('a long new password', 'another password')

    expect(await screen.findByLabelText('Confirmer le nouveau mot de passe')).toHaveAccessibleDescription(
      'Les deux mots de passe ne correspondent pas.',
    )
    expect(sent).toEqual([])
  })

  it('tells a password the API refuses on its field, the form still open', async () => {
    theApiAnswers({
      answering: {
        '/api/me/sign-in/password': () =>
          Response.json(
            {
              title: 'Validation Failed',
              status: 422,
              detail: 'password: too short',
              violations: [
                {
                  propertyPath: 'password',
                  title: 'Ce mot de passe est trop court.',
                  reason: null,
                  context: {},
                },
              ],
            },
            { status: 422 },
          ),
      },
    })

    await setTheNewPassword('a long new password')

    expect(await screen.findByLabelText('Nouveau mot de passe')).toHaveAccessibleDescription(
      'Ce mot de passe est trop court.',
    )
    expect(screen.queryByText('Modification enregistrée')).not.toBeInTheDocument()
  })

  it('reads the member’s authenticator app from the API, and turns it off there', async () => {
    const sent = theApiAnswers({ authenticatorAppIsOn: true })
    await renderTheSpaAt('/settings/sign-in')

    const section = await screen.findByRole('region', { name: 'Double authentification' })
    expect(section).toHaveTextContent('Activée : la connexion demande aussi le code de votre application.')
    await userEvent.click(within(section).getByRole('button', { name: 'Désactiver' }))
    await userEvent.click(
      within(await screen.findByRole('dialog')).getByRole('button', { name: 'Désactiver' }),
    )

    expect(await screen.findByText('Double authentification désactivée')).toBeInTheDocument()
    expect(sent).toEqual([{ method: 'DELETE', path: '/api/me/sign-in/authenticator-app', body: null }])
    expect(theUserPool.authenticatorAppIsOn).not.toHaveBeenCalled()
    expect(theUserPool.turnAuthenticatorAppOff).not.toHaveBeenCalled()
  })

  it('offers no way to turn the member’s app on, which needs their own phone', async () => {
    theApiAnswers({ authenticatorAppIsOn: false })
    await renderTheSpaAt('/settings/sign-in')

    const section = await screen.findByRole('region', { name: 'Double authentification' })

    expect(section).toHaveTextContent('Désactivée : la connexion ne demande que votre mot de passe.')
    expect(within(section).queryByRole('button')).not.toBeInTheDocument()
  })

  it('signs the member out everywhere through the API, and keeps me in their place', async () => {
    const sent = theApiAnswers()
    const router = await renderTheSpaAt('/settings/sign-in')

    await userEvent.click(await screen.findByRole('button', { name: 'Julie Martin, menu du compte' }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Se déconnecter partout' }))

    expect(await screen.findByText('julie@example.com est déconnecté partout.')).toBeInTheDocument()
    expect(sent).toEqual([{ method: 'POST', path: '/api/me/sign-in/global-sign-out', body: null }])
    expect(theUserPool.signOutEverywhere).not.toHaveBeenCalled()
    expect(router.state.location.pathname).toBe('/settings/sign-in')
    expect(useImpersonation.getState().member).not.toBeNull()
  })

  it('reads the member’s account again once their email is changed in their place, since « Profil » shows it', async () => {
    theApiAnswers({
      answering: {
        '/api/me/sign-in/login-email': () =>
          Response.json({ ...julieSignIn(false), loginEmail: 'julie.martin@example.com' }),
      },
    })
    await renderTheSpaAt('/settings/sign-in')
    await screen.findByText('julie@example.com')
    const readsBefore = readsOfTheAccount()

    await userEvent.click(screen.getByRole('button', { name: /^Modifier\s:\sE-mail$/ }))
    await userEvent.type(screen.getByLabelText('Nouvel e-mail'), 'julie.martin@example.com')
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(readsOfTheAccount()).toBeGreaterThan(readsBefore))
  })

  it('changes the member’s email without a code, then names the member by it', async () => {
    const sent = theApiAnswers({
      answering: {
        '/api/me/sign-in/login-email': () =>
          Response.json({ ...julieSignIn(false), loginEmail: 'julie.martin@example.com' }),
      },
    })
    await renderTheSpaAt('/settings/sign-in')
    await screen.findByText('julie@example.com')

    await userEvent.click(screen.getByRole('button', { name: /^Modifier\s:\sE-mail$/ }))
    await userEvent.type(screen.getByLabelText('Nouvel e-mail'), 'julie.martin@example.com')
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByRole('region', { name: 'À la place d’un membre' })).toHaveTextContent(
      'Vous êtes à la place de julie.martin@example.com',
    )
    expect(sent).toEqual([
      { method: 'PATCH', path: '/api/me/sign-in/login-email', body: { email: 'julie.martin@example.com' } },
    ])
    expect(useImpersonation.getState().member).toEqual({ id: JULIE, loginEmail: 'julie.martin@example.com' })
  })
})
