import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The tab bar at the foot of a phone's screen, on the SPA's routes: one hand is enough to go anywhere and to create. */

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
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const anEmptyDashboard = {
  organizationName: 'Babbage & Co',
  markers: [],
  stats: {
    activeOrganizations: 0,
    locatedOrganizations: 0,
    unlocatedOrganizations: 0,
    leadingRegions: [],
    otherLocatedOrganizations: 0,
    contacts: 0,
    exchanges: 0,
    exchangesThisMonth: 0,
    exchangesByMonth: [],
  },
}

/** A member who may collect a contact: the contacts list offers it. The organizations list offers to start prospecting. */
const aMemberWhoMayCollectAContact = {
  '/api/organizations': {
    items: [],
    _links: {
      self: { href: '/api/organizations', method: 'GET' },
      startProspecting: { href: '/api/organizations', method: 'POST' },
    },
  },
  '/api/contacts': {
    items: [],
    _links: {
      self: { href: '/api/contacts', method: 'GET' },
      collect: { href: '/api/contacts', method: 'POST' },
    },
  },
}

/** Long enough for a member to touch « + » before the answer comes. */
const A_NETWORK_DELAY_MS = 200

/**
 * The API serves my account, an empty day, an empty dashboard and the given answers, by their paths. Any other read
 * finds nothing. The read named `slowly` answers after a network's delay.
 */
function theApiAnswersAnEmptyDay(
  answers: Record<string, unknown> = {},
  { slowly }: { slowly?: string } = {},
) {
  theApi.mockImplementation(async (input) => {
    const path = new URL((input as Request).url).pathname
    if (path === slowly) await new Promise((answer) => setTimeout(answer, A_NETWORK_DELAY_MS))
    const read: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': {
        connections: [],
        _links: { self: { href: '/api/me/connections', method: 'GET' } },
      },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: '/api/me/reminders', method: 'GET' } },
      },
      '/api/me/day': {
        today: [],
        next: [],
        upcoming: 0,
        _links: { self: { href: '/api/me/day', method: 'GET' } },
      },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/dashboard': anEmptyDashboard,
      ...answers,
    }
    return Response.json(read[path] ?? { items: [], _links: {} })
  })
}

function theTabBar() {
  return screen.findByRole('navigation', { name: 'Onglets' })
}

describe('the tab bar of a phone', () => {
  afterEach(() => theApi.mockReset())

  it('offers « Aujourd’hui », « Agenda », « + » to create, « Organisations » and « Contacts », in that order', async () => {
    theApiAnswersAnEmptyDay()
    await renderTheSpaAt('/')

    const tabs = [...(await theTabBar()).querySelectorAll('a, button')].map((tab) => [
      tab.getAttribute('aria-label') ?? tab.textContent,
      tab.getAttribute('href'),
    ])

    expect(tabs).toEqual([
      ['Aujourd’hui', '/'],
      ['Agenda', '/calendar'],
      ['Créer', null],
      ['Organisations', '/organizations'],
      ['Contacts', '/contacts'],
    ])
  })

  it('marks the tab of the page shown, and only that one', async () => {
    theApiAnswersAnEmptyDay()
    await renderTheSpaAt('/calendar')

    const tabBar = within(await theTabBar())
    const marked = tabBar.getAllByRole('link').filter((tab) => tab.dataset.status === 'active')
    expect(marked.map((tab) => tab.textContent)).toEqual(['Agenda'])
    expect(tabBar.getByRole('link', { name: 'Agenda' })).toHaveAttribute('aria-current', 'page')
  })

  it.each([
    ['in the ink of the page', 'data-[status=active]:text-foreground'],
    ['by a gold mark above it', 'data-[status=active]:before:opacity-100'],
  ])('shows the tab of the page shown %s', async (_how, mark) => {
    theApiAnswersAnEmptyDay()
    await renderTheSpaAt('/calendar')

    expect(within(await theTabBar()).getByRole('link', { name: 'Agenda' })).toHaveClass(mark)
  })

  it('keeps the actions of « Commencer à prospecter » above the tab bar', async () => {
    theApiAnswersAnEmptyDay()
    await renderTheSpaAt('/organizations/new')

    const theActions = (await screen.findByRole('button', { name: 'Annuler' })).parentElement
    expect(theActions).toHaveClass('sticky', 'bottom-[var(--tab-bar,0px)]')
  })

  it('opens with « + » the creations that « Nouveau » offers, once it knows what the member may create', async () => {
    theApiAnswersAnEmptyDay(aMemberWhoMayCollectAContact, { slowly: '/api/contacts' })
    await renderTheSpaAt('/')

    const theNewTab = within(await theTabBar()).getByRole('button', { name: 'Créer' })
    await waitFor(() => expect(theNewTab).toBeEnabled())
    await userEvent.click(theNewTab)

    expect((await screen.findAllByRole('menuitem')).map((entry) => entry.textContent)).toEqual([
      'Noter un échange',
      'Planifier un échange',
      'Nouvelle action à faire',
      'Nouveau contact',
      'Commencer à prospecter',
    ])
  })
})
