import { act, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { useImpersonation } from '@/shared/auth/impersonation'
import type { AuthenticatorAppSetup } from '@/shared/auth/session'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * A member whose account requires a second factor, and who has none yet, may only add their authenticator app before
 * they reach Prospecter.
 */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

const theUserPool = vi.hoisted(() => ({
  authenticatorAppIsOn: vi.fn<() => Promise<boolean>>(),
  associateAuthenticatorApp: vi.fn<(loginEmail: string) => Promise<AuthenticatorAppSetup>>(),
  turnAuthenticatorAppOn: vi.fn<(code: string) => Promise<void>>(),
  turnAuthenticatorAppOff: vi.fn<() => Promise<void>>(),
}))

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => 'an access token',
    renewedAccessToken: async () => null,
    signOut: async () => {},
    signOutEverywhere: async () => {},
    ...theUserPool,
  },
}))

vi.mock('qrcode', () => ({
  default: { toDataURL: async (text: string) => `data:image/png;base64,${btoa(text)}` },
}))

const link = (href: string, method: string) => ({ href, method })

const myAccount = (twoFactorRequired: boolean): Account => ({
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired,
  _links: { self: link('/api/me', 'GET'), changeMyName: link('/api/me/name', 'PATCH') },
})

const mySignIn = {
  loginEmail: 'grace@babbage.example',
  authenticatorAppIsOn: false,
  _links: { self: link('/api/me/sign-in', 'GET') },
}

function theApiAnswers(me: Account) {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/sign-in': mySignIn,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections', 'GET') } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/me/reminders': {
        enabled: true,
        minutesBefore: 10,
        _links: { self: link('/api/me/reminders', 'GET') },
      },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

const SETUP: AuthenticatorAppSetup = {
  secret: 'JBSWY3DPEHPK3PXP',
  setupUri: 'otpauth://totp/Prospecter:grace@babbage.example?secret=JBSWY3DPEHPK3PXP&issuer=Prospecter',
}

const THE_BANNER = 'Votre compte exige la double authentification : activez-la pour continuer.'

/** The page reads again once the app is on: the gate opens, then the router runs the page's reads again. */
const THE_PAGE_READ_AGAIN = { timeout: 3_000 }

/** My profile's page, as it opens once nothing stops me. */
const myProfileOpens = () => screen.findByText('Photo de profil')

describe('a second factor the account requires', () => {
  beforeEach(() => {
    theUserPool.authenticatorAppIsOn.mockResolvedValue(false)
    theUserPool.associateAuthenticatorApp.mockResolvedValue(SETUP)
    theUserPool.turnAuthenticatorAppOn.mockImplementation(async () => {
      theUserPool.authenticatorAppIsOn.mockResolvedValue(true)
    })
  })

  afterEach(() => {
    act(() => toast.dismiss())
    useImpersonation.getState().stop()
    theApi.mockReset()
    vi.clearAllMocks()
  })

  it('lets a member without a second factor only add it, under a banner that says why', async () => {
    theApiAnswers(myAccount(true))

    await renderTheSpaAt('/settings/profile')

    expect(await screen.findByText(THE_BANNER)).toBeInTheDocument()
    expect(await screen.findByRole('region', { name: 'Double authentification' })).toBeInTheDocument()
    expect(screen.queryByText('Photo de profil')).not.toBeInTheDocument()
    expect(screen.queryByRole('navigation', { name: 'Sections des réglages' })).not.toBeInTheDocument()
  })

  it('shows neither the banner nor the page while the user pool has not said whether the member has a second factor', async () => {
    theUserPool.authenticatorAppIsOn.mockReturnValue(new Promise(() => {}))
    theApiAnswers(myAccount(true))

    await renderTheSpaAt('/settings/profile')

    await vi.waitFor(() => expect(theUserPool.authenticatorAppIsOn).toHaveBeenCalled())
    expect(screen.queryByText(THE_BANNER)).not.toBeInTheDocument()
    expect(screen.queryByText('Photo de profil')).not.toBeInTheDocument()
  })

  it('opens the page once the member adds their second factor', async () => {
    theApiAnswers(myAccount(true))
    await renderTheSpaAt('/settings/profile')

    const section = await screen.findByRole('region', { name: 'Double authentification' })
    await userEvent.click(within(section).getByRole('button', { name: 'Activer' }))
    await userEvent.type(await screen.findByLabelText('Code de l’application d’authentification'), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Activer la double authentification' }))

    expect(await myProfileOpens()).toBeInTheDocument()
    expect(screen.queryByText(THE_BANNER)).not.toBeInTheDocument()
  })

  it('has a newcomer add their second factor before they complete their profile', async () => {
    theApiAnswers({
      ...myAccount(true),
      name: { firstName: null, lastName: null },
      _links: { ...myAccount(true)._links, changeMyContactDetails: link('/api/me/contact-details', 'PATCH') },
    })
    await renderTheSpaAt('/settings/profile')

    const section = await screen.findByRole('region', { name: 'Double authentification' })
    expect(screen.getByText(THE_BANNER)).toBeInTheDocument()
    expect(screen.queryByText('Complétez votre profil')).not.toBeInTheDocument()
    await userEvent.click(within(section).getByRole('button', { name: 'Activer' }))
    await userEvent.type(await screen.findByLabelText('Code de l’application d’authentification'), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Activer la double authentification' }))

    expect(await screen.findByText('Complétez votre profil')).toBeInTheDocument()
  })

  it('reads again what the API refused while the member had no second factor', async () => {
    theApiAnswers(myAccount(true))
    const answerAsUsual = theApi.getMockImplementation()
    theApi.mockImplementation(async (input, init) => {
      const { pathname } = new URL(input instanceof Request ? input.url : String(input))
      const refused =
        !['/api/me', '/api/me/sign-in'].includes(pathname) && !(await theUserPool.authenticatorAppIsOn())
      return refused
        ? Response.json(
            { title: 'Forbidden', status: 403, reason: 'secondFactorRequired', violations: [] },
            { status: 403 },
          )
        : (answerAsUsual?.(input, init) ?? Response.error())
    })
    await renderTheSpaAt('/settings/reminders')

    const section = await screen.findByRole('region', { name: 'Double authentification' })
    await userEvent.click(within(section).getByRole('button', { name: 'Activer' }))
    await userEvent.type(await screen.findByLabelText('Code de l’application d’authentification'), '123456')
    await userEvent.click(screen.getByRole('button', { name: 'Activer la double authentification' }))

    expect(
      await screen.findByRole('switch', { name: 'Me rappeler mes échanges planifiés' }, THE_PAGE_READ_AGAIN),
    ).toBeChecked()
  })

  it('lets a member who signs in with a second factor through', async () => {
    theUserPool.authenticatorAppIsOn.mockResolvedValue(true)
    theApiAnswers(myAccount(true))

    await renderTheSpaAt('/settings/profile')

    expect(await myProfileOpens()).toBeInTheDocument()
    expect(screen.queryByText(THE_BANNER)).not.toBeInTheDocument()
  })

  it('asks nothing of the user pool while the account does not require it', async () => {
    theApiAnswers(myAccount(false))

    await renderTheSpaAt('/settings/profile')

    expect(await myProfileOpens()).toBeInTheDocument()
    expect(theUserPool.authenticatorAppIsOn).not.toHaveBeenCalled()
  })

  it('says the page could not load when the user pool does not tell whether the member has a second factor', async () => {
    theUserPool.authenticatorAppIsOn.mockRejectedValue(new Error('The user pool is out of reach'))
    theApiAnswers(myAccount(true))

    await renderTheSpaAt('/settings/profile')

    expect(await screen.findByText('Une erreur est survenue')).toBeInTheDocument()
    expect(screen.queryByText(THE_BANNER)).not.toBeInTheDocument()
  })

  it('lets the super administrator through in a member’s place', async () => {
    useImpersonation
      .getState()
      .start({ id: '0190a1c0-0000-7000-8000-0000000000aa', loginEmail: 'grace@babbage.example' })
    theApiAnswers(myAccount(true))

    await renderTheSpaAt('/settings/profile')

    expect(await myProfileOpens()).toBeInTheDocument()
    expect(screen.queryByText(THE_BANNER)).not.toBeInTheDocument()
  })
})
