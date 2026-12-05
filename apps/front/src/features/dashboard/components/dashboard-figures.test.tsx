import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import type { DashboardStats } from '../queries'
import { DashboardFigures } from './dashboard-figures'

const NARROW_NO_BREAK_SPACE = '\u202f'
const NO_BREAK_SPACE = '\u00a0'

const myStats: DashboardStats = {
  activeOrganizations: 1200,
  locatedOrganizations: 340,
  unlocatedOrganizations: 860,
  leadingRegions: [],
  otherLocatedOrganizations: 340,
  contacts: 56,
  exchanges: 78,
  exchangesThisMonth: 9,
  exchangesByMonth: [],
}

const oneOfEach: DashboardStats = {
  ...myStats,
  activeOrganizations: 1,
  contacts: 1,
  exchanges: 1,
  exchangesThisMonth: 1,
}

/** Each figure of the line, as the screen writes it. */
const theFigures = () =>
  within(screen.getByRole('list', { name: 'Mes chiffres' }))
    .getAllByRole('listitem')
    .map((figure) => figure.textContent)

describe('the figures of the dashboard', () => {
  it('writes each figure of my organization on one line, its count before what it counts', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(theFigures()).toEqual([
      `1${NARROW_NO_BREAK_SPACE}200 organisations actives`,
      '56 contacts',
      '78 échanges tenus',
      '9 échanges ce mois-ci',
    ])
  })

  it('writes the figures the page gives after its own', async () => {
    await renderInARouter(
      <DashboardFigures stats={myStats}>
        <li>2 rendez-vous à venir</li>
      </DashboardFigures>,
    )

    expect(theFigures().at(-1)).toBe('2 rendez-vous à venir')
  })

  it('writes a figure of one in the singular', async () => {
    await renderInARouter(<DashboardFigures stats={oneOfEach} />)

    expect(theFigures()).toEqual([
      '1 organisation active',
      '1 contact',
      '1 échange tenu',
      '1 échange ce mois-ci',
    ])
  })

  it('leads from the active organizations to their map, its name saying so', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(
      screen.getByRole('link', {
        name: `1${NARROW_NO_BREAK_SPACE}200 organisations actives${NO_BREAK_SPACE}: voir la carte des organisations`,
      }),
    ).toHaveAttribute('href', '/organizations?view=map')
  })

  it('leads from the contacts to their list', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(
      screen.getByRole('link', { name: `56 contacts${NO_BREAK_SPACE}: voir la liste des contacts` }),
    ).toHaveAttribute('href', '/contacts')
  })

  it("leads from this month's exchanges to the calendar, on today's month", async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(
      screen.getByRole('link', {
        name: `9 échanges ce mois-ci${NO_BREAK_SPACE}: voir le calendrier du mois`,
      }),
    ).toHaveAttribute('href', '/calendar?view=month')
  })

  it('keeps the held exchanges a plain figure, since no list holds them', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(screen.getByText('échanges tenus').closest('a')).toBeNull()
    expect(screen.getAllByRole('link')).toHaveLength(3)
  })
})
