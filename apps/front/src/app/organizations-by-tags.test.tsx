import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { OrganizationInList } from '@/features/organizations/queries'
import type { SuggestedTags } from '@/features/tags/queries'
import type { MapMarker } from '@/shared/ui/map/geo-map'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * The organizations that carry every chosen tag, on the SPA's routes, in the list or on the map. The URL keeps the
 * filter and the view, and the page shows the count.
 */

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

/** The markers by their name. */
vi.mock('@/shared/ui/map/geo-map', () => ({
  GeoMap: ({ markers }: { markers: MapMarker[]; renderPopup?: (marker: MapMarker) => ReactNode }) => (
    <ul aria-label="Carte">
      {markers.map((marker) => (
        <li key={marker.id}>{marker.label}</li>
      ))}
    </ul>
  ),
}))

const located = (index: number, name: string): OrganizationInList => ({
  id: `0190a1c0-0000-7000-8000-${String(index).padStart(12, '0')}`,
  name,
  location: { latitude: 48.58, longitude: 7.75 },
  possibleDuplicates: [],
  contacts: 0,
  contactsFound: [],
  tags: { own: ['#IT_SERVICES_FIRM'], automatic: [] },
})

/** Where my account stands with an organization: its status, and an e-mail sent as its last exchange once contacted. */
const followedUp = (
  organization: OrganizationInList,
  prospectingStatus: 'neverContacted' | 'contacted',
): OrganizationInList => ({
  ...organization,
  followUp: {
    lastExchange:
      prospectingStatus === 'contacted' ? { at: '2026-11-08T09:00:00+00:00', channel: 'email' } : null,
    nextExchange: null,
    openToDos: 0,
    nextToDoDueOn: null,
    prospectingStatus,
    temperature: 'none',
  },
})

const safran = followedUp(located(1, 'Safran SA'), 'neverContacted')
const acme = followedUp(located(2, 'ACME'), 'contacted')
const globex = located(3, 'Globex')

const suggested: SuggestedTags = {
  families: [{ family: 'organizationType', tags: ['#REFERRAL_PARTNER', '#IT_SERVICES_FIRM'] }],
  own: ['#SALON_2026'],
  automatic: ['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN', '#67', '#GRAND_EST'],
  geographic: ['#67', '#GRAND_EST'],
  ofOrganizations: ['#NEVER_CONTACTED', '#CONTACTED', '#IN_CONVERSATION', '#CUSTOMER', '#67', '#GRAND_EST'],
}

/** Who carries which tags. The API returns the organizations that carry every requested tag, newest first, with their count. */
const TAGGED: Record<string, OrganizationInList[]> = {
  IT_SERVICES_FIRM: [acme, safran],
  'IT_SERVICES_FIRM,67': [acme],
  '67': [acme],
  SALON_2026: [acme],
}

/** The slice that follows the first one, for the tags whose organizations come in two slices. */
const NEXT_TAGGED: Record<string, OrganizationInList[]> = { SALON_2026: [globex] }

/** What the shell reads around every page. */
const THE_SHELLS_READS: Record<string, unknown> = {
  '/api/me': {
    name: { firstName: 'Alan', lastName: 'Turing' },
    contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
    organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
    twoFactorRequired: false,
    _links: { self: { href: '/api/me', method: 'GET' } },
  },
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
  '/api/tags': suggested,
}

/**
 * The API serves the shell's reads, the full list, the tagged organizations and the suggested tags. It keeps the tagged
 * organizations of the statuses asked for, and records each search by tags it answers.
 */
function theApiAnswers() {
  const tagsAsked: string[] = []
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input))
    if (url.pathname === '/api/tagged-organizations') {
      const tags = url.searchParams.get('tags') ?? ''
      tagsAsked.push(
        url.searchParams.has('status') ? `${tags}&status=${url.searchParams.get('status')}` : tags,
      )
      const next = NEXT_TAGGED[tags]
      const statuses = url.searchParams.get('status')?.split(',')
      const found = ((url.searchParams.has('after') ? next : TAGGED[tags]) ?? []).filter(
        ({ followUp }) => !statuses || statuses.includes(followUp?.prospectingStatus ?? ''),
      )
      return Response.json({
        items: found,
        found: found.length,
        _links: {
          self: { href: `/api/tagged-organizations?tags=${tags}`, method: 'GET' },
          startProspecting: { href: '/api/organizations', method: 'POST' },
          ...(next &&
            !url.searchParams.has('after') && {
              next: {
                href: `/api/tagged-organizations?tags=${tags}&after=${found.at(-1)?.id}`,
                method: 'GET',
              },
            }),
        },
      })
    }
    if (url.pathname === '/api/organizations') {
      return Response.json({
        items: [globex, acme, safran],
        _links: { self: { href: '/api/organizations', method: 'GET' } },
      })
    }
    return Response.json(THE_SHELLS_READS[url.pathname] ?? { items: [], _links: {} })
  })
  return tagsAsked
}

/**
 * The API finds these organizations for the tags, as it slices them: 20 at a time, each slice after its previous one's
 * last, each counting them all.
 */
function theApiFindsTaggedInSlices(tags: string, found: OrganizationInList[]) {
  theApiAnswers()
  const theOtherReads = theApi.getMockImplementation()
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input))
    if (url.pathname !== '/api/tagged-organizations' || url.searchParams.get('tags') !== tags)
      return theOtherReads?.(input) as Promise<Response>
    const after = found.findIndex(({ id }) => id === url.searchParams.get('after'))
    const slice = found.slice(after + 1, after + 1 + SLICE)
    const next = after + 1 + SLICE < found.length && slice.at(-1)?.id
    return Response.json({
      items: slice,
      found: found.length,
      _links: {
        self: { href: `/api/tagged-organizations?tags=${tags}`, method: 'GET' },
        ...(next && {
          next: { href: `/api/tagged-organizations?tags=${tags}&after=${next}`, method: 'GET' },
        }),
      },
    })
  })
}

const SLICE = 20

/** As many located organizations carrying #IT_SERVICES_FIRM, the newest first. */
const taggedOrganizations = (count: number) =>
  Array.from({ length: count }, (_, index) => located(count - index, `Organisation ${count - index}`))

const namesListed = () =>
  screen.getAllByRole('link', { name: /Safran SA|ACME|Globex/ }).map((link) => link.textContent)

const theMap = () => screen.findByRole('list', { name: 'Carte' })

describe('my organizations by their tags', () => {
  afterEach(() => theApi.mockReset())

  it('lists the organizations carrying the tags of the url, and says how many there are', async () => {
    const tagsAsked = theApiAnswers()

    await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM')

    expect(await screen.findByText('2 organisations trouvées')).toBeInTheDocument()
    expect(namesListed()).toEqual(['ACME', 'Safran SA'])
    expect(
      within(screen.getByRole('list', { name: 'Tags choisis' })).getByText('#IT_SERVICES_FIRM'),
    ).toBeInTheDocument()
    expect(tagsAsked).toContain('IT_SERVICES_FIRM')
  })

  it('shows where my account stands with each organization carrying the tags', async () => {
    theApiAnswers()

    await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM')

    const acmeRow = (await screen.findByRole('link', { name: 'ACME' })).closest('tr')
    expect(acmeRow).toHaveTextContent(/Contactée.*8 nov\..*Aucune prochaine étape/)
  })

  it('keeps only the organizations carrying the tags with the status chosen, and counts them', async () => {
    const tagsAsked = theApiAnswers()
    const router = await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM')
    await screen.findByText('2 organisations trouvées')

    await userEvent.click(
      within(screen.getByRole('group', { name: 'Statut' })).getByRole('button', { name: 'Contactée' }),
    )

    expect(await screen.findByText('1 organisation trouvée')).toBeInTheDocument()
    expect(namesListed()).toEqual(['ACME'])
    expect(router.state.location.search).toMatchObject({ tags: 'IT_SERVICES_FIRM', status: 'contacted' })
    expect(tagsAsked).toContain('IT_SERVICES_FIRM&status=contacted')
  })

  it('keeps the order and the filters chosen as a tag is added', async () => {
    const tagsAsked = theApiAnswers()
    const router = await renderTheSpaAt(
      '/organizations?tags=IT_SERVICES_FIRM&status=contacted&order=lastExchangeAscending&withoutNextStep=true&temperature=none',
    )
    await screen.findByText('1 organisation trouvée')

    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#67' }))

    await waitFor(() =>
      expect(router.state.location.search).toMatchObject({
        tags: 'IT_SERVICES_FIRM,67',
        status: 'contacted',
        order: 'lastExchangeAscending',
        withoutNextStep: true,
        temperature: 'none',
      }),
    )
    expect(tagsAsked).toContain('IT_SERVICES_FIRM,67&status=contacted')
  })

  it('offers to start prospecting while tags are chosen, as the tagged list links it', async () => {
    theApiAnswers()

    await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM')

    expect(await screen.findByRole('link', { name: 'Nouvelle organisation' })).toHaveAttribute(
      'href',
      '/organizations/new',
    )
  })

  it('narrows the list to the organizations carrying every tag added, the automatic ones proposed after the others', async () => {
    const tagsAsked = theApiAnswers()
    const router = await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM')
    await screen.findByText('2 organisations trouvées')

    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    const groups = within(await screen.findByRole('listbox', { name: 'Tags proposés' })).getAllByRole('group')
    expect(groups.map((group) => group.querySelector('legend')?.textContent)).toEqual([
      'Type d’organisation',
      'Mes tags',
      'Automatiques',
    ])
    await userEvent.click(screen.getByRole('option', { name: '#67' }))

    expect(await screen.findByText('1 organisation trouvée')).toBeInTheDocument()
    expect(namesListed()).toEqual(['ACME'])
    expect(router.state.location.search.tags).toBe('IT_SERVICES_FIRM,67')
    expect(tagsAsked).toContain('IT_SERVICES_FIRM,67')
  })

  it('places the organizations carrying the chosen tags on the map, the tags and the view kept in the url', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/organizations?tags=67')
    await screen.findByText('1 organisation trouvée')

    await userEvent.click(screen.getByRole('tab', { name: 'Carte' }))

    expect(await theMap()).toHaveTextContent('ACME')
    expect(router.state.location.search).toMatchObject({ tags: '67', view: 'map' })
  })

  it('places them again on the map once the page is loaded from its url', async () => {
    theApiAnswers()

    await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM&view=map')

    await waitFor(async () => expect(await theMap()).toHaveTextContent('ACMESafran SA'))
    expect(
      screen.queryByText('Cherchez une organisation pour la placer sur la carte.'),
    ).not.toBeInTheDocument()
  })

  it('places every organization carrying the chosen tags on the map, without « Charger plus »', async () => {
    theApiFindsTaggedInSlices('IT_SERVICES_FIRM', taggedOrganizations(45))
    await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM&view=map')

    await waitFor(async () => expect(within(await theMap()).getAllByRole('listitem')).toHaveLength(45))
    expect(screen.queryByRole('button', { name: 'Charger plus' })).not.toBeInTheDocument()
  })

  it('says how many organizations carrying the chosen tags the map leaves out beyond its limit', async () => {
    theApiFindsTaggedInSlices('IT_SERVICES_FIRM', taggedOrganizations(545))
    await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM&view=map')

    expect(
      await screen.findByText(
        '45 organisations trouvées ne sont pas sur la carte. Affinez la recherche pour les placer.',
        {},
        { timeout: 5000 },
      ),
    ).toBeInTheDocument()
    expect(within(await theMap()).getAllByRole('listitem')).toHaveLength(500)
  })

  it('says when no organization carries every chosen tag', async () => {
    theApiAnswers()

    await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM,MALT')

    expect(await screen.findByText('Aucune organisation ne porte tous les tags choisis.')).toBeInTheDocument()
  })

  it('says the filters empty the list when they leave out every organization carrying the chosen tags', async () => {
    theApiAnswers()

    await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM&status=client')

    expect(await screen.findByRole('heading', { name: 'Aucun résultat' })).toBeInTheDocument()
    expect(screen.getByText('Aucune organisation ne correspond aux filtres choisis.')).toBeInTheDocument()
    expect(screen.queryByText('Aucune organisation ne porte tous les tags choisis.')).not.toBeInTheDocument()
  })

  it('removes the filters and keeps the chosen tags, which lists the organizations carrying them again', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM&status=client')

    await userEvent.click(await screen.findByRole('button', { name: 'Retirer les filtres' }))

    await waitFor(() => expect(namesListed()).toEqual(['ACME', 'Safran SA']))
    expect(router.state.location.search).toMatchObject({ tags: 'IT_SERVICES_FIRM' })
    expect(router.state.location.href).not.toContain('status')
  })

  it('widens the list as a tag is taken off, to the whole list once none is left', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/organizations?tags=IT_SERVICES_FIRM')
    await screen.findByText('2 organisations trouvées')

    await userEvent.click(screen.getByRole('button', { name: 'Retirer le filtre #IT_SERVICES_FIRM' }))

    await waitFor(() => expect(namesListed()).toEqual(['Globex', 'ACME', 'Safran SA']))
    expect(screen.queryByText(/trouvées?$/)).not.toBeInTheDocument()
    expect(router.state.location.search.tags ?? '').toBe('')
  })

  it('leaves the search by text aside while tags are chosen, and keeps the view', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/organizations?q=acm&view=map')
    await screen.findByRole('searchbox')

    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))

    expect(await screen.findByText('2 organisations trouvées')).toBeInTheDocument()
    expect(screen.queryByRole('searchbox')).not.toBeInTheDocument()
    expect(router.state.location.search).toMatchObject({ tags: 'IT_SERVICES_FIRM', q: '', view: 'map' })
  })
})
