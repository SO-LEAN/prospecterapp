import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact, ContactInList } from '@/features/contacts/queries'
import type { ContactTags, SuggestedTags } from '@/features/tags/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The contacts that carry every chosen tag, on the SPA's routes. The URL keeps the filter, and the page shows the count. */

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

const ADA = '0190a1c0-0000-7000-8000-000000000001'
const GRACE = '0190a1c0-0000-7000-8000-000000000002'
const LINUS = '0190a1c0-0000-7000-8000-000000000003'

const me: Account = {
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const inList = (id: string, firstName: string, lastName: string): ContactInList => ({
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id,
  name: { firstName, lastName },
  title: 'x',
  jobTitle: null,
  contactDetails: { links: [] },
  masked: false,
  organizations: [],
  tags: { own: ['#IT_SERVICES_FIRM'], inherited: [], automatic: [], toAttach: false },
  _links: { self: { href: `/api/contacts/${id}`, method: 'GET' } },
})

const ada = inList(ADA, 'Ada', 'Lovelace')
const grace = inList(GRACE, 'Grace', 'Hopper')
const linus = inList(LINUS, 'Linus', 'Torvalds')

const suggested: SuggestedTags = {
  families: [{ family: 'organizationType', tags: ['#IT_SERVICES_FIRM'] }],
  own: [],
  automatic: ['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN'],
  geographic: [],
  ofOrganizations: [],
}

/** Who carries which tags. The API returns the contacts that carry every requested tag, newest first, with their count. */
const TAGGED: Record<string, ContactInList[]> = {
  IT_SERVICES_FIRM: [grace, ada],
  'IT_SERVICES_FIRM,EMAIL': [ada],
  EMAIL: [ada],
}

const theCard: Contact = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: ADA,
  revision: 1,
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'x',
  contactDetails: { email: 'ada@acme.test', phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: {
    self: { href: `/api/contacts/${ADA}`, method: 'GET' },
    tags: { href: `/api/contacts/${ADA}/tags`, method: 'GET' },
  },
}

const itsTags: ContactTags = {
  tags: [],
  inherited: [{ name: '#IT_SERVICES_FIRM', from: [], geographic: false }],
  automatic: ['#EMAIL'],
  _links: {
    self: { href: `/api/contacts/${ADA}/tags`, method: 'GET' },
    tag: { href: `/api/contacts/${ADA}/tags`, method: 'POST' },
  },
}

/** The API serves my account, the full contact list, the tagged contacts, the suggested tags and Ada's card. */
function theApiAnswers() {
  const tagsAsked: string[] = []
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input))
    if (url.pathname === '/api/tagged-contacts') {
      const tags = url.searchParams.get('tags') ?? ''
      tagsAsked.push(tags)
      const found = TAGGED[tags] ?? []
      return Response.json({
        items: found,
        found: found.length,
        _links: { self: { href: `/api/tagged-contacts?tags=${tags}`, method: 'GET' } },
      })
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
      '/api/me/day': {
        today: [],
        next: [],
        upcoming: 0,
        _links: { self: { href: '/api/me/day', method: 'GET' } },
      },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/contacts': {
        items: [linus, grace, ada],
        _links: {
          self: { href: '/api/contacts', method: 'GET' },
          search: { href: '/api/contacts', method: 'GET' },
          searchByTags: { href: '/api/tagged-contacts', method: 'GET' },
        },
      },
      '/api/tags': suggested,
      [`/api/contacts/${ADA}`]: theCard,
      [`/api/contacts/${ADA}/tags`]: itsTags,
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
  return tagsAsked
}

const namesListed = () =>
  screen.getAllByRole('link', { name: /Lovelace|Hopper|Torvalds/ }).map((link) => link.textContent)

describe('my contacts by their tags', () => {
  afterEach(() => theApi.mockReset())

  it('lists the contacts carrying the tags of the url, and says how many there are', async () => {
    const tagsAsked = theApiAnswers()

    await renderTheSpaAt('/contacts?tags=IT_SERVICES_FIRM')

    expect(await screen.findByText('2 contacts trouvés')).toBeInTheDocument()
    expect(namesListed()).toEqual(['Grace Hopper', 'Ada Lovelace'])
    expect(
      within(screen.getByRole('list', { name: 'Tags choisis' })).getByText('#IT_SERVICES_FIRM'),
    ).toBeInTheDocument()
    expect(tagsAsked).toContain('IT_SERVICES_FIRM')
  })

  it('narrows the list to the contacts carrying every tag added, the automatic ones proposed too', async () => {
    const tagsAsked = theApiAnswers()
    const router = await renderTheSpaAt('/contacts?tags=IT_SERVICES_FIRM')
    await screen.findByText('2 contacts trouvés')

    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.type(await screen.findByRole('combobox', { name: 'Tag' }), 'mail')
    await userEvent.click(await screen.findByRole('option', { name: '#EMAIL' }))

    expect(await screen.findByText('1 contact trouvé')).toBeInTheDocument()
    expect(namesListed()).toEqual(['Ada Lovelace'])
    expect(router.state.location.search.tags).toBe('IT_SERVICES_FIRM,EMAIL')
    expect(tagsAsked).toContain('IT_SERVICES_FIRM,EMAIL')
  })

  it('says when no contact carries every chosen tag', async () => {
    theApiAnswers()

    await renderTheSpaAt('/contacts?tags=IT_SERVICES_FIRM,MALT')

    expect(await screen.findByText('Aucun contact ne porte tous les tags choisis.')).toBeInTheDocument()
  })

  it('widens the list as a tag is taken off, to the whole list once none is left', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts?tags=IT_SERVICES_FIRM')
    await screen.findByText('2 contacts trouvés')

    await userEvent.click(screen.getByRole('button', { name: 'Retirer le filtre #IT_SERVICES_FIRM' }))

    await waitFor(() => expect(namesListed()).toEqual(['Linus Torvalds', 'Grace Hopper', 'Ada Lovelace']))
    expect(screen.queryByText(/trouvés?$/)).not.toBeInTheDocument()
    expect(router.state.location.search.tags ?? '').toBe('')
  })

  it('leaves the search by text aside while tags are chosen', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts?q=hop')
    await screen.findByRole('searchbox')

    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))

    await screen.findByText('2 contacts trouvés')
    expect(router.state.location.search).toMatchObject({ tags: 'IT_SERVICES_FIRM', q: '' })
  })

  it('opens the list of the contacts carrying a tag pressed on the card of a contact', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('link', { name: '#EMAIL' }))

    expect(await screen.findByText('1 contact trouvé')).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/contacts')
    expect(router.state.location.search.tags).toBe('EMAIL')
  })
})
