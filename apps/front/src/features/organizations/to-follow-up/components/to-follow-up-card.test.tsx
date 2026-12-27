import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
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

/** Kiabi, whose call planned on 2 November at 14:00 UTC was never logged, then Safran, left quiet. */
const KIABI_MISSED_THEN_SAFRAN: WhoToFollowUp = {
  ...SAFRAN_LEFT_QUIET,
  items: [
    {
      id: 'kiabi',
      name: 'Kiabi SAS',
      reason: 'missedCall',
      quietDays: 30,
      lastExchange: { at: '2026-10-19T09:00:00Z', channel: 'email' },
      missedCallAt: '2026-11-02T14:00:00Z',
      _links: { organization: { href: '/api/organizations/kiabi', method: 'GET' } },
    },
    ...SAFRAN_LEFT_QUIET.items,
  ],
}

/** Seven organizations left quiet, the quietest first. */
const SEVEN_LEFT_QUIET: WhoToFollowUp = {
  ...SAFRAN_LEFT_QUIET,
  items: [30, 29, 28, 27, 26, 25, 24].map((quietDays) => ({
    ...(SAFRAN_LEFT_QUIET.items[0] as WhoToFollowUp['items'][number]),
    id: `quiet-${quietDays}`,
    name: `Silencieuse ${quietDays}`,
    quietDays,
  })),
}

const NOBODY: WhoToFollowUp = { ...SAFRAN_LEFT_QUIET, items: [] }

function theApiAnswers(whoToFollowUp: WhoToFollowUp) {
  theApi.mockImplementation(async () => Response.json(whoToFollowUp))
}

/** The time to note an action on an organization's page, then to come back. */
const A_FEW_SECONDS = 5_000

/** The address of the last request the card sent. */
function lastAsked() {
  const input = theApi.mock.lastCall?.[0]
  return new URL(input instanceof Request ? input.url : String(input))
}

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

  it('shows the five organizations to follow up first, then unfolds the others in place, and folds them again', async () => {
    theApiAnswers(SEVEN_LEFT_QUIET)
    await showTheCard(theAppsCache())
    const card = await screen.findByRole('region', { name: 'À relancer' })
    const names = () =>
      within(card)
        .getAllByRole('link')
        .map((link) => link.textContent)
    expect(await within(card).findAllByRole('link')).toHaveLength(5)
    expect(names()).toEqual([
      'Silencieuse 30',
      'Silencieuse 29',
      'Silencieuse 28',
      'Silencieuse 27',
      'Silencieuse 26',
    ])

    await userEvent.click(within(card).getByRole('button', { name: 'Voir tout (7)' }))
    expect(names()).toHaveLength(7)

    await userEvent.click(within(card).getByRole('button', { name: 'Réduire' }))
    expect(names()).toHaveLength(5)
  })

  it('unfolds nothing when exactly five organizations are to follow up', async () => {
    theApiAnswers({ ...SEVEN_LEFT_QUIET, items: SEVEN_LEFT_QUIET.items.slice(0, 5) })
    await showTheCard(theAppsCache())

    const card = await screen.findByRole('region', { name: 'À relancer' })
    expect(await within(card).findAllByRole('link')).toHaveLength(5)
    expect(within(card).queryByRole('button')).not.toBeInTheDocument()
  })

  it('offers to see them all only when more than five are to follow up', async () => {
    theApiAnswers(SAFRAN_LEFT_QUIET)
    await showTheCard(theAppsCache())

    const card = await screen.findByRole('region', { name: 'À relancer' })
    await within(card).findByRole('link', { name: 'Safran SA' })
    expect(within(card).queryByRole('button')).not.toBeInTheDocument()
  })

  it('says why each organization is to follow up, its missed call or how long it has been quiet', async () => {
    theApiAnswers(KIABI_MISSED_THEN_SAFRAN)
    await showTheCard(theAppsCache())

    const card = await screen.findByRole('region', { name: 'À relancer' })
    const lines = await within(card).findAllByRole('listitem')
    expect(lines.map((line) => line.textContent)).toEqual([
      expect.stringMatching(/^Kiabi SASAppel manqué du .+ · \d+h00$/),
      'Safran SASilencieuse depuis 17 jours',
    ])
  })

  it('says what it lists, and counts the organizations to follow up for a screen reader', async () => {
    theApiAnswers(KIABI_MISSED_THEN_SAFRAN)
    await showTheCard(theAppsCache())

    const card = await screen.findByRole('region', { name: 'À relancer' })
    expect(
      await within(card).findByText('Sans prochaine étape depuis 14 jours, ou un appel manqué'),
    ).toBeInTheDocument()
    expect(within(card).getByText('2 organisations à relancer')).toBeInTheDocument()
  })

  it('counts nothing when nobody is to follow up', async () => {
    theApiAnswers(NOBODY)
    await showTheCard(theAppsCache())

    const card = await screen.findByRole('region', { name: 'À relancer' })
    await within(card).findByText('Aucune organisation à relancer après 14 jours de silence.')
    expect(within(card).queryByText(/organisations? à relancer$/)).not.toBeInTheDocument()
  })

  it('asks who to follow up on the reader’s clock', async () => {
    theApiAnswers(NOBODY)
    await showTheCard(theAppsCache())

    await screen.findByRole('region', { name: 'À relancer' })
    const asked = lastAsked()
    expect(asked.pathname).toBe('/api/me/organizations-to-follow-up')
    expect(asked.searchParams.get('timeZone')).toBe(Intl.DateTimeFormat().resolvedOptions().timeZone)
  })
})
