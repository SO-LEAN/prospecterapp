import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { ContactInList } from '@/features/contacts/queries'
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
  tags: {
    own: ['#DECIDEUR'],
    inherited: [{ name: '#GRAND_EST', from: [], geographic: true }],
    automatic: ['#EMAIL', '#PHONE'],
  },
  contact: { href: `/api/contacts/${NICOLAS}`, method: 'GET' },
}

/** The contacts the API finds for each text searched. Any other text finds Nicolas. */
function theApiAnswers(found: Record<string, ContactInList[]> = {}) {
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input))
    const searched = url.searchParams.get('q') ?? ''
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
      '/api/contacts': {
        items: found[searched] ?? [nicolas],
        _links: {
          self: { href: '/api/contacts', method: 'GET' },
          search: { href: '/api/contacts', method: 'GET' },
          searchByTags: { href: '/api/tagged-contacts', method: 'GET' },
        },
      },
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
}

describe('my contacts as a table', () => {
  afterEach(() => theApi.mockReset())

  it('folds on each row the tags that Prospecter sets, as the list gives them', async () => {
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

  it('offers to clear a search that finds no contact, which lists them all again', async () => {
    theApiAnswers({ zzz: [] })
    await renderTheSpaAt('/contacts?q=zzz')

    expect(await screen.findByText('Aucun contact ne correspond à « zzz ».')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Effacer la recherche' }))

    expect(await screen.findByRole('link', { name: 'Nicolas Bonnet' })).toBeInTheDocument()
    expect(screen.getByRole('searchbox')).toHaveValue('')
  })
})
