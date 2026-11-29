import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The calendar on the SPA's routes. The URL holds its view and its day, and the back button goes back through them. */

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

const me: Account = {
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: {
    legalIdentity: { corporateName: 'Babbage & Co' },
    address: { street: null, postalCode: '57000', city: 'Metz', country: 'FR' },
  },
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const A_DAY = '2026-11-16'

/** The API serves my account, no connection, and an empty calendar for any period. */
function theApiAnswersAnEmptyCalendar() {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const self = { self: { href: pathname, method: 'GET' } }
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: self },
    }
    return Response.json(
      answers[pathname] ?? { items: [], toDos: [], contactsToAttach: [], late: [], _links: self },
    )
  })
}

describe('the calendar in the URL', () => {
  beforeEach(theApiAnswersAnEmptyCalendar)

  afterEach(() => {
    theApi.mockReset()
  })

  it('writes the view chosen by its key in the URL, the back button returning to the former one', async () => {
    const router = await renderTheSpaAt(`/calendar?view=day&date=${A_DAY}`)
    await screen.findByRole('heading', { name: 'Calendrier' })

    await userEvent.keyboard('m')

    await vi.waitFor(() => expect(router.state.location.search).toEqual({ view: 'month', date: A_DAY }))
    router.history.back()
    await vi.waitFor(() => expect(router.state.location.search).toEqual({ view: 'day', date: A_DAY }))
  })

  it('shows the public holidays of my account’s region, Alsace-Moselle for Metz', async () => {
    await renderTheSpaAt('/calendar?view=month&date=2027-03-10')

    expect(
      await screen.findByRole('listitem', {
        name: 'vendredi 26 mars 2027, férié, Vendredi saint, Alsace-Moselle',
      }),
    ).toBeInTheDocument()
  })

  it('writes the families the legend hides in the URL', async () => {
    const router = await renderTheSpaAt(`/calendar?view=month&date=${A_DAY}`)
    await screen.findByRole('heading', { name: 'Calendrier' })

    await userEvent.click(screen.getByRole('button', { name: 'Écrits' }))

    await vi.waitFor(() =>
      expect(router.state.location.search).toEqual({ view: 'month', date: A_DAY, hide: ['written'] }),
    )
    expect(screen.getByRole('button', { name: 'Écrits' })).toHaveAttribute('aria-pressed', 'false')
  })

  it('keeps what the legend hides when the view changes', async () => {
    const router = await renderTheSpaAt(
      `/calendar?view=day&date=${A_DAY}&hide=${encodeURIComponent('["toDo"]')}`,
    )
    await screen.findByRole('heading', { name: 'Calendrier' })

    await userEvent.keyboard('m')

    await vi.waitFor(() =>
      expect(router.state.location.search).toEqual({ view: 'month', date: A_DAY, hide: ['toDo'] }),
    )
  })
  it('shows every family when the URL hides something the legend does not name', async () => {
    await renderTheSpaAt(`/calendar?view=month&date=${A_DAY}&hide=${encodeURIComponent('["nothing"]')}`)
    const legend = await screen.findByRole('group', { name: 'Afficher' })

    expect(within(legend).getAllByRole('button', { pressed: true })).toHaveLength(5)
  })
})
