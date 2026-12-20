import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** « Déjà dans votre base ? » on the creation pages of the SPA, the API identifying what the member types. */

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

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a001'
const NICOLAS = '0190a1c0-0000-7000-8000-00000000c001'

/** The note's title, its question mark after a narrow no-break space. */
const ALREADY_KNOWN = /^Déjà dans votre base\s\?$/

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    startProspecting: { href: '/api/organizations', method: 'POST' },
    collect: { href: '/api/contacts', method: 'POST' },
  },
}

/** The API knows Safran SA and Nicolas Bonnet, whatever the clues. */
function theApiKnowsSafranAndNicolas() {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL((input as Request).url)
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
      '/api/me/day': {
        today: [],
        next: [],
        upcoming: 0,
        _links: { self: { href: '/api/me/day', method: 'GET' } },
      },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/tags': { families: [], own: [], automatic: [] },
      '/api/identifications': {
        persons: [{ status: 'known', candidates: [{ id: NICOLAS, name: 'Nicolas Bonnet' }] }],
        organizations: [{ status: 'known', candidates: [{ id: SAFRAN, name: 'Safran SA' }] }],
      },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

describe('« Déjà dans votre base ? » on the creation pages', () => {
  afterEach(() => theApi.mockReset())

  it('names the known organization in « Nouvelle organisation »', async () => {
    theApiKnowsSafranAndNicolas()
    await renderTheSpaAt('/organizations/new')

    await userEvent.type(await screen.findByLabelText(/^Site web/), 'safran-group.com')

    await screen.findByRole('note', { name: ALREADY_KNOWN }, { timeout: 3_000 })
    expect(screen.getByRole('link', { name: 'Safran SA' })).toHaveAttribute(
      'href',
      `/organizations/${SAFRAN}`,
    )
  })

  it('names the known person in « Nouveau contact »', async () => {
    theApiKnowsSafranAndNicolas()
    await renderTheSpaAt('/contacts/new')

    await userEvent.type(await screen.findByLabelText('E-mail'), 'n.bonnet@safran.test')

    await screen.findByRole('note', { name: ALREADY_KNOWN }, { timeout: 3_000 })
    expect(screen.getByRole('link', { name: 'Nicolas Bonnet' })).toHaveAttribute(
      'href',
      `/contacts/${NICOLAS}`,
    )
  })
})
