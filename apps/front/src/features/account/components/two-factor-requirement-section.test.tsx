import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mutationsToastingTheirRefusals } from '@/app/query-client'
import { Toaster } from '@/shared/ui/sonner'
import type { Account } from '../mutations'
import { accountQuery } from '../queries'
import { TwoFactorRequirementSection } from './two-factor-requirement-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

afterEach(() => theApi.mockReset())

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

  it('requires it for every member, then keeps the account the API answers', async () => {
    theApi.mockResolvedValue(Response.json(anAccount(true, AN_ADMINISTRATORS_LINKS)))
    const user = renderTheRequirement(anAccount(false, AN_ADMINISTRATORS_LINKS))

    await user.click(screen.getByRole('button', { name: 'Exiger pour tous les membres' }))

    await vi.waitFor(() => expect(theChangeSent()).toBe('PUT /api/me/two-factor-requirement'))
    await vi.waitFor(() =>
      expect(theCache.getQueryData(accountQuery().queryKey)).toEqual(
        anAccount(true, AN_ADMINISTRATORS_LINKS),
      ),
    )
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
