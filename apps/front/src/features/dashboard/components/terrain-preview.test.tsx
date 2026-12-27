import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
import { renderInARouter } from '@/test/render-in-a-router'
import type { DashboardMarker, DashboardStats } from '../queries'
import { TerrainPreview } from './terrain-preview'

const STRASBOURG = { latitude: 48.58, longitude: 7.75 }

function markersIn(postalCode: string, count: number): DashboardMarker[] {
  return Array.from({ length: count }, (_, index) => ({
    id: `${postalCode}-${index}`,
    prospectingStatus: 'neverContacted',
    temperature: 'none',
    name: `Organisation ${postalCode} ${index}`,
    postalCode,
    city: null,
    country: 'FR',
    location: STRASBOURG,
    logo: null,
    possibleDuplicates: [],
    contacts: 0,
  }))
}

const myMarkers = [
  ...markersIn('75015', 9),
  ...markersIn('67000', 5),
  ...markersIn('69001', 2),
  ...markersIn('35000', 1),
]

/** Reporting's figures: 17 placed out of 20, by region. They are not the markers' count. */
const myStats: DashboardStats = {
  activeOrganizations: 20,
  locatedOrganizations: 17,
  unlocatedOrganizations: 3,
  leadingRegions: [
    { code: '11', name: 'Île-de-France', organizations: 9 },
    { code: '44', name: 'Grand Est', organizations: 5 },
    { code: '84', name: 'Auvergne-Rhône-Alpes', organizations: 2 },
  ],
  otherLocatedOrganizations: 1,
  contacts: 0,
  exchanges: 0,
  exchangesThisMonth: 0,
  exchangesByMonth: [],
  opportunities: NO_OPPORTUNITY_FIGURES,
}

const linesOf = (list: HTMLElement) =>
  within(list)
    .getAllByRole('listitem')
    .map((line) => line.textContent)

describe('the terrain preview', () => {
  it('shows Reporting’s figures by region, the others and those not located, whatever markers it places', async () => {
    const reporting = {
      ...myStats,
      activeOrganizations: 66,
      locatedOrganizations: 49,
      unlocatedOrganizations: 17,
      leadingRegions: [
        { code: '11', name: 'Île-de-France', organizations: 17 },
        { code: '44', name: 'Grand Est', organizations: 9 },
        { code: '84', name: 'Auvergne-Rhône-Alpes', organizations: 7 },
      ],
      otherLocatedOrganizations: 16,
    }
    await renderInARouter(<TerrainPreview markers={markersIn('67000', 2)} stats={reporting} />)

    expect(linesOf(screen.getByRole('list', { name: 'Organisations par région' }))).toEqual([
      '17 Île-de-France',
      '9 Grand Est',
      '7 Auvergne-Rhône-Alpes',
      '16 autres régions',
      '17 non géolocalisées',
    ])
  })

  it('leaves out the other regions and the organizations not located when there are none', async () => {
    const reporting = {
      ...myStats,
      activeOrganizations: 5,
      locatedOrganizations: 5,
      unlocatedOrganizations: 0,
      leadingRegions: [{ code: '44', name: 'Grand Est', organizations: 5 }],
      otherLocatedOrganizations: 0,
    }
    await renderInARouter(<TerrainPreview markers={markersIn('67000', 5)} stats={reporting} />)

    expect(linesOf(screen.getByRole('list', { name: 'Organisations par région' }))).toEqual(['5 Grand Est'])
  })

  it('says how many active organizations are placed', async () => {
    await renderInARouter(<TerrainPreview markers={myMarkers} stats={myStats} />)

    expect(screen.getByText('17 sur 20 placées')).toBeInTheDocument()
  })

  it('opens the organizations on their map', async () => {
    await renderInARouter(<TerrainPreview markers={myMarkers} stats={myStats} />)

    expect(screen.getByRole('link', { name: 'Ouvrir la carte' })).toHaveAttribute(
      'href',
      '/organizations?view=map',
    )
  })

  it('draws a dot for each organization placed in metropolitan France', async () => {
    const reunion = { ...markersIn('97400', 1)[0], location: { latitude: -21.11, longitude: 55.53 } }
    const { container } = await renderInARouter(
      <TerrainPreview markers={[...myMarkers, reunion as DashboardMarker]} stats={myStats} />,
    )

    expect(container.querySelectorAll('svg circle')).toHaveLength(myMarkers.length)
  })

  it('draws no dot for an organization abroad, even within metropolitan France’s bounds', async () => {
    const geneva = {
      ...markersIn('1201', 1)[0],
      country: 'CH',
      location: { latitude: 46.2, longitude: 6.14 },
    }
    const { container } = await renderInARouter(
      <TerrainPreview markers={[...myMarkers, geneva as DashboardMarker]} stats={myStats} />,
    )

    expect(container.querySelectorAll('svg circle')).toHaveLength(myMarkers.length)
  })

  it('gives the dots of a leading region its tone, and the others theirs', async () => {
    const { container } = await renderInARouter(<TerrainPreview markers={myMarkers} stats={myStats} />)

    const dotsIn = (tone: string) => container.querySelectorAll(`svg circle.${tone}`).length
    expect([
      dotsIn('fill-chart-1'),
      dotsIn('fill-chart-2'),
      dotsIn('fill-chart-3'),
      dotsIn('fill-chart-4'),
    ]).toEqual([9, 5, 2, 1])
  })

  it('places the dots as on a map, north up', async () => {
    const at = (id: string, latitude: number, longitude: number) => ({
      ...markersIn('67000', 1)[0],
      id,
      location: { latitude, longitude },
    })
    const { container } = await renderInARouter(
      <TerrainPreview
        markers={
          [
            at('brest', 48.39, -4.49),
            at('strasbourg', 48.58, 7.75),
            at('marseille', 43.3, 5.37),
          ] as DashboardMarker[]
        }
        stats={myStats}
      />,
    )

    const [brest, strasbourg, marseille] = [...container.querySelectorAll('svg circle')].map((dot) => ({
      x: Number(dot.getAttribute('cx')),
      y: Number(dot.getAttribute('cy')),
    }))
    expect(brest?.x).toBeCloseTo(4.9, 1)
    expect(strasbourg?.x).toBeCloseTo(89.6, 1)
    expect(strasbourg?.y).toBeCloseTo(25.2, 1)
    expect(marseille?.y).toBeCloseTo(78, 1)
  })

  it('frames metropolitan France and draws its outline from Dunkirk', async () => {
    const { container } = await renderInARouter(<TerrainPreview markers={myMarkers} stats={myStats} />)

    const [, , width, height] = (container.querySelector('svg:has(polygon)')?.getAttribute('viewBox') ?? '')
      .split(' ')
      .map(Number)
    const outline = (container.querySelector('svg polygon')?.getAttribute('points') ?? '').split(' ')
    const [dunkirkX, dunkirkY] = (outline[0] ?? '').split(',').map(Number)
    expect([width, height, outline.length]).toEqual([expect.closeTo(102.4, 1), expect.closeTo(98, 1), 38])
    expect([dunkirkX, dunkirkY]).toEqual([expect.closeTo(53.6, 1), expect.closeTo(0.1, 1)])
  })
})
