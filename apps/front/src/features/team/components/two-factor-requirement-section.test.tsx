import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mutationsToastingTheirRefusals } from '@/app/query-client'
import type { Account } from '@/features/account/mutations'
import { accountQuery } from '@/features/account/queries'
import { Toaster } from '@/shared/ui/sonner'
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

/** The body of the requirement the API received. */
async function theRequirementSent() {
  const request = theApi.mock.calls.map(([sent]) => sent as Request).find(({ method }) => method === 'PUT')
  if (!request) throw new Error('No requirement sent')

  return { path: new URL(request.url).pathname, body: await request.json() }
}

describe('TwoFactorRequirementSection', () => {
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

  it('offers no change to a member whose account does not link it', () => {
    renderTheRequirement(anAccount(false))

    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('requires it for every member, then keeps the account the API answers', async () => {
    theApi.mockResolvedValue(Response.json(anAccount(true, { requireTwoFactor: REQUIRE })))
    const user = renderTheRequirement(anAccount(false, { requireTwoFactor: REQUIRE }))

    await user.click(screen.getByRole('button', { name: 'Exiger pour tous les membres' }))

    expect(await theRequirementSent()).toEqual({
      path: '/api/me/two-factor-requirement',
      body: { required: true },
    })
    await vi.waitFor(() =>
      expect(theCache.getQueryData(accountQuery().queryKey)).toEqual(
        anAccount(true, { requireTwoFactor: REQUIRE }),
      ),
    )
  })

  it('no longer requires it, once required', async () => {
    theApi.mockResolvedValue(Response.json(anAccount(false, { requireTwoFactor: REQUIRE })))
    const user = renderTheRequirement(anAccount(true, { requireTwoFactor: REQUIRE }))

    await user.click(screen.getByRole('button', { name: 'Ne plus exiger' }))

    expect(await theRequirementSent()).toEqual({
      path: '/api/me/two-factor-requirement',
      body: { required: false },
    })
  })
})
