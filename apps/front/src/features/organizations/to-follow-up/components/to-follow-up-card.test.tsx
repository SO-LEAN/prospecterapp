import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen } from '@testing-library/react'
import { Suspense } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { theMomentOfTheTest } from '@/test/the-moment-of-the-tests'
import type { WhoToFollowUp } from '../queries'
import { ToFollowUpCard } from './to-follow-up-card'

/** « À relancer » as « Aujourd’hui » shows it, with the app's cache, where data stays fresh for 30 s. */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const SAFRAN_LEFT_QUIET: WhoToFollowUp = {
  quietForDays: 14,
  items: [
    {
      id: 'safran',
      name: 'Safran SA',
      reason: 'quiet',
      quietDays: 17,
      lastExchange: { at: '2026-10-27T09:00:00Z', channel: 'call' },
      missedCallAt: null,
      _links: { organization: { href: '/api/organizations/safran', method: 'GET' } },
    },
  ],
  _links: { self: { href: '/api/me/organizations-to-follow-up', method: 'GET' } },
}

const NOBODY: WhoToFollowUp = { ...SAFRAN_LEFT_QUIET, items: [] }

function theApiAnswers(whoToFollowUp: WhoToFollowUp) {
  theApi.mockImplementation(async () => Response.json(whoToFollowUp))
}

/** The time to note an action on an organization's page, then to come back. */
const A_FEW_SECONDS = 5_000

const theAppsCache = () =>
  new QueryClient({ defaultOptions: { queries: { staleTime: 30_000, retry: false } } })

function showTheCard(queryClient: QueryClient) {
  return renderInARouter(
    <QueryClientProvider client={queryClient}>
      <Suspense>
        <ToFollowUpCard />
      </Suspense>
    </QueryClientProvider>,
  )
}

describe('« À relancer »', () => {
  it('reads who to follow up again each time it shows, as an action added elsewhere may have removed one', async () => {
    const queryClient = theAppsCache()
    theApiAnswers(SAFRAN_LEFT_QUIET)
    const first = await showTheCard(queryClient)
    expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
    first.unmount()

    theApiAnswers(NOBODY)
    vi.setSystemTime(theMomentOfTheTest().getTime() + A_FEW_SECONDS)
    await showTheCard(queryClient)

    expect(
      await screen.findByText('Aucune organisation à relancer après 14 jours de silence.'),
    ).toBeInTheDocument()
  })
})
