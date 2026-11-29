import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import type { ReactNode } from 'react'
import { describe, expect, it, vi } from 'vitest'
import type { MapMarker } from '@/shared/ui/map/geo-map'
import { renderInARouter } from '@/test/render-in-a-router'
import type { OrganizationSummary } from '../queries'
import { OrganizationsMap } from './organizations-map'

vi.hoisted(() => {
  globalThis.fetch = vi.fn<typeof globalThis.fetch>(() => new Promise(() => {}))
})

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
  name: 'Safran SA',
  city: 'Paris',
  location: { latitude: 48.8566, longitude: 2.3522 },
  logo: { url: '/safran.png', smallUrl: '/safran-small.png', mediumUrl: '/safran-medium.png' },
  possibleDuplicates: [],
}
const acme: OrganizationSummary = { id: ACME, name: 'ACME', city: 'Lyon', possibleDuplicates: [] }

const renderTheMapOf = (organizations: OrganizationSummary[], { searched = true } = {}) =>
  renderInARouter(
    <QueryClientProvider client={new QueryClient()}>
      <OrganizationsMap organizations={organizations} searched={searched} />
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
    const nowhere: OrganizationSummary = { id: NOWHERE, name: 'Nowhere', possibleDuplicates: [] }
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

  it('keeps the unlocated organizations beside the map without a search', async () => {
    await renderTheMapOf([safran, acme], { searched: false })

    const unlocated = screen.getByRole('region', { name: '1 organisation non géolocalisée' })
    expect(within(unlocated).getByRole('link', { name: 'ACME Lyon' })).toHaveAttribute(
      'href',
      `/organizations/${ACME}#address`,
    )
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
})
