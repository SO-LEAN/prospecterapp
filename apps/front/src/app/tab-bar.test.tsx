import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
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
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    dashboard: { href: '/api/dashboard', method: 'GET' },
    calendar: { href: '/api/me/calendar', method: 'GET' },
    organizations: { href: '/api/organizations', method: 'GET' },
    contacts: { href: '/api/contacts', method: 'GET' },
  },
}

/** My account as it links only the dashboard and the organizations. */
const meLinkingTwoSections: Account = {
  ...me,
  _links: { self: me._links.self, dashboard: me._links.dashboard, organizations: me._links.organizations },
}

/** My account as it links the calendar and the contacts, but neither the dashboard nor the organizations. */
const meLinkingTheOtherSections: Account = {
  ...me,
  _links: { self: me._links.self, calendar: me._links.calendar, contacts: me._links.contacts },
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
    opportunities: NO_OPPORTUNITY_FIGURES,
  },
}

/** A member who may collect a contact and start prospecting: my account offers both. */
const aMemberWhoMayCollectAContact = {
  '/api/me': {
    ...me,
    _links: {
      ...me._links,
      startProspecting: { href: '/api/organizations', method: 'POST' },
      collect: { href: '/api/contacts', method: 'POST' },
    },
  },
}

/**
 * The API serves my account, an empty day, an empty dashboard and the given answers, by their paths. Any other read
 * finds nothing.
 */
function theApiAnswersAnEmptyDay(answers: Record<string, unknown> = {}) {
  theApi.mockImplementation(async (input) => {
    const path = new URL((input as Request).url).pathname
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

  it('offers only the tabs of the sections my account links, « + » still among them', async () => {
    theApiAnswersAnEmptyDay({ '/api/me': meLinkingTwoSections })
    await renderTheSpaAt('/')

    await within(await theTabBar()).findByRole('link', { name: 'Aujourd’hui' })
    const tabs = [...(await theTabBar()).querySelectorAll('a, button')].map(
      (tab) => tab.getAttribute('aria-label') ?? tab.textContent,
    )

    expect(tabs).toEqual(['Aujourd’hui', 'Créer', 'Organisations'])
  })

  it('leaves out the tabs of the sections my account does not link', async () => {
    theApiAnswersAnEmptyDay({ '/api/me': meLinkingTheOtherSections })
    await renderTheSpaAt('/calendar')

    await within(await theTabBar()).findByRole('link', { name: 'Agenda' })
    const tabs = [...(await theTabBar()).querySelectorAll('a, button')].map(
      (tab) => tab.getAttribute('aria-label') ?? tab.textContent,
    )

    expect(tabs).toEqual(['Agenda', 'Créer', 'Contacts'])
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
    theApiAnswersAnEmptyDay(aMemberWhoMayCollectAContact)
    await renderTheSpaAt('/organizations/new')

    const theActions = (await screen.findByRole('button', { name: 'Annuler' })).parentElement
    expect(theActions).toHaveClass('sticky', 'bottom-[var(--tab-bar,0px)]')
  })

  it('opens with « + » the creations that « Nouveau » offers', async () => {
    theApiAnswersAnEmptyDay(aMemberWhoMayCollectAContact)
    await renderTheSpaAt('/')

    await userEvent.click(within(await theTabBar()).getByRole('button', { name: 'Créer' }))

    expect((await screen.findAllByRole('menuitem')).map((entry) => entry.textContent)).toEqual([
      'Noter un échange',
      'Planifier un échange',
      'Nouvelle action à faire',
      'Nouveau contact',
      'Commencer à prospecter',
    ])
  })
})
