import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mutationsToastingTheirRefusals } from '@/app/query-client'
import { useImpersonation } from '@/shared/auth/impersonation'
import { Toaster } from '@/shared/ui/sonner'
import type { Account } from '../mutations'
import { accountQuery, authenticatorAppQuery } from '../queries'
import { TwoFactorRequirementSection } from './two-factor-requirement-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

const myAuthenticatorAppIsOn = vi.hoisted(() => vi.fn<() => Promise<boolean>>())

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => null,
    renewedAccessToken: async () => null,
    authenticatorAppIsOn: myAuthenticatorAppIsOn,
  },
}))

beforeEach(() => myAuthenticatorAppIsOn.mockResolvedValue(true))
afterEach(() => {
  theApi.mockReset()
  useImpersonation.getState().stop()
})

const REQUIRE = { href: '/api/me/two-factor-requirement', method: 'PUT' }
const STOP_REQUIRING = { href: '/api/me/two-factor-requirement', method: 'DELETE' }
const AN_ADMINISTRATORS_LINKS = { requireTwoFactor: REQUIRE, stopRequiringTwoFactor: STOP_REQUIRING }

const anAccount = (twoFactorRequired: boolean, links: Partial<Account['_links']> = {}): Account => ({
  name: { firstName: 'Camille', lastName: 'Martin' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'SOLEAN IT' } },
  twoFactorRequired,
  _links: { self: { href: '/api/me', method: 'GET' }, ...links },
})

let theCache: QueryClient

function renderTheRequirement(account: Account) {
  theCache = new QueryClient({ mutationCache: mutationsToastingTheirRefusals() })
  render(
    <QueryClientProvider client={theCache}>
      <TwoFactorRequirementSection account={account} />
      <Toaster />
    </QueryClientProvider>,
  )
  return userEvent.setup()
}

/** The request that changed the requirement: its method and path. */
function theChangeSent() {
  const request = theApi.mock.calls.map(([sent]) => sent as Request).at(-1)
  if (!request) throw new Error('No change sent')

  return `${request.method} ${new URL(request.url).pathname}`
}

describe('TwoFactorRequirementSection', () => {
  it('says what two-factor authentication asks for', () => {
    renderTheRequirement(anAccount(false))

    expect(
      screen.getByText('Le code d’une application d’authentification, demandé après le mot de passe.'),
    ).toBeInTheDocument()
  })

  it('says that each member chooses while the account does not require it', () => {
    renderTheRequirement(anAccount(false))

    expect(
      screen.getByText('Chaque membre choisit d’activer ou non la double authentification.'),
    ).toBeInTheDocument()
  })

  it('says that every member signs in with a second factor while the account requires it', () => {
    renderTheRequirement(anAccount(true))

    expect(
      screen.getByText('Chaque membre se connecte avec un code de son application d’authentification.'),
    ).toBeInTheDocument()
  })

  it('offers no requirement to a member whose account does not link it', () => {
    renderTheRequirement(anAccount(false, { stopRequiringTwoFactor: STOP_REQUIRING }))

    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('asks to confirm the requirement, and says what the members without it will do', async () => {
    const user = renderTheRequirement(anAccount(false, AN_ADMINISTRATORS_LINKS))

    await user.click(screen.getByRole('button', { name: 'Exiger pour tous les membres' }))

    const confirmation = screen.getByRole('dialog', {
      name: 'Exiger la double authentification pour tous les membres ?',
    })
    expect(confirmation).toHaveAccessibleDescription(
      'Les membres sans double authentification devront l’activer avant de continuer.',
    )
    expect(theApi).not.toHaveBeenCalled()
  })

  it('tells me that I turn it on at once when my own authenticator app is off', async () => {
    myAuthenticatorAppIsOn.mockResolvedValue(false)
    const user = renderTheRequirement(anAccount(false, AN_ADMINISTRATORS_LINKS))

    await user.click(screen.getByRole('button', { name: 'Exiger pour tous les membres' }))

    expect(
      await screen.findByText('Vous ne l’avez pas activée : vous devrez l’activer tout de suite.'),
    ).toBeInTheDocument()
  })

  it('tells me nothing about my own authenticator app once it is on', async () => {
    const user = renderTheRequirement(anAccount(false, AN_ADMINISTRATORS_LINKS))

    await user.click(screen.getByRole('button', { name: 'Exiger pour tous les membres' }))

    await vi.waitFor(() => expect(theCache.getQueryData(authenticatorAppQuery().queryKey)).toBe(true))
    expect(screen.queryByText(/vous devrez l’activer tout de suite/)).not.toBeInTheDocument()
  })

  it('tells the super administrator in a member’s place nothing about their own authenticator app', async () => {
    myAuthenticatorAppIsOn.mockResolvedValue(false)
    useImpersonation.getState().start({ id: 'a-member', loginEmail: 'camille.martin@example.com' })
    const user = renderTheRequirement(anAccount(false, AN_ADMINISTRATORS_LINKS))

    await user.click(screen.getByRole('button', { name: 'Exiger pour tous les membres' }))

    expect(screen.getByRole('dialog')).toBeInTheDocument()
    expect(myAuthenticatorAppIsOn).not.toHaveBeenCalled()
    expect(screen.queryByText(/vous devrez l’activer tout de suite/)).not.toBeInTheDocument()
  })

  it('requires it for every member once confirmed, then keeps the account the API answers', async () => {
    theApi.mockResolvedValue(Response.json(anAccount(true, AN_ADMINISTRATORS_LINKS)))
    const user = renderTheRequirement(anAccount(false, AN_ADMINISTRATORS_LINKS))

    await user.click(screen.getByRole('button', { name: 'Exiger pour tous les membres' }))
    await user.click(screen.getByRole('button', { name: 'Exiger' }))

    await vi.waitFor(() => expect(theChangeSent()).toBe('PUT /api/me/two-factor-requirement'))
    await vi.waitFor(() =>
      expect(theCache.getQueryData(accountQuery().queryKey)).toEqual(
        anAccount(true, AN_ADMINISTRATORS_LINKS),
      ),
    )
  })

  it('changes nothing when the requirement is cancelled', async () => {
    const user = renderTheRequirement(anAccount(false, AN_ADMINISTRATORS_LINKS))

    await user.click(screen.getByRole('button', { name: 'Exiger pour tous les membres' }))
    await user.click(screen.getByRole('button', { name: 'Annuler' }))

    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
  })

  it('stops requiring it, once required', async () => {
    theApi.mockResolvedValue(Response.json(anAccount(false, AN_ADMINISTRATORS_LINKS)))
    const user = renderTheRequirement(anAccount(true, AN_ADMINISTRATORS_LINKS))

    await user.click(screen.getByRole('button', { name: 'Ne plus exiger' }))

    await vi.waitFor(() => expect(theChangeSent()).toBe('DELETE /api/me/two-factor-requirement'))
  })

  it('offers no stop to a member whose account does not link it', () => {
    renderTheRequirement(anAccount(true, { requireTwoFactor: REQUIRE }))

    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })
})
