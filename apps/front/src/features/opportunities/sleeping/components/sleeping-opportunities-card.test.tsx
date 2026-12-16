import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import { Suspense } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import type { SleepingOpportunities } from '../queries'
import { SleepingOpportunitiesCard } from './sleeping-opportunities-card'

/** « Opportunités qui dorment » as « Aujourd’hui » shows it. */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const AUDIT = '01a265ec-3f12-76bc-8da4-2688a959c02d'

/** « Audit SI 2027 », in proposal with Safran for 21 days, then « TMA 2027 », whose organization is no longer followed. */
const AUDIT_THEN_TMA: SleepingOpportunities = {
  asleepAfterDays: 14,
  items: [
    {
      id: AUDIT,
      name: 'Audit SI 2027',
      organization: { id: 'safran', name: 'Safran SA' },
      stage: 'proposal',
      daysAsleep: 21,
      _links: { self: { href: `/api/opportunities/${AUDIT}`, method: 'GET' } },
    },
    {
      id: 'tma',
      name: 'TMA 2027',
      organization: { id: 'kiabi', name: null },
      stage: 'discovery',
      daysAsleep: 15,
      _links: { self: { href: '/api/opportunities/tma', method: 'GET' } },
    },
  ],
  _links: { self: { href: '/api/me/sleeping-opportunities', method: 'GET' } },
}

const NONE: SleepingOpportunities = { ...AUDIT_THEN_TMA, items: [] }

function theApiAnswers(sleeping: SleepingOpportunities) {
  theApi.mockImplementation(async () => Response.json(sleeping))
}

/** The address of the last request the card sent. */
function lastAsked() {
  const input = theApi.mock.lastCall?.[0]
  return new URL(input instanceof Request ? input.url : String(input))
}

function showTheCard() {
  return renderInARouter(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <Suspense>
        <SleepingOpportunitiesCard />
      </Suspense>
    </QueryClientProvider>,
  )
}

describe('« Opportunités qui dorment »', () => {
  it('says of each opportunity with whom, at which stage, and for how long it sleeps', async () => {
    theApiAnswers(AUDIT_THEN_TMA)
    await showTheCard()

    const card = await screen.findByRole('region', { name: 'Opportunités qui dorment' })
    const lines = await within(card).findAllByRole('listitem')
    expect(lines.map((line) => line.textContent)).toEqual([
      'Audit SI 2027Safran SA · PropositionDort depuis 21 jours',
      'TMA 2027Entreprise qui n’est plus suivie · DécouverteDort depuis 15 jours',
    ])
  })

  it('opens each opportunity on the pipeline', async () => {
    theApiAnswers(AUDIT_THEN_TMA)
    await showTheCard()

    const card = await screen.findByRole('region', { name: 'Opportunités qui dorment' })
    expect(await within(card).findByRole('link', { name: 'Audit SI 2027' })).toHaveAttribute(
      'href',
      `/pipeline?opportunity=${AUDIT}`,
    )
  })

  it('says that none sleeps after the days without activity', async () => {
    theApiAnswers(NONE)
    await showTheCard()

    const card = await screen.findByRole('region', { name: 'Opportunités qui dorment' })
    expect(
      await within(card).findByText('Aucune opportunité ne dort après 14 jours sans activité.'),
    ).toBeInTheDocument()
    expect(within(card).queryByRole('list')).not.toBeInTheDocument()
  })

  it('asks which opportunities sleep on the reader’s clock', async () => {
    theApiAnswers(NONE)
    await showTheCard()

    await screen.findByRole('region', { name: 'Opportunités qui dorment' })
    const asked = lastAsked()
    expect(asked.pathname).toBe('/api/me/sleeping-opportunities')
    expect(asked.searchParams.get('timeZone')).toBe(Intl.DateTimeFormat().resolvedOptions().timeZone)
  })
})
