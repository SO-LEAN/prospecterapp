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

const renderTheMapOf = (organizations: OrganizationSummary[]) =>
  renderInARouter(
    <QueryClientProvider client={new QueryClient()}>
      <OrganizationsMap organizations={organizations} />
    </QueryClientProvider>,
  )

describe('the organizations’ map', () => {
  it('places the located organizations on the map', async () => {
    await renderTheMapOf([safran, acme])

    const map = screen.getByRole('list', { name: 'Carte' })
    expect(map).toHaveTextContent('Safran SA à 48.8566, 2.3522')
    expect(map).not.toHaveTextContent('ACME')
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

  it('shows no panel when every organization found is located', async () => {
    await renderTheMapOf([safran])

    expect(screen.queryByRole('region')).not.toBeInTheDocument()
  })
})
