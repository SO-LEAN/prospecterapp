import { act, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { AuthenticatorAppSetup } from '@/shared/auth/session'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** « Réglages › Connexion »: a member adds a code from an authenticator app to their password, on the user pool. */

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

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: link('/api/me', 'GET') },
}

const mySignIn = { loginEmail: 'grace@babbage.example', _links: { self: link('/api/me/sign-in', 'GET') } }

function theApiAnswers() {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/sign-in': mySignIn,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections', 'GET') } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

async function openTheSettings() {
  await renderTheSpaAt('/settings/sign-in')
  await screen.findByText(mySignIn.loginEmail)
}

const SETUP: AuthenticatorAppSetup = {
  secret: 'JBSWY3DPEHPK3PXP',
  setupUri: 'otpauth://totp/Prospecter:grace@babbage.example?secret=JBSWY3DPEHPK3PXP&issuer=Prospecter',
}

/** The global toast's message for a failure that no form shows. */
const THE_NETWORK_TOAST = 'Impossible de joindre le serveur. Vérifiez votre connexion.'

const theSection = () => screen.findByRole('region', { name: 'Double authentification' })

async function startTurningItOn() {
  await openTheSettings()
  await userEvent.click(within(await theSection()).getByRole('button', { name: 'Activer' }))
}

async function turnItOnWith(code: string) {
  await startTurningItOn()
  await userEvent.type(await screen.findByLabelText('Code de l’application d’authentification'), code)
  await userEvent.click(screen.getByRole('button', { name: 'Activer la double authentification' }))
}

async function turnItOff() {
  theUserPool.authenticatorAppIsOn.mockResolvedValue(true)
  await openTheSettings()
  await userEvent.click(within(await theSection()).getByRole('button', { name: 'Désactiver' }))
  const confirmation = await screen.findByRole('dialog', { name: 'Désactiver la double authentification ?' })
  await userEvent.click(within(confirmation).getByRole('button', { name: 'Désactiver' }))
}

describe('my authenticator app', () => {
  beforeEach(() => {
    theApiAnswers()
    theUserPool.authenticatorAppIsOn.mockResolvedValue(false)
    theUserPool.associateAuthenticatorApp.mockResolvedValue(SETUP)
    theUserPool.turnAuthenticatorAppOn.mockImplementation(async () => {
      theUserPool.authenticatorAppIsOn.mockResolvedValue(true)
    })
    theUserPool.turnAuthenticatorAppOff.mockImplementation(async () => {
      theUserPool.authenticatorAppIsOn.mockResolvedValue(false)
    })
  })

  afterEach(() => {
    act(() => toast.dismiss())
    theApi.mockReset()
    vi.clearAllMocks()
  })

  it('says my sign-in asks for my password alone while the app is off', async () => {
    await openTheSettings()

    const section = await screen.findByRole('region', { name: 'Double authentification' })
    expect(section).toHaveTextContent('Désactivée : la connexion ne demande que votre mot de passe.')
  })

  it('says my sign-in asks for the code of my app too once it is on', async () => {
    theUserPool.authenticatorAppIsOn.mockResolvedValue(true)

    await openTheSettings()

    const section = await screen.findByRole('region', { name: 'Double authentification' })
    expect(section).toHaveTextContent('Activée : la connexion demande aussi le code de votre application.')
    expect(section).not.toHaveTextContent('Désactivée')
  })

  it('shows the QR code of my login email and its secret, to add Prospecter to my app', async () => {
    await startTurningItOn()

    expect(theUserPool.associateAuthenticatorApp).toHaveBeenCalledWith('grace@babbage.example')
    expect(
      await screen.findByRole('img', { name: 'QR code à scanner avec votre application' }),
    ).toHaveAttribute('src', `data:image/png;base64,${btoa(SETUP.setupUri)}`)
    expect(screen.getByText(SETUP.secret)).toBeInTheDocument()
  })

  it("breaks the secret anywhere, so that it fits a phone's width", async () => {
    await startTurningItOn()

    expect(await screen.findByText(SETUP.secret)).toHaveClass('break-all')
  })

  it('asks me to type the secret in my app when it cannot scan the QR code', async () => {
    await startTurningItOn()

    expect((await screen.findByText(SETUP.secret)).parentElement).toHaveTextContent(
      `Ou saisissez cette clé dans l’application : ${SETUP.secret}`,
    )
  })

  it('turns it on with the first code of my app, and says so', async () => {
    await turnItOnWith('123456')

    expect(await screen.findByText('Double authentification activée')).toBeInTheDocument()
    expect(theUserPool.turnAuthenticatorAppOn).toHaveBeenCalledWith('123456')
    expect(await theSection()).toHaveTextContent(
      'Activée : la connexion demande aussi le code de votre application.',
    )
    expect(screen.queryByLabelText('Code de l’application d’authentification')).not.toBeInTheDocument()
  })

  it.each(['EnableSoftwareTokenMFAException', 'CodeMismatchException'])(
    'refuses a wrong first code (%s) on its field, still off, and lets me try another one',
    async (refusal) => {
      theUserPool.turnAuthenticatorAppOn.mockRejectedValueOnce({ code: refusal, message: 'Code mismatch' })

      await turnItOnWith('000000')

      const field = await screen.findByLabelText('Code de l’application d’authentification')
      await vi.waitFor(() => expect(field).toHaveAccessibleDescription('Code incorrect : réessayez.'))
      expect(field).toHaveValue('')
      expect(field).toHaveFocus()
      expect(await theSection()).toHaveTextContent('Désactivée')

      await userEvent.type(field, '123456')
      await userEvent.click(screen.getByRole('button', { name: 'Activer la double authentification' }))

      expect(await screen.findByText('Double authentification activée')).toBeInTheDocument()
      expect(theUserPool.associateAuthenticatorApp).toHaveBeenCalledOnce()
    },
  )

  it('asks for the six digits of my app before reaching the user pool', async () => {
    await turnItOnWith('12345')

    expect(
      await screen.findByLabelText('Code de l’application d’authentification'),
    ).toHaveAccessibleDescription('Saisissez les six chiffres de votre application.')
    expect(theUserPool.turnAuthenticatorAppOn).not.toHaveBeenCalled()
  })

  it('says turning it on failed when the user pool cannot be reached, my app still off', async () => {
    theUserPool.turnAuthenticatorAppOn.mockRejectedValueOnce(new TypeError('Failed to fetch'))

    await turnItOnWith('123456')

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'L’activation de la double authentification a échoué, réessayez.',
    )
    expect(screen.queryByText(THE_NETWORK_TOAST)).not.toBeInTheDocument()
    expect(await theSection()).toHaveTextContent('Désactivée')
  })

  it('asks to wait after too many attempts, above the form', async () => {
    theUserPool.turnAuthenticatorAppOn.mockRejectedValueOnce({
      code: 'TooManyRequestsException',
      message: 'Too many requests',
    })

    await turnItOnWith('123456')

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Trop de tentatives échouées : réessayez dans une minute.',
    )
  })

  it('lets me give up before the first code, my app still off', async () => {
    await startTurningItOn()

    await userEvent.click(await screen.findByRole('button', { name: 'Annuler' }))

    expect(screen.queryByLabelText('Code de l’application d’authentification')).not.toBeInTheDocument()
    expect(within(await theSection()).getByRole('button', { name: 'Activer' })).toBeInTheDocument()
    expect(theUserPool.turnAuthenticatorAppOn).not.toHaveBeenCalled()
  })

  it('turns it off once I confirm, so my sign-in asks for my password alone', async () => {
    await turnItOff()

    expect(await screen.findByText('Double authentification désactivée')).toBeInTheDocument()
    expect(theUserPool.turnAuthenticatorAppOff).toHaveBeenCalledOnce()
    expect(await theSection()).toHaveTextContent(
      'Désactivée : la connexion ne demande que votre mot de passe.',
    )
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('says turning it off failed when the user pool cannot be reached, my app still on', async () => {
    theUserPool.turnAuthenticatorAppOff.mockRejectedValueOnce(new TypeError('Failed to fetch'))

    await turnItOff()

    const confirmation = screen.getByRole('dialog', { name: 'Désactiver la double authentification ?' })
    expect(await within(confirmation).findByRole('alert')).toHaveTextContent(
      'La désactivation de la double authentification a échoué, réessayez.',
    )
    expect(screen.queryByText(THE_NETWORK_TOAST)).not.toBeInTheDocument()

    await userEvent.click(within(confirmation).getByRole('button', { name: 'Annuler' }))

    expect(await theSection()).toHaveTextContent('Activée')
  })

  it('forgets a failure to turn it off when I confirm again later', async () => {
    theUserPool.turnAuthenticatorAppOff.mockRejectedValueOnce(new TypeError('Failed to fetch'))
    await turnItOff()
    const failed = screen.getByRole('dialog', { name: 'Désactiver la double authentification ?' })
    await within(failed).findByRole('alert')
    await userEvent.click(within(failed).getByRole('button', { name: 'Annuler' }))

    await userEvent.click(within(await theSection()).getByRole('button', { name: 'Désactiver' }))

    const confirmation = await screen.findByRole('dialog', {
      name: 'Désactiver la double authentification ?',
    })
    expect(within(confirmation).queryByRole('alert')).not.toBeInTheDocument()
  })

  it('lets me press « Activer » once while the user pool prepares my app', async () => {
    theUserPool.associateAuthenticatorApp.mockReturnValue(new Promise(() => {}))

    await startTurningItOn()

    expect(within(await theSection()).getByRole('button', { name: 'Activer' })).toBeDisabled()
  })

  it('lets me send my first code once while the user pool checks it', async () => {
    theUserPool.turnAuthenticatorAppOn.mockReturnValue(new Promise(() => {}))

    await turnItOnWith('123456')

    expect(screen.getByRole('button', { name: 'Activer la double authentification' })).toBeDisabled()
  })

  it('lets me confirm once while the user pool turns it off', async () => {
    theUserPool.turnAuthenticatorAppOff.mockReturnValue(new Promise(() => {}))

    await turnItOff()

    const confirmation = screen.getByRole('dialog', { name: 'Désactiver la double authentification ?' })
    expect(within(confirmation).getByRole('button', { name: 'Désactiver' })).toBeDisabled()
  })
})
