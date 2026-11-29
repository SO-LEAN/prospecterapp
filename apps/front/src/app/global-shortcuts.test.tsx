import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The shortcuts of every page of the shell, on the SPA's routes. */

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

/** My account, which offers the campaigns. */
const me: Account = {
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: {
    self: { href: '/api/me', method: 'GET' },
    campaigns: { href: '/api/campaigns', method: 'GET' },
  },
}

const anEmptyDashboard = {
  organizationName: 'Babbage & Co',
  markers: [],
  stats: {
    activeOrganizations: 0,
    locatedOrganizations: 0,
    contacts: 0,
    exchanges: 0,
    exchangesThisMonth: 0,
  },
}

/** The API serves my account, the shell's reads and the given answers, by path and query or by path. */
function theApiAnswers(answers: Record<string, unknown> = {}) {
  theApi.mockImplementation(async (input) => {
    const url = new URL((input as Request).url)
    const read: Record<string, unknown> = {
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
      '/api/me/day': { today: [], next: [], _links: { self: { href: '/api/me/day', method: 'GET' } } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/dashboard': anEmptyDashboard,
      ...answers,
    }
    return Response.json(
      read[`${url.pathname}${url.search}`] ?? read[url.pathname] ?? { items: [], _links: {} },
    )
  })
}

/** A page of the shell, once its navigation shows. */
async function theShellAt(path: string) {
  const router = await renderTheSpaAt(path)
  await screen.findByRole('navigation', { name: 'Navigation principale' })
  return router
}

describe('the global shortcuts', () => {
  afterEach(() => theApi.mockReset())

  it.each([
    ['a', '/'],
    ['o', '/organizations'],
    ['c', '/contacts'],
    ['k', '/calendar'],
    ['m', '/campaigns'],
    ['r', '/settings/profile'],
  ])('lead G then %s to %s', async (letter, path) => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')

    await userEvent.keyboard(`g${letter}`)

    await waitFor(() => expect(router.state.location.pathname).toBe(path))
  })

  it('leads nowhere while I type in a field', async () => {
    theApiAnswers()
    const router = await theShellAt('/organizations')
    const field = await screen.findByRole('searchbox')

    await userEvent.type(field, 'gc')

    expect(field).toHaveValue('gc')
    expect(router.state.location.pathname).toBe('/organizations')
  })

  it.each([
    ['another key between G and the letter', 'gxc'],
    ['G held with Alt', '{Alt>}g{/Alt}c'],
    ['G held with Ctrl', '{Control>}g{/Control}c'],
    ['G held with ⌘', '{Meta>}g{/Meta}c'],
  ])('leads nowhere on %s', async (_, keys) => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')

    await userEvent.keyboard(keys)

    expect(router.state.location.pathname).toBe('/settings/reminders')
  })
})
