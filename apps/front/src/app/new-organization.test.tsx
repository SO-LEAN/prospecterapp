import { screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** « Nouvelle organisation » opened directly, from a bookmark, on the SPA's routes. */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => 'an access token',
    renewedAccessToken: async () => null,
    signOut: async () => {},
    signOutEverywhere: async () => {},
  },
}))

/** A member whose account does not offer to start prospecting: they do not prospect. */
const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

/** The API serves my account and the shell's reads. It records what the SPA sends. */
function theApiAnswers() {
  const sent: string[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (request.method !== 'GET') sent.push(`${request.method} ${pathname}`)
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': {
        connections: [],
        _links: { self: { href: '/api/me/connections', method: 'GET' } },
      },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: '/api/me/reminders', method: 'GET' } },
      },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
  return sent
}

describe('« Nouvelle organisation » opened directly', () => {
  afterEach(() => theApi.mockReset())

  it('says that the member may not start prospecting, and shows no form, when my account does not offer it', async () => {
    const sent = theApiAnswers()
    await renderTheSpaAt('/organizations/new')

    expect(
      await screen.findByText('Vous ne pouvez pas commencer à prospecter une organisation.'),
    ).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Commencer à prospecter' })).toBeInTheDocument()
    expect(screen.queryByLabelText('Raison sociale')).not.toBeInTheDocument()
    expect(sent).toEqual([])
  })
})
