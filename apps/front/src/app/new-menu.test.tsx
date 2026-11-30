import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Organization } from '@/features/organizations/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { chooseTheShortcut } from '@/test/sales-date-picker'

/** « Nouveau », at the top of every page of the shell, on the SPA's routes: it opens the creation forms that exist. */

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

/** The organizations list offers every prospector to start prospecting. */
const theOrganizationsList = {
  '/api/organizations?q=': {
    items: [],
    _links: {
      self: { href: '/api/organizations', method: 'GET' },
      startProspecting: { href: '/api/organizations', method: 'POST' },
    },
  },
}

/**
 * A member who manages the personal data: my account offers the campaigns, their list offers to prepare one, the
 * contacts list offers to collect one.
 */
const aManagerOfThePersonalData = {
  ...theOrganizationsList,
  '/api/me': { ...me, _links: { ...me._links, campaigns: { href: '/api/campaigns', method: 'GET' } } },
  '/api/campaigns': {
    items: [],
    _links: {
      self: { href: '/api/campaigns', method: 'GET' },
      prepare: { href: '/api/campaigns', method: 'POST' },
    },
  },
  '/api/contacts?q=': {
    items: [],
    _links: {
      self: { href: '/api/contacts', method: 'GET' },
      collect: { href: '/api/contacts', method: 'POST' },
    },
  },
}

const ACME = '0190a1c0-0000-7000-8000-00000000a000'

const acme: Organization = {
  id: ACME,
  revision: 1,
  name: 'QA nouveau',
  legalIdentity: { corporateName: 'QA nouveau' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
}

/** Long enough for a member to open the menu before the answer comes. */
const A_NETWORK_DELAY_MS = 200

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
  },
}

type Sent = { method: string; path: string; body: unknown }

/**
 * The API serves my account, the shell's reads and the given answers. An answer is keyed by its path and query, by its
 * path alone, or by `POST <path>`. Any other read finds nothing. The read named `slowly` answers after a network's delay.
 */
function theApiAnswers(answers: Record<string, unknown> = {}, { slowly }: { slowly?: string } = {}) {
  const sent: Sent[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const url = new URL(request.url)
    if (`${url.pathname}${url.search}` === slowly)
      await new Promise((answer) => setTimeout(answer, A_NETWORK_DELAY_MS))
    if (request.method !== 'GET') {
      sent.push({ method: request.method, path: url.pathname, body: await request.json() })
      return Response.json(answers[`${request.method} ${url.pathname}`] ?? {}, { status: 201 })
    }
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
    return Response.json(
      read[`${url.pathname}${url.search}`] ?? read[url.pathname] ?? { items: [], _links: {} },
    )
  })
  return sent
}

/** Opens « Nouveau » as a member does, once its button is enabled. */
async function openTheNewMenu() {
  const button = await screen.findByRole('button', { name: 'Nouveau' })
  await waitFor(() => expect(button).toBeEnabled())
  await userEvent.click(button)
}

describe('« Nouveau »', () => {
  afterEach(() => theApi.mockReset())

  it.each(['/', '/contacts', '/calendar', '/campaigns', '/settings'])('is at the top of %s', async (path) => {
    theApiAnswers()
    await renderTheSpaAt(path)

    expect(await screen.findByRole('button', { name: 'Nouveau' })).toHaveTextContent('Nouveau')
  })

  it.each(['/api/contacts?q=', '/api/campaigns'])(
    'offers every creation the member has the right to as soon as it opens, though %s answers slowly',
    async (slowly) => {
      theApiAnswers(aManagerOfThePersonalData, { slowly })
      await renderTheSpaAt('/calendar')
      await openTheNewMenu()

      expect(screen.getAllByRole('menuitem').map((entry) => entry.textContent)).toEqual([
        'Noter un échange',
        'Planifier un échange',
        'Nouvelle action à faire',
        'Nouveau contact',
        'Commencer à prospecter',
        'Nouvelle campagne',
      ])
    },
  )

  it('offers no new campaign to a member whose account does not offer the campaigns', async () => {
    theApiAnswers({ ...aManagerOfThePersonalData, '/api/me': me })
    await renderTheSpaAt('/')

    await openTheNewMenu()

    expect(await screen.findByRole('menuitem', { name: 'Nouveau contact' })).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Nouvelle campagne' })).not.toBeInTheDocument()
  })

  it('offers no new campaign to a member whom the campaigns list does not offer to prepare one', async () => {
    theApiAnswers({
      ...aManagerOfThePersonalData,
      '/api/campaigns': { items: [], _links: { self: { href: '/api/campaigns', method: 'GET' } } },
    })
    await renderTheSpaAt('/')

    await openTheNewMenu()

    expect(await screen.findByRole('menuitem', { name: 'Nouveau contact' })).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Nouvelle campagne' })).not.toBeInTheDocument()
  })

  it('offers no new contact to a member the contacts list does not offer to collect one', async () => {
    theApiAnswers({
      ...aManagerOfThePersonalData,
      '/api/contacts?q=': { items: [], _links: { self: { href: '/api/contacts', method: 'GET' } } },
    })
    await renderTheSpaAt('/')

    await openTheNewMenu()

    expect(await screen.findByRole('menuitem', { name: 'Nouvelle campagne' })).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Nouveau contact' })).not.toBeInTheDocument()
  })

  it('offers not to start prospecting when the organizations list does not offer it', async () => {
    theApiAnswers({
      ...aManagerOfThePersonalData,
      '/api/organizations?q=': { items: [], _links: { self: { href: '/api/organizations', method: 'GET' } } },
    })
    await renderTheSpaAt('/')

    await openTheNewMenu()

    expect(await screen.findByRole('menuitem', { name: 'Nouveau contact' })).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Commencer à prospecter' })).not.toBeInTheDocument()
  })

  it('opens the form to start prospecting, which sends one request, as from the organizations list', async () => {
    const sent = theApiAnswers({
      ...theOrganizationsList,
      'POST /api/organizations': acme,
      [`/api/organizations/${ACME}`]: acme,
    })
    const router = await renderTheSpaAt('/calendar')

    await openTheNewMenu()
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Commencer à prospecter' }))
    await userEvent.type(await screen.findByLabelText('Raison sociale'), 'QA nouveau')
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    expect(await screen.findByRole('heading', { name: 'QA nouveau' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe(`/organizations/${ACME}`)
    expect(sent).toEqual([
      expect.objectContaining({
        method: 'POST',
        path: '/api/organizations',
        body: expect.objectContaining({
          legalIdentity: expect.objectContaining({ corporateName: 'QA nouveau' }),
        }),
      }),
    ])
  })

  it.each([
    ['Nouveau contact', '/contacts/new'],
    ['Nouvelle campagne', '/campaigns/new'],
  ])('leads « %s » to its form', async (entry, href) => {
    theApiAnswers(aManagerOfThePersonalData)
    await renderTheSpaAt('/')

    await openTheNewMenu()

    expect(await screen.findByRole('menuitem', { name: entry })).toHaveAttribute('href', href)
  })

  it('notes an exchange from the calendar with the organization chosen first by the search', async () => {
    const timeline = {
      items: [],
      toRedact: 0,
      _links: {
        self: { href: `/api/organizations/${ACME}/exchanges`, method: 'GET' },
        noteExchange: { href: `/api/organizations/${ACME}/exchanges`, method: 'POST' },
      },
    }
    const sent = theApiAnswers({
      '/api/organizations': { items: [{ id: ACME, name: 'QA nouveau', possibleDuplicates: [] }], _links: {} },
      [`/api/organizations/${ACME}/exchanges`]: timeline,
      [`POST /api/organizations/${ACME}/exchanges`]: timeline,
    })
    await renderTheSpaAt('/calendar')

    await openTheNewMenu()
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Noter un échange' }))
    const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })
    await userEvent.type(within(dialog).getByRole('searchbox'), 'QA')
    await userEvent.click(await within(dialog).findByRole('button', { name: 'QA nouveau' }))
    await within(dialog).findByRole('button', { name: /^Canal/ })
    await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(sent).toEqual([
      expect.objectContaining({ method: 'POST', path: `/api/organizations/${ACME}/exchanges` }),
    ])
  })

  it('notes a to-do for the organization chosen first by the search, which sends it once', async () => {
    const toDos = {
      items: [],
      _links: {
        self: { href: `/api/organizations/${ACME}/to-dos`, method: 'GET' },
        noteToDo: { href: `/api/organizations/${ACME}/to-dos`, method: 'POST' },
      },
    }
    const sent = theApiAnswers({
      '/api/organizations': { items: [{ id: ACME, name: 'QA nouveau', possibleDuplicates: [] }], _links: {} },
      [`/api/organizations/${ACME}/to-dos`]: toDos,
    })
    await renderTheSpaAt('/campaigns')

    await openTheNewMenu()
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Nouvelle action à faire' }))
    const search = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    expect(search).toHaveAccessibleDescription('Avec un contact ou une organisation, à choisir d’abord.')
    await userEvent.type(within(search).getByRole('searchbox'), 'QA')
    await userEvent.click(await within(search).findByRole('button', { name: 'QA nouveau' }))
    const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    await userEvent.type(await within(dialog).findByLabelText('Ce qu’il y a à faire'), 'Envoyer le devis')
    await chooseTheShortcut(userEvent, 'Aujourd’hui', 'Pour le')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Ajouter' }))

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(sent).toEqual([
      {
        method: 'POST',
        path: `/api/organizations/${ACME}/to-dos`,
        body: { text: 'Envoyer le devis', dueOn: '2026-11-18', dueAt: null },
      },
    ])
  })

  it('closes the search for a to-do on Escape, noting nothing', async () => {
    const sent = theApiAnswers()
    await renderTheSpaAt('/campaigns')

    await openTheNewMenu()
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Nouvelle action à faire' }))
    await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(sent).toEqual([])
  })

  it('opens the planning of an exchange with someone chosen first by the search', async () => {
    theApiAnswers()
    await renderTheSpaAt('/campaigns')

    await openTheNewMenu()
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Planifier un échange' }))

    const dialog = await screen.findByRole('dialog', { name: 'Planifier un échange' })
    expect(
      within(dialog).getByRole('searchbox', { name: 'Chercher un contact ou une organisation' }),
    ).toBeInTheDocument()
  })
})
