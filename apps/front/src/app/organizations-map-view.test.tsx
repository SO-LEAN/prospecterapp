import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { OrganizationInList } from '@/features/organizations/queries'
import type { MapMarker } from '@/shared/ui/map/geo-map'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The organizations' list on the SPA's routes, seen as a map of its search. */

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

/** The markers by their name, with the popup a click on them opens. */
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
  prospectingStatus: 'neverContacted',
  name,
  location: { latitude: 48.85, longitude: 2.35 },
  possibleDuplicates: [],
  contacts: 0,
  contactsFound: [],
  tags: { own: [], automatic: [] },
})

const safran = located(1, 'Safran SA')
const acme = located(2, 'ACME')

const aSlice = (items: OrganizationInList[], next?: string) => ({
  items,
  _links: {
    self: { href: '/api/organizations', method: 'GET' },
    ...(next && { next: { href: `/api/organizations?after=${next}`, method: 'GET' } }),
  },
})

/** What the shell reads around every page. */
const THE_SHELLS_READS: Record<string, unknown> = {
  '/api/me': {
    name: { firstName: 'Alan', lastName: 'Turing' },
    contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
    organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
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
}

/**
 * The API serves the shell's reads, the searches given by their query and the organizations to locate. A search given
 * its next slice announces it, then serves it after its first one. Any other read finds nothing.
 */
function theApiFinds(
  searches: Record<string, OrganizationInList[]>,
  nextSlices: Record<string, OrganizationInList[]> = {},
  toLocate: unknown = { count: 0, items: [], _links: {} },
) {
  theApi.mockImplementation(async (input) => {
    const url = requestedUrlOf(input)
    if (url.pathname === '/api/organizations') {
      const q = url.searchParams.get('q') ?? ''
      if (url.searchParams.has('after')) return Response.json(aSlice(nextSlices[q] ?? []))
      return Response.json(aSlice(searches[q] ?? [], nextSlices[q] && searches[q]?.at(-1)?.id))
    }
    if (url.pathname === '/api/organizations-to-locate') return Response.json(toLocate)
    return Response.json(THE_SHELLS_READS[url.pathname] ?? { items: [], _links: {} })
  })
}

/** The API finds these organizations for the query, as it slices them: 20 at a time, each slice after its previous one's last. */
function theApiFindsInSlices(q: string, found: OrganizationInList[]) {
  theApiFinds({})
  const theShell = theApi.getMockImplementation()
  theApi.mockImplementation(async (input) => {
    const url = requestedUrlOf(input)
    if (url.pathname !== '/api/organizations' || url.searchParams.get('q') !== q)
      return theShell?.(input) as Promise<Response>
    const after = found.findIndex(({ id }) => id === url.searchParams.get('after'))
    const slice = found.slice(after + 1, after + 1 + SLICE)
    return Response.json(aSlice(slice, after + 1 + SLICE < found.length ? slice.at(-1)?.id : undefined))
  })
}

const SLICE = 20

/** The API fails to read the slices that follow a first one. */
function theNextSlicesFail() {
  const theFirstSlices = theApi.getMockImplementation()
  theApi.mockImplementation(async (input) =>
    requestedUrlOf(input).searchParams.has('after')
      ? new Response(null, { status: 503 })
      : (theFirstSlices?.(input) as Promise<Response>),
  )
}

/** The API never answers for the slices after the first one. */
function theNextSlicesNeverArrive() {
  const theFirstSlices = theApi.getMockImplementation()
  theApi.mockImplementation((input) =>
    requestedUrlOf(input).searchParams.has('after')
      ? new Promise(() => {})
      : (theFirstSlices?.(input) as Promise<Response>),
  )
}

/** As many located organizations, the newest first. */
const locatedOrganizations = (count: number) =>
  Array.from({ length: count }, (_, index) => located(count - index, `Organisation ${count - index}`))

/** Two organizations to locate, the first slice announcing the second. */
const TWO_TO_LOCATE = {
  count: 2,
  items: [{ id: acme.id, name: 'ACME', possibleDuplicates: [] }],
  _links: {
    self: { href: '/api/organizations-to-locate', method: 'GET' },
    next: { href: `/api/organizations-to-locate?after=${acme.id}`, method: 'GET' },
  },
}

const theMap = () => screen.findByRole('list', { name: 'Carte' })

/** The URL a request asks for, given as a request or as text. */
const requestedUrlOf = (input: RequestInfo | URL) =>
  new URL(input instanceof Request ? input.url : String(input), window.location.origin)

/** The organizations' slices asked for after a first one. */
const theNextSlicesAsked = () =>
  theApi.mock.calls
    .map(([input]) => requestedUrlOf(input))
    .filter((url) => url.pathname === '/api/organizations' && url.searchParams.has('after'))
    .map((url) => url.search)

/** Waits for the answers to the requests already sent to the API. */
const theAnswersRead = () => new Promise((resolve) => setTimeout(resolve, 50))

afterEach(() => theApi.mockReset())

describe('the organizations’ map view', () => {
  it('places no organization without a search once « Carte » is chosen, invites the member to search, and keeps the view in the URL', async () => {
    theApiFinds({ '': [safran, acme] })
    const router = await renderTheSpaAt('/organizations')
    await screen.findByRole('link', { name: 'Safran SA' })

    await userEvent.click(screen.getByRole('tab', { name: 'Carte' }))

    expect(await theMap()).toBeEmptyDOMElement()
    expect(screen.getByText('Cherchez une organisation pour la placer sur la carte.')).toBeInTheDocument()
    expect(router.state.location.search).toEqual({ q: '', tags: '', view: 'map' })
  })

  it('places the search’s located organizations on the map', async () => {
    theApiFinds({ '': [safran], a: [safran, acme] })
    await renderTheSpaAt('/organizations?q=a&view=map')

    expect(await theMap()).toHaveTextContent('Safran SAACME')
    expect(
      screen.queryByText('Cherchez une organisation pour la placer sur la carte.'),
    ).not.toBeInTheDocument()
  })

  it('keeps the search in progress once « Carte » is chosen', async () => {
    theApiFinds({ '': [safran, acme], saf: [safran] })
    const router = await renderTheSpaAt('/organizations?q=saf')
    await screen.findByRole('link', { name: 'Safran SA' })

    await userEvent.click(screen.getByRole('tab', { name: 'Carte' }))

    expect(await theMap()).toHaveTextContent(/^Safran SA$/)
    expect(router.state.location.search).toEqual({ q: 'saf', tags: '', view: 'map' })
  })

  it('follows the search on the map', async () => {
    theApiFinds({ '': [safran, acme], saf: [safran] })
    const router = await renderTheSpaAt('/organizations?view=map')
    await theMap()

    await userEvent.type(screen.getByRole('searchbox'), 'saf')

    await vi.waitFor(() => expect(router.state.location.search).toEqual({ q: 'saf', tags: '', view: 'map' }))
    await vi.waitFor(async () => expect(await theMap()).toHaveTextContent(/^Safran SA$/))
  })

  it('leaves out the list’s « Charger plus » without a search, since the map places none of its organizations', async () => {
    theApiFinds({ '': [safran] }, { '': [acme] }, TWO_TO_LOCATE)
    await renderTheSpaAt('/organizations?view=map')
    const toLocate = await screen.findByRole('region', { name: '2 organisations non géolocalisées' })

    expect(screen.getAllByRole('button', { name: 'Charger plus' })).toEqual([
      within(toLocate).getByRole('button', { name: 'Charger plus' }),
    ])
  })

  it('places the search’s next organizations by itself, without « Charger plus »', async () => {
    theApiFinds({ '': [safran], a: [safran] }, { a: [acme] })
    await renderTheSpaAt('/organizations?q=a&view=map')

    await vi.waitFor(async () => expect(await theMap()).toHaveTextContent('Safran SAACME'))
    expect(screen.queryByRole('button', { name: 'Charger plus' })).not.toBeInTheDocument()
    expect(screen.queryByText('Chargement des organisations trouvées…')).not.toBeInTheDocument()
  })

  it('reads no slice of the list beyond the first without a search, since the map places none', async () => {
    theApiFinds({ '': [safran] }, { '': [acme] })
    await renderTheSpaAt('/organizations?view=map')
    await theMap()

    await theAnswersRead()

    expect(theNextSlicesAsked()).toEqual([])
  })

  it('shows that it still loads the search’s next slices', async () => {
    theApiFinds({ '': [safran], a: [safran] }, { a: [acme] })
    theNextSlicesNeverArrive()
    await renderTheSpaAt('/organizations?q=a&view=map')

    expect(await screen.findByText('Chargement des organisations trouvées…')).toBeInTheDocument()
  })

  it('stops reading the search’s slices once one fails', async () => {
    theApiFinds({ '': [safran], a: [safran] }, { a: [acme] })
    theNextSlicesFail()
    await renderTheSpaAt('/organizations?q=a&view=map')
    await vi.waitFor(() => expect(theNextSlicesAsked()).toHaveLength(1))

    await theAnswersRead()

    expect(theNextSlicesAsked()).toHaveLength(1)
    expect(screen.queryByText('Chargement des organisations trouvées…')).not.toBeInTheDocument()
  })

  it('places a search up to its limit, and says that it leaves out other organizations found', async () => {
    theApiFindsInSlices('a', locatedOrganizations(520))
    await renderTheSpaAt('/organizations?q=a&view=map')

    expect(
      await screen.findByText(
        'D’autres organisations trouvées ne sont pas sur la carte. Affinez la recherche pour les placer.',
        {},
        { timeout: 5000 },
      ),
    ).toBeInTheDocument()
    expect(within(await theMap()).getAllByRole('listitem')).toHaveLength(500)
    expect(theNextSlicesAsked()).toHaveLength(24)
    expect(screen.queryByText('Chargement des organisations trouvées…')).not.toBeInTheDocument()
  })

  it('places a search that reaches its limit whole, without saying that it leaves out some', async () => {
    theApiFindsInSlices('a', locatedOrganizations(500))
    await renderTheSpaAt('/organizations?q=a&view=map')

    await vi.waitFor(async () => expect(within(await theMap()).getAllByRole('listitem')).toHaveLength(500), {
      timeout: 5000,
    })
    expect(screen.queryByText(/Affinez la recherche/)).not.toBeInTheDocument()
  })

  /** Its queries read text rather than roles: roles take seconds to compute over 500 rows. */
  it('keeps the map to its limit when « Charger plus » added more organizations on the table', async () => {
    theApiFindsInSlices('a', locatedOrganizations(520))
    await renderTheSpaAt('/organizations?q=a&view=map')
    await screen.findByText(/^D’autres organisations trouvées/, {}, { timeout: 5000 })
    await userEvent.click(screen.getByText('Liste', { selector: 'button' }))
    await userEvent.click(screen.getByText('Charger plus', { selector: 'button' }))
    await screen.findByText('Organisation 1', {}, { timeout: 5000 })

    await userEvent.click(screen.getByText('Carte', { selector: 'button' }))

    expect(screen.getByLabelText('Carte', { selector: 'ul' }).children).toHaveLength(500)
    expect(screen.getByText(/^D’autres organisations trouvées/)).toBeInTheDocument()
  })

  it('leaves the search’s next slice to « Charger plus » on the table', async () => {
    theApiFinds({ '': [safran], a: [safran] }, { a: [acme] })
    await renderTheSpaAt('/organizations?q=a')
    const loadMore = await screen.findByRole('button', { name: 'Charger plus' })
    await theAnswersRead()
    expect(screen.queryByRole('link', { name: 'ACME' })).not.toBeInTheDocument()

    await userEvent.click(loadMore)

    expect(await screen.findByRole('link', { name: 'ACME' })).toBeInTheDocument()
  })

  it('leaves out the table’s keys, which the map does not answer', async () => {
    theApiFinds({ '': [safran] })
    await renderTheSpaAt('/organizations?view=map')
    await theMap()

    expect(screen.queryByText('naviguer')).not.toBeInTheDocument()
  })

  it('goes back to the table on « Liste »', async () => {
    theApiFinds({ '': [safran] })
    const router = await renderTheSpaAt('/organizations?view=map')
    await theMap()

    await userEvent.click(screen.getByRole('tab', { name: 'Liste' }))

    expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
    expect(screen.queryByRole('list', { name: 'Carte' })).not.toBeInTheDocument()
    expect(router.state.location.search).toEqual({ q: '', tags: '', view: 'list' })
  })

  it('opens on the table and names its views', async () => {
    theApiFinds({ '': [safran] })
    const router = await renderTheSpaAt('/organizations')

    expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
    expect(screen.getByRole('tablist', { name: 'Vue' })).toBeInTheDocument()
    expect(router.state.location.search).toEqual({ q: '', tags: '', view: 'list' })
  })

  it('opens an unknown view on the table', async () => {
    theApiFinds({ '': [safran] })
    const router = await renderTheSpaAt('/organizations?view=globe')

    expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
    expect(router.state.location.search).toEqual({ q: '', tags: '', view: 'list' })
  })

  it('has the search’s organizations loaded once the page opens', async () => {
    theApiFinds({ '': [safran, acme], saf: [safran] })
    await renderTheSpaAt('/organizations?q=saf&view=map')

    expect(screen.getByRole('list', { name: 'Carte' })).toHaveTextContent(/^Safran SA$/)
  })

  it('replaces the page in the history as the search is typed', async () => {
    theApiFinds({ '': [safran, acme], saf: [safran] })
    const router = await renderTheSpaAt('/organizations?view=map')
    await theMap()

    await userEvent.type(screen.getByRole('searchbox', { name: 'Rechercher par nom ou e-mail…' }), 'saf')

    await vi.waitFor(() => expect(router.state.location.search).toEqual({ q: 'saf', tags: '', view: 'map' }))
    expect(router.history.length).toBe(1)
    expect(screen.getByPlaceholderText('Rechercher par nom ou e-mail…')).toHaveValue('saf')
  })
})
