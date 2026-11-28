import { screen, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { ContactInList } from '@/features/contacts/queries'
import type { SuggestedTags } from '@/features/tags/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The contacts list on the SPA's routes: a table whose rows fold the tags that Prospecter sets by itself. */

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

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'

const me: Account = {
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const nicolas: ContactInList = {
  id: NICOLAS,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  title: 'x',
  jobTitle: 'Engineering Manager',
  contactDetails: { email: 'n.bonnet@safran.test', phoneNumber: '+33 6 12 00 00 00', links: [] },
  masked: false,
  organizations: [],
  tags: ['#DECIDEUR', '#EMAIL', '#GRAND_EST', '#PHONE'],
  contact: { href: `/api/contacts/${NICOLAS}`, method: 'GET' },
}

const suggested: SuggestedTags = {
  families: [{ family: 'relationship', tags: ['#DECIDEUR'] }],
  own: [],
  automatic: ['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN', '#GRAND_EST'],
}

function theApiAnswers({ tagsFail = false } = {}) {
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input))
    if (tagsFail && url.pathname === '/api/tags') {
      return Response.json({ title: 'Internal Server Error' }, { status: 500 })
    }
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
      '/api/me/day': { today: [], next: [], _links: { self: { href: '/api/me/day', method: 'GET' } } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/contacts': {
        items: [nicolas],
        _links: {
          self: { href: '/api/contacts', method: 'GET' },
          searchByTags: { href: '/api/tagged-contacts', method: 'GET' },
        },
      },
      '/api/tags': suggested,
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
}

describe('my contacts as a table', () => {
  afterEach(() => theApi.mockReset())

  it('folds the tags that Prospecter sets from the first rows shown, as the tags proposed to my account name them', async () => {
    theApiAnswers()

    await renderTheSpaAt('/contacts')

    const row = (await screen.findByRole('link', { name: 'Nicolas Bonnet' })).closest('tr') as HTMLElement
    expect(within(row).getByRole('button', { name: 'Voir les 3 tags automatiques' })).toBeInTheDocument()
    expect(within(row).getByRole('link', { name: '#DECIDEUR' })).toBeInTheDocument()
    expect(within(row).getByRole('link', { name: 'Écrire à Nicolas Bonnet' })).toHaveAttribute(
      'href',
      'mailto:n.bonnet@safran.test',
    )
  })

  it('still lists my contacts when the tags proposed to my account cannot be read, their tags unfolded', async () => {
    theApiAnswers({ tagsFail: true })

    await renderTheSpaAt('/contacts')

    const row = (await screen.findByRole('link', { name: 'Nicolas Bonnet' })).closest('tr') as HTMLElement
    expect(within(row).getByRole('link', { name: '#EMAIL' })).toBeInTheDocument()
  })
})
