import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The shortcuts of every page of the shell, on the SPA's routes. */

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

/** My account, which offers the campaigns. */
const me: Account = {
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: {
    self: { href: '/api/me', method: 'GET' },
    campaigns: { href: '/api/campaigns', method: 'GET' },
  },
}

const anEmptyDashboard = {
  organizationName: 'Babbage & Co',
  markers: [],
  stats: {
    activeOrganizations: 0,
    locatedOrganizations: 0,
    contacts: 0,
    exchanges: 0,
    exchangesThisMonth: 0,
  },
}

/** The API serves my account, the shell's reads and the given answers, by path and query or by path. */
function theApiAnswers(answers: Record<string, unknown> = {}) {
  theApi.mockImplementation(async (input) => {
    const url = new URL((input as Request).url)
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
      '/api/me/day': { today: [], next: [], _links: { self: { href: '/api/me/day', method: 'GET' } } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/dashboard': anEmptyDashboard,
      ...answers,
    }
    return Response.json(
      read[`${url.pathname}${url.search}`] ?? read[url.pathname] ?? { items: [], _links: {} },
    )
  })
}

/** A page of the shell, once its navigation shows. */
async function theShellAt(path: string) {
  const router = await renderTheSpaAt(path)
  await screen.findByRole('navigation', { name: 'Navigation principale' })
  return router
}

describe('the global shortcuts', () => {
  afterEach(() => theApi.mockReset())

  it.each([
    ['a', '/'],
    ['o', '/organizations'],
    ['c', '/contacts'],
    ['k', '/calendar'],
    ['m', '/campaigns'],
    ['r', '/settings/profile'],
  ])('lead G then %s to %s', async (letter, path) => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')

    await userEvent.keyboard(`g${letter}`)

    await waitFor(() => expect(router.state.location.pathname).toBe(path))
  })

  it('leads nowhere while I type in a field', async () => {
    theApiAnswers()
    const router = await theShellAt('/organizations')
    const field = await screen.findByRole('searchbox')

    await userEvent.type(field, 'gc')

    expect(field).toHaveValue('gc')
    expect(router.state.location.pathname).toBe('/organizations')
  })

  it.each([
    ['another key between G and the letter', 'gxc'],
    ['G held with Alt', '{Alt>}g{/Alt}c'],
    ['G held with Ctrl', '{Control>}g{/Control}c'],
    ['G held with ⌘', '{Meta>}g{/Meta}c'],
  ])('leads nowhere on %s', async (_, keys) => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')

    await userEvent.keyboard(keys)

    expect(router.state.location.pathname).toBe('/settings/reminders')
  })

  it('opens « Nouveau » on N', async () => {
    theApiAnswers()
    await theShellAt('/contacts')
    await waitFor(() => expect(screen.getByRole('button', { name: 'Nouveau' })).toBeEnabled())

    await userEvent.keyboard('n')

    expect(await screen.findByRole('menu')).toHaveTextContent('Noter un échange')
  })
})

/** The lines of a section of the help. */
function theLinesOf(section: string) {
  const list = within(screen.getByRole('dialog', { name: 'Raccourcis clavier' })).getByRole('list', {
    name: section,
  })
  return within(list)
    .getAllByRole('listitem')
    .map((line) => line.textContent)
}

describe('the help on « ? »', () => {
  afterEach(() => theApi.mockReset())

  it('lists every global shortcut, then those of the page', async () => {
    theApiAnswers()
    await theShellAt('/contacts')

    await userEvent.keyboard('?')

    expect(theLinesOf('Partout')).toEqual([
      'Aller à Aujourd’hui G puis A',
      'Aller aux organisations G puis O',
      'Aller aux contacts G puis C',
      'Aller au calendrier G puis K',
      'Aller aux campagnes G puis M',
      'Aller aux réglages G puis R',
      'Ouvrir « Nouveau » N',
      'Afficher les raccourcis ?',
      'Rechercher, agir… ⌘K',
    ])
    expect(theLinesOf('Sur cette page')).toEqual([
      'Ligne suivante ↓',
      'Ligne précédente ↑',
      'Ouvrir la fiche ↵',
      'Fermer l’aperçu Échap',
    ])
  })

  it('lists only the global shortcuts on a page that has none of its own', async () => {
    theApiAnswers()
    await theShellAt('/settings/reminders')

    await userEvent.keyboard('?')

    const help = screen.getByRole('dialog', { name: 'Raccourcis clavier' })
    expect(within(help).getAllByRole('list')).toHaveLength(1)
    expect(within(help).queryByText('Sur cette page')).not.toBeInTheDocument()
  })

  it('leaves the keys to itself while open: G then a letter leads nowhere', async () => {
    theApiAnswers()
    const router = await theShellAt('/contacts')
    await userEvent.keyboard('?')

    await userEvent.keyboard('go')

    expect(router.state.location.pathname).toBe('/contacts')
    expect(screen.getByRole('dialog', { name: 'Raccourcis clavier' })).toBeInTheDocument()
  })
})
