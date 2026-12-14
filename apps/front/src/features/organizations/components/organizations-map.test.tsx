import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { ComponentProps, ReactNode } from 'react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { MapMarker } from '@/shared/ui/map/geo-map'
import { renderInARouter } from '@/test/render-in-a-router'
import type { OrganizationSummary, OrganizationsToLocate } from '../queries'
import { OrganizationsMap } from './organizations-map'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

/** The organizations to locate that the API answers, each slice by the cursor it follows. Anything else never answers. */
function theApiListsToLocate(slices: Record<string, OrganizationsToLocate>) {
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input), window.location.origin)
    const slice =
      url.pathname === '/api/organizations-to-locate' && slices[url.searchParams.get('after') ?? '']
    return slice ? Response.json(slice) : new Promise(() => {})
  })
}

beforeEach(() => theApiListsToLocate({}))

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => 'an access token', renewedAccessToken: async () => null },
}))

/** Each marker with the popup a click on it opens. */
vi.mock('@/shared/ui/map/geo-map', () => ({
  GeoMap: ({
    markers,
    renderPopup,
  }: {
    markers: MapMarker[]
    renderPopup?: (marker: MapMarker) => ReactNode
  }) => (
    <ul aria-label="Carte">
      {markers.map((marker) => (
        <li key={marker.id} aria-label={marker.label}>
          {`${marker.label} à ${marker.latitude}, ${marker.longitude}`}
          {renderPopup?.(marker)}
        </li>
      ))}
    </ul>
  ),
}))

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a000'
const ACME = '0190a1c0-0000-7000-8000-00000000a001'
const NOWHERE = '0190a1c0-0000-7000-8000-00000000a002'

const safran: OrganizationSummary = {
  id: SAFRAN,
  prospectingStatus: 'neverContacted',
  name: 'Safran SA',
  city: 'Paris',
  location: { latitude: 48.8566, longitude: 2.3522 },
  logo: { url: '/safran.png', smallUrl: '/safran-small.png', mediumUrl: '/safran-medium.png' },
  possibleDuplicates: [],
  contacts: 0,
}
const SNCF = '0190a1c0-0000-7000-8000-00000000a003'

const acme: OrganizationSummary = {
  id: ACME,
  prospectingStatus: 'neverContacted',
  name: 'ACME',
  city: 'Lyon',
  possibleDuplicates: [],
  contacts: 0,
}

/** A slice of the organizations to locate, with Reporting's count, and its next slice's cursor when there is one. */
const aSliceToLocate = (
  count: number,
  items: OrganizationSummary[],
  next?: string,
): OrganizationsToLocate => ({
  count,
  items,
  _links: {
    self: { href: '/api/organizations-to-locate', method: 'GET' },
    ...(next && { next: { href: `/api/organizations-to-locate?after=${next}`, method: 'GET' } }),
  },
})

const renderTheMapOf = (
  organizations: OrganizationSummary[],
  { searched = true, ...search }: Partial<ComponentProps<typeof OrganizationsMap>> = {},
) =>
  renderInARouter(
    <QueryClientProvider client={new QueryClient()}>
      <OrganizationsMap organizations={organizations} searched={searched} {...search} />
    </QueryClientProvider>,
  )

describe('the organizations’ map', () => {
  it('places the located organizations on the map', async () => {
    await renderTheMapOf([safran, acme])

    const map = screen.getByRole('list', { name: 'Carte' })
    expect(map).toHaveTextContent('Safran SA à 48.8566, 2.3522')
    expect(map).not.toHaveTextContent('ACME')
    expect(screen.queryByText(/sur la carte\.$/)).not.toBeInTheDocument()
  })

  it('places no marker for an organization without a location', async () => {
    await renderTheMapOf([safran, acme])

    expect(within(screen.getByRole('list', { name: 'Carte' })).getAllByRole('listitem')).toHaveLength(1)
  })

  it('opens the organization’s quick look from its marker, with the link to its card', async () => {
    await renderTheMapOf([safran])

    const marker = screen.getByRole('listitem', { name: 'Safran SA' })
    expect(within(marker).getByRole('link', { name: 'Voir la fiche' })).toHaveAttribute(
      'href',
      `/organizations/${SAFRAN}`,
    )
  })

  it('lists the unlocated organizations beside the map, each leading to its address section', async () => {
    const nowhere: OrganizationSummary = {
      id: NOWHERE,
      prospectingStatus: 'neverContacted',
      name: 'Nowhere',
      possibleDuplicates: [],
      contacts: 0,
    }
    await renderTheMapOf([safran, acme, nowhere])

    const unlocated = screen.getByRole('region', { name: '2 organisations non géolocalisées' })
    expect(within(unlocated).getByRole('link', { name: 'ACME Lyon' })).toHaveAttribute(
      'href',
      `/organizations/${ACME}#address`,
    )
    expect(within(unlocated).getByRole('link', { name: 'Nowhere Sans adresse' })).toHaveAttribute(
      'href',
      `/organizations/${NOWHERE}#address`,
    )
    expect(within(unlocated).queryByRole('link', { name: /Safran/ })).not.toBeInTheDocument()
  })

  it('places no marker without a search, and invites the member to search for an organization to place', async () => {
    await renderTheMapOf([safran], { searched: false })

    expect(within(screen.getByRole('list', { name: 'Carte' })).queryAllByRole('listitem')).toHaveLength(0)
    expect(screen.getByText('Cherchez une organisation pour la placer sur la carte.')).toBeInTheDocument()
    expect(
      screen.queryByText('Aucune des organisations trouvées n’est placée sur la carte.'),
    ).not.toBeInTheDocument()
  })

  it('announces, without a search, every organization to locate as Reporting counts them, not the loaded ones', async () => {
    const nowhere: OrganizationSummary = {
      id: NOWHERE,
      prospectingStatus: 'neverContacted',
      name: 'Nowhere',
      possibleDuplicates: [],
      contacts: 0,
    }
    theApiListsToLocate({ '': aSliceToLocate(17, [acme]) })
    await renderTheMapOf([safran, nowhere], { searched: false })

    const unlocated = await screen.findByRole('region', { name: '17 organisations non géolocalisées' })
    expect(within(unlocated).getByRole('link', { name: 'ACME Lyon' })).toHaveAttribute(
      'href',
      `/organizations/${ACME}#address`,
    )
    expect(within(unlocated).queryByRole('link', { name: /Nowhere/ })).not.toBeInTheDocument()
  })

  it('shows no panel without a search when Reporting counts no organization to locate', async () => {
    theApiListsToLocate({ '': aSliceToLocate(0, []) })
    await renderTheMapOf([safran], { searched: false })

    await vi.waitFor(() => expect(theApi).toHaveBeenCalled())
    expect(screen.queryByRole('region')).not.toBeInTheDocument()
  })

  it('reaches, without a search, the organizations to locate beyond the first slice', async () => {
    const sncf: OrganizationSummary = {
      id: SNCF,
      prospectingStatus: 'neverContacted',
      name: 'SNCF SA',
      city: 'Saint-Denis',
      possibleDuplicates: [],
      contacts: 0,
    }
    theApiListsToLocate({
      '': aSliceToLocate(2, [acme], ACME),
      [ACME]: aSliceToLocate(2, [sncf]),
    })
    await renderTheMapOf([safran], { searched: false })
    const unlocated = await screen.findByRole('region', { name: '2 organisations non géolocalisées' })

    await userEvent.click(within(unlocated).getByRole('button', { name: 'Charger plus' }))

    expect(await within(unlocated).findByRole('link', { name: 'SNCF SA Saint-Denis' })).toHaveAttribute(
      'href',
      `/organizations/${SNCF}#address`,
    )
    expect(within(unlocated).getByRole('link', { name: 'ACME Lyon' })).toBeInTheDocument()
    expect(within(unlocated).queryByRole('button', { name: 'Charger plus' })).not.toBeInTheDocument()
  })

  it('says so when the search found no located organization', async () => {
    await renderTheMapOf([acme])

    expect(within(screen.getByRole('list', { name: 'Carte' })).queryAllByRole('listitem')).toHaveLength(0)
    expect(
      screen.getByText('Aucune des organisations trouvées n’est placée sur la carte.'),
    ).toBeInTheDocument()
  })

  it('shows no panel when every organization found is located', async () => {
    await renderTheMapOf([safran])

    expect(screen.queryByRole('region')).not.toBeInTheDocument()
  })

  it('shows that it still loads the search’s next organizations', async () => {
    await renderTheMapOf([safran], { loading: true })

    expect(screen.getByRole('status')).toHaveTextContent('Chargement des organisations trouvées…')
  })

  it('shows no loading once the search’s organizations are all there', async () => {
    await renderTheMapOf([safran])

    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })

  it('waits for the whole search before saying that none of its organizations is located', async () => {
    await renderTheMapOf([acme], { loading: true })

    expect(
      screen.queryByText('Aucune des organisations trouvées n’est placée sur la carte.'),
    ).not.toBeInTheDocument()
  })

  it('says how many organizations found it leaves out beyond its limit, and invites the member to narrow the search', async () => {
    await renderTheMapOf([safran], { notShown: 25 })

    expect(
      screen.getByText(
        '25 organisations trouvées ne sont pas sur la carte. Affinez la recherche pour les placer.',
      ),
    ).toBeInTheDocument()
  })

  it('says nothing of organizations left out while it places them all', async () => {
    await renderTheMapOf([safran])

    expect(screen.queryByText(/Affinez la recherche/)).not.toBeInTheDocument()
  })

  it('says that it leaves out organizations found beyond its limit when the search does not count them', async () => {
    await renderTheMapOf([safran], { notShown: 'uncounted' })

    expect(
      screen.getByText(
        'D’autres organisations trouvées ne sont pas sur la carte. Affinez la recherche pour les placer.',
      ),
    ).toBeInTheDocument()
  })
})
