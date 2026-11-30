import { screen } from '@testing-library/react'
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
}

/** The figure under a label, and the line that details it, as the screen writes them. */
function figureOf(label: string) {
  const figure = screen.getByText(label).nextElementSibling
  return [figure?.textContent, figure?.nextElementSibling?.textContent]
}

describe('the figures of the dashboard', () => {
  it('shows each figure of my organization under its label, with the line that details it', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(figureOf('Organisations actives')).toEqual([
      `1${NARROW_NO_BREAK_SPACE}200`,
      '340 placées sur la carte',
    ])
    expect(figureOf('Contacts')).toEqual(['56', 'personnes suivies'])
    expect(figureOf('Échanges tenus')).toEqual(['78', 'faits ou manqués'])
    expect(figureOf('Échanges ce mois-ci')).toEqual(['9', 'Novembre 2026'])
  })

  it('says that none of the active organizations is on the map yet', async () => {
    await renderInARouter(<DashboardFigures stats={{ ...myStats, locatedOrganizations: 0 }} />)

    expect(figureOf('Organisations actives')).toEqual([
      `1${NARROW_NO_BREAK_SPACE}200`,
      'aucune placée sur la carte',
    ])
  })

  it('shows the located organizations only in the line that details the active ones', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(screen.queryByText('Organisations géolocalisées')).not.toBeInTheDocument()
  })

  it('shows the figure it is given after its own', async () => {
    await renderInARouter(
      <DashboardFigures stats={myStats}>
        <p>Rendez-vous à venir</p>
      </DashboardFigures>,
    )

    expect(screen.getByText('Rendez-vous à venir')).toBeInTheDocument()
  })

  it('leads from the active organizations to their list, its name saying so', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(
      screen.getByRole('link', {
        name: `1${NARROW_NO_BREAK_SPACE}200 Organisations actives${NO_BREAK_SPACE}: voir la liste des organisations`,
      }),
    ).toHaveAttribute('href', '/organizations')
  })

  it('leads from the contacts to their list', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(
      screen.getByRole('link', { name: `56 Contacts${NO_BREAK_SPACE}: voir la liste des contacts` }),
    ).toHaveAttribute('href', '/contacts')
  })

  it("leads from this month's exchanges to the calendar, on today's month", async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(
      screen.getByRole('link', {
        name: `9 Échanges ce mois-ci${NO_BREAK_SPACE}: voir le calendrier du mois`,
      }),
    ).toHaveAttribute('href', '/calendar?view=month')
  })

  it('keeps the held exchanges a plain figure, since no list holds them', async () => {
    await renderInARouter(<DashboardFigures stats={myStats} />)

    expect(screen.getByText('Échanges tenus').closest('a')).toBeNull()
    expect(screen.getAllByRole('link')).toHaveLength(3)
  })
})
