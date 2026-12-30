import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { Organization } from '@/features/organizations/queries'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The shell's shortcuts, on every page, on the SPA's routes. */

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
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    campaigns: { href: '/api/campaigns', method: 'GET' },
  },
}

/** My account, which also offers to start prospecting an organization. */
const iMayStartProspecting: Account = {
  ...me,
  _links: { ...me._links, startProspecting: { href: '/api/organizations', method: 'POST' } },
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

const self = (href: string) => ({ self: { href, method: 'GET' } })

/** Long enough for a page's code and data to load on a busy runner, as under the mutation. */
const THE_PAGE_LOADED = { timeout: 3_000 }

const TO_DO = '0190a1c0-0000-7000-8000-0000000070d0'

/** A to-do due today, which « À traiter » shows. */
const somethingToProcess = {
  items: [],
  toDos: [
    {
      toDo: {
        id: TO_DO,
        text: 'Envoyer le CV à Nicolas Bonnet',
        dueOn: '2026-11-18',
        dueAt: null,
        doneAt: null,
        heldBy: { name: { firstName: 'Alan', lastName: 'Turing' } },
        contact: null,
        _links: self(`/api/to-dos/${TO_DO}`),
      },
      daysOverdue: 0,
    },
  ],
  contactsToAttach: [],
  _links: self('/api/me/exchanges-to-process'),
}

const sophieFound = {
  items: [
    {
      id: '0190a1c0-0000-7000-8000-00000000b001',
      name: { firstName: 'Sophie', lastName: 'Safra' },
      title: 'ms',
      jobTitle: 'Acheteuse',
      contactDetails: { links: [] },
      masked: false,
      organizations: [],
      tags: { own: [], automatic: [], inherited: [] },
      _links: { self: { href: '/api/contacts/0190a1c0-0000-7000-8000-00000000b001', method: 'GET' } },
    },
  ],
  _links: self('/api/contacts'),
}

const AN_ORGANIZATION = '0190a1c0-0000-7000-8000-00000000a001'

/** An organization's card, as the API serves it. */
const anOrganization: Organization = {
  id: AN_ORGANIZATION,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'Safran SA',
  legalIdentity: { corporateName: 'Safran SA' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  holdingId: null,
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: { self: { href: `/api/organizations/${AN_ORGANIZATION}`, method: 'GET' } },
}

const A_CONTACT = '0190a1c0-0000-7000-8000-00000000b001'

/** A contact's card, as the API serves it. */
const aContact: Contact = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: A_CONTACT,
  revision: 1,
  name: { firstName: 'Sophie', lastName: 'Safra' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'ms',
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: { href: `/api/contacts/${A_CONTACT}`, method: 'GET' } },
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

/** The window scrolls, as far as jsdom can tell: it does not lay the page out. */
function iScrollTheWindowTo(top: number) {
  vi.spyOn(window, 'scrollY', 'get').mockReturnValue(top)
  document.dispatchEvent(new Event('scroll'))
}

/** A page of the shell, once its navigation shows. */
async function theShellAt(path: string) {
  const router = await renderTheSpaAt(path)
  await screen.findByRole('navigation', { name: 'Navigation principale' })
  return router
}

/** The calendar reads the screen's width, which jsdom does not know. */
beforeAll(() => {
  window.matchMedia = (query: string) =>
    ({
      matches: false,
      media: query,
      addEventListener: () => undefined,
      removeEventListener: () => undefined,
    }) as unknown as MediaQueryList
})

const anEmptyCalendar = { items: [], toDos: [], late: [], _links: self('/api/me/calendar') }

describe('the global shortcuts', () => {
  afterEach(() => {
    theApi.mockReset()
    vi.restoreAllMocks()
  })

  it('lead G then A to « Aujourd’hui » from the calendar, whose A would show its agenda', async () => {
    theApiAnswers({ '/api/me/calendar': anEmptyCalendar })
    const router = await theShellAt('/calendar')
    await screen.findByRole('heading', { name: 'Calendrier', level: 1 })

    await userEvent.keyboard('ga')

    await waitFor(() => expect(router.state.location.pathname).toBe('/'))
  })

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
    await screen.findByRole('button', { name: 'Nouveau' })

    await userEvent.keyboard('n')

    expect(await screen.findByRole('menu')).toHaveTextContent('Noter un échange')
  })

  it('goes back on Backspace to the page I came from', async () => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')
    await router.navigate({ to: '/organizations' })
    await screen.findByRole('searchbox')

    await userEvent.keyboard('{Backspace}')

    await waitFor(() => expect(router.state.location.pathname).toBe('/settings/reminders'))
  })

  it('goes back on Backspace to where I left the page I came from', async () => {
    theApiAnswers()
    const scrollTo = vi.spyOn(window, 'scrollTo').mockImplementation(() => undefined)
    const router = await theShellAt('/settings/reminders')
    iScrollTheWindowTo(480)
    await router.navigate({ to: '/organizations' })
    await screen.findByRole('searchbox')
    scrollTo.mockClear()

    await userEvent.keyboard('{Backspace}')

    await waitFor(() => expect(router.state.location.pathname).toBe('/settings/reminders'))
    await waitFor(() => expect(scrollTo).toHaveBeenCalledWith(expect.objectContaining({ top: 480 })))
  })

  it('stays on the page when I open the help with ?, though I came from another page', async () => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')
    await router.navigate({ to: '/organizations' })
    await screen.findByRole('searchbox')

    await userEvent.keyboard('?')

    expect(await screen.findByRole('dialog', { name: 'Raccourcis clavier' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/organizations')
  })

  it('erases on Backspace in a field, and stays on the page', async () => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')
    await router.navigate({ to: '/organizations' })
    const field = await screen.findByRole('searchbox')
    const back = vi.spyOn(router.history, 'back')

    await userEvent.type(field, 'ab{Backspace}')

    expect(field).toHaveValue('a')
    expect(back).not.toHaveBeenCalled()
  })

  it('stays on the page on Backspace while a dialog is open', async () => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')
    await router.navigate({ to: '/organizations' })
    await screen.findByRole('searchbox')
    await userEvent.keyboard('?')
    await screen.findByRole('dialog', { name: 'Raccourcis clavier' })
    const back = vi.spyOn(router.history, 'back')

    await userEvent.keyboard('{Backspace}')

    expect(back).not.toHaveBeenCalled()
    expect(screen.getByRole('dialog', { name: 'Raccourcis clavier' })).toBeInTheDocument()
  })

  it('stays on the page on Backspace outside a form with unsaved changes', async () => {
    theApiAnswers({ '/api/me': iMayStartProspecting })
    const router = await theShellAt('/settings/reminders')
    await router.navigate({ to: '/organizations/new' })
    await userEvent.type(await screen.findByLabelText('Raison sociale'), 'Babbage & Co')
    await userEvent.click(screen.getByRole('heading', { level: 1 }))
    const back = vi.spyOn(router.history, 'back')

    await userEvent.keyboard('{Backspace}')

    expect(back).not.toHaveBeenCalled()
  })

  /** user-event reads « [[ » as the key [ alone. */
  it('stays on the page on [, which no longer goes back', async () => {
    theApiAnswers()
    const router = await theShellAt('/settings/reminders')
    await router.navigate({ to: '/organizations' })
    await screen.findByRole('searchbox')
    const back = vi.spyOn(router.history, 'back')

    await userEvent.keyboard('[[')

    expect(back).not.toHaveBeenCalled()
  })

  it('stays in the application on Backspace when the tab opened on a list', async () => {
    theApiAnswers()
    const router = await theShellAt('/organizations')
    const back = vi.spyOn(router.history, 'back')

    await userEvent.keyboard('{Backspace}')

    expect(back).not.toHaveBeenCalled()
    expect(router.state.location.pathname).toBe('/organizations')
  })

  it.each([
    ['an organization', `/organizations/${AN_ORGANIZATION}`, '/organizations'],
    ['a contact', `/contacts/${A_CONTACT}`, '/contacts'],
    ['a campaign', '/campaigns/0190a1c0-0000-7000-8000-00000000c001', '/campaigns'],
  ])('leads to the list on Backspace when the tab opened on %s', async (_, card, list) => {
    theApiAnswers({
      [`/api/organizations/${AN_ORGANIZATION}`]: anOrganization,
      [`/api/contacts/${A_CONTACT}`]: aContact,
    })
    const router = await theShellAt(card)

    await userEvent.keyboard('{Backspace}')

    await waitFor(() => expect(router.state.location.pathname).toBe(list))
  })

  it('keeps the tags chosen in the URL when I open the help or « Nouveau »', async () => {
    theApiAnswers()
    const router = await theShellAt('/contacts?tags=IT_SERVICES_FIRM')
    await screen.findByRole('button', { name: 'Nouveau' })

    await userEvent.keyboard('?')
    await userEvent.keyboard('{Escape}')
    await userEvent.keyboard('n')

    expect(await screen.findByRole('menu')).toBeInTheDocument()
    expect(router.state.location.href).toContain('tags=IT_SERVICES_FIRM')
  })
})

/** A help section's lines. */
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
    theApiAnswers({ '/api/contacts': sophieFound })
    await theShellAt('/contacts')
    await screen.findByText('Sophie Safra')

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
      'Revenir à la page précédente Retour arrière',
      'Revenir à la page précédente, avec le navigateur Alt ←',
      'Rechercher, agir… ⌘K',
    ])
    expect(theLinesOf('Sur cette page')).toEqual([
      'Ligne suivante ↓',
      'Ligne suivante J',
      'Ligne précédente ↑',
      'Ligne précédente K',
      'Ouvrir l’aperçu, puis la fiche ↵',
      'Fermer l’aperçu Échap',
      'Noter un échange L',
      'Planifier un échange P',
      'Noter une action à faire A',
    ])
  })

  it.each([
    [
      '« Aujourd’hui », with something to process',
      '/',
      'Envoyer le CV à Nicolas Bonnet',
      { '/api/me/exchanges-to-process': somethingToProcess },
      [
        'Ligne suivante J',
        'Ligne précédente K',
        'Action ou échange fait F',
        'Échange manqué M',
        'Reporter l’action, déplacer l’échange R',
        'Annuler l’échange X',
        'Supprimer l’action Suppr',
        'Rattacher le contact T',
        'Planifier un échange P',
      ],
    ],
    [
      'the calendar',
      '/calendar',
      /^Raccourcis : T aujourd/,
      { '/api/me/calendar': anEmptyCalendar },
      [
        'Revenir à aujourd’hui T',
        'Période précédente ←',
        'Période suivante →',
        'Vue mois M',
        'Vue semaine S',
        'Vue jour J',
        'Vue agenda A',
      ],
    ],
  ] as const)('lists the keys of %s', async (_, path, shown, answers, lines) => {
    theApiAnswers(answers)
    await theShellAt(path)
    await screen.findByText(shown, {}, THE_PAGE_LOADED)

    await userEvent.keyboard('?')

    expect(theLinesOf('Sur cette page')).toEqual(lines)
  })

  it('tells that the keys do nothing in a field, and that a card’s keys act while the card is active', async () => {
    theApiAnswers()
    await theShellAt('/settings/reminders')

    await userEvent.keyboard('?')

    expect(screen.getByRole('dialog', { name: 'Raccourcis clavier' })).toHaveAccessibleDescription(
      'Les touches ne font rien pendant la saisie dans un champ. Celles d’une carte agissent tant qu’elle est active : un clic ou le focus dans une carte l’active.',
    )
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
