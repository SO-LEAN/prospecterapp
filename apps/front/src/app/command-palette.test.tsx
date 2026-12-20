import { fireEvent, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { Organization } from '@/features/organizations/queries'
import { usePreferences } from '@/shared/stores/preferences'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { chooseTheShortcut } from '@/test/sales-date-picker'

/** The ⌘K palette, on the SPA's routes: from any page, it finds an organization, a contact or a page, and goes there. */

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
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    dashboard: { href: '/api/dashboard', method: 'GET' },
    organizations: { href: '/api/organizations', method: 'GET' },
    contacts: { href: '/api/contacts', method: 'GET' },
    calendar: { href: '/api/me/calendar', method: 'GET' },
  },
}

const nothingToProcess = {
  items: [],
  toDos: [],
  contactsToAttach: [],
  _links: { self: { href: '/api/me/exchanges-to-process', method: 'GET' } },
}

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a001'
const SOPHIE = '0190a1c0-0000-7000-8000-00000000b001'

const safranFound = {
  items: [
    {
      id: SAFRAN,
      name: 'Safran SA',
      postalCode: '75015',
      city: 'Paris',
      possibleDuplicates: [],
      contactsFound: [],
    },
  ],
  _links: { self: { href: '/api/organizations?q=saf', method: 'GET' } },
}

const sophieFound = {
  items: [
    {
      id: SOPHIE,
      name: { firstName: 'Sophie', lastName: 'Safra' },
      title: 'ms',
      jobTitle: 'Acheteuse',
      contactDetails: { links: [] },
      masked: false,
      organizations: [
        {
          id: SAFRAN,
          name: 'Safran SA',
          _links: { self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' } },
        },
      ],
      tags: [],
      _links: { self: { href: `/api/contacts/${SOPHIE}`, method: 'GET' } },
    },
  ],
  _links: { self: { href: '/api/contacts?q=saf', method: 'GET' } },
}

const safran: Organization = {
  id: SAFRAN,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'Safran SA',
  legalIdentity: { corporateName: 'Safran SA' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: { self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' } },
}

/** I prospect Safran SA, and Sophie Safra is a contact. */
const safranAndSophie = {
  '/api/organizations?q=saf': safranFound,
  '/api/contacts?q=saf': sophieFound,
  [`/api/organizations/${SAFRAN}`]: safran,
}

/** Every read the API received, by its path and its query. */
let reads: string[] = []

/** Every request the API received to change something: its path and its body. */
let sent: { path: string; body: unknown }[] = []

/**
 * The API serves my account and the shell's reads, then the given answers, keyed by their path and query, or by their
 * path alone. An answer given as a function makes the whole response.
 */
function theApiAnswers(answers: Record<string, unknown> = {}) {
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const url = new URL(request.url)
    if (request.method === 'POST') return aChangeAccepted(url.pathname, await request.json())
    reads.push(`${url.pathname}${url.search}`)
    const read: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/exchanges-to-process': nothingToProcess,
      '/api/me/connections': {
        connections: [],
        _links: { self: { href: '/api/me/connections', method: 'GET' } },
      },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: '/api/me/reminders', method: 'GET' } },
      },
      ...answers,
    }
    const answer = read[`${url.pathname}${url.search}`] ?? read[url.pathname] ?? { items: [], _links: {} }
    return answer instanceof Function ? answer() : Response.json(answer)
  })
}

/** The API's answer for what it does not know. */
const notFound = () =>
  Response.json(
    { type: 'about:blank', title: 'Not found', status: 404, detail: 'Not found', reason: 'notFound' },
    { status: 404, headers: { 'Content-Type': 'application/problem+json' } },
  )

/** Keeps the change, and answers as the API does: what it noted is at the response's location. */
function aChangeAccepted(path: string, body: unknown) {
  sent.push({ path, body })
  return Response.json(
    { items: [], toRedact: 0, _links: { self: { href: path, method: 'GET' } } },
    { status: 201, headers: { Location: `/api/exchanges/${NOTED}` } },
  )
}

const NOTED = '0190a1c0-0000-7000-8000-00000000c001'

const POST = (href: string) => ({ href, method: 'POST' })

/** A timeline with no exchange, which offers to note and to plan one. */
const aTimelineOfferingBoth = (path: string) => ({
  items: [],
  toRedact: 0,
  _links: {
    self: { href: path, method: 'GET' },
    noteExchange: POST(path),
    planExchange: POST(path.replace('/exchanges', '/upcoming-exchanges')),
  },
})

/** A list with no to-do, which offers to note one. */
const toDosOfferingANewOne = (path: string) => ({
  toDos: [],
  _links: { self: { href: path, method: 'GET' }, noteToDo: POST(path) },
})

/** Safran SA and Sophie Safra are found, and each offers every gesture. */
const everyGestureOffered = {
  ...safranAndSophie,
  [`/api/organizations/${SAFRAN}/exchanges`]: aTimelineOfferingBoth(`/api/organizations/${SAFRAN}/exchanges`),
  [`/api/organizations/${SAFRAN}/to-dos`]: toDosOfferingANewOne(`/api/organizations/${SAFRAN}/to-dos`),
  [`/api/contacts/${SOPHIE}/exchanges`]: aTimelineOfferingBoth(`/api/contacts/${SOPHIE}/exchanges`),
  [`/api/contacts/${SOPHIE}/to-dos`]: toDosOfferingANewOne(`/api/contacts/${SOPHIE}/to-dos`),
  [`/api/organizations/${SAFRAN}/contacts`]: {
    items: [
      {
        id: SOPHIE,
        name: { firstName: 'Sophie', lastName: 'Safra' },
        title: 'ms',
        contactDetails: { email: null, phoneNumber: null, links: [] },
        masked: false,
        _links: {
          self: { href: `/api/contacts/${SOPHIE}`, method: 'GET' },
          noteToDo: POST(`/api/contacts/${SOPHIE}/to-dos`),
        },
      },
    ],
  },
}

/** Past the 300 ms the palette waits for the member to pause their typing. */
const PAST_THE_TYPING_PAUSE_MS = 500

function thePalette() {
  return screen.getByRole('dialog', { name: 'Rechercher, agir…' })
}

/** Opens the palette on a page of the shell, by its shortcut. */
async function openThePaletteAt(path: string) {
  const router = await renderTheSpaAt(path)
  await screen.findByRole('navigation', { name: 'Navigation principale' })
  await userEvent.keyboard('{Meta>}k{/Meta}')
  return router
}

/** A palette section's options. */
async function theOptionsIn(section: string) {
  const group = await within(thePalette()).findByRole('group', { name: section })
  return within(group).getAllByRole('option')
}

/** A palette section's options, as their texts. */
async function theOptionsOf(section: string) {
  return (await theOptionsIn(section)).map((option) => option.textContent)
}

describe('the ⌘K palette', () => {
  beforeEach(() => {
    theApi.mockReset()
    usePreferences.setState({ sidebarCollapsed: false })
    reads = []
    sent = []
    theApiAnswers()
  })

  it('opens in the middle of the page on ⌘K, its field ready for the text', async () => {
    await renderTheSpaAt('/contacts')
    await screen.findByRole('navigation', { name: 'Navigation principale' })

    await userEvent.keyboard('{Meta>}k{/Meta}')

    expect(within(thePalette()).getByRole('combobox')).toHaveFocus()
  })

  it('opens on Ctrl K too, under Windows and Linux', async () => {
    await renderTheSpaAt('/contacts')
    await screen.findByRole('navigation', { name: 'Navigation principale' })

    await userEvent.keyboard('{Control>}k{/Control}')

    expect(within(thePalette()).getByRole('combobox')).toHaveFocus()
  })

  it.each(['k', '{Control>}j{/Control}'])(
    'stays closed on %s, a key that is not its shortcut',
    async (keys) => {
      await renderTheSpaAt('/contacts')
      await screen.findByRole('navigation', { name: 'Navigation principale' })

      await userEvent.keyboard(keys)

      expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    },
  )

  it('closes on Escape, and leaves me where I was', async () => {
    const router = await renderTheSpaAt('/contacts')
    await screen.findByRole('navigation', { name: 'Navigation principale' })
    await userEvent.keyboard('{Meta>}k{/Meta}')

    await userEvent.keyboard('{Escape}')

    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/contacts')
  })

  it('opens from « Rechercher, agir… » in the sidebar, which names its shortcut', async () => {
    await renderTheSpaAt('/contacts')
    const sidebar = screen.getByRole('complementary')
    const entry = await within(sidebar).findByRole('button', { name: 'Rechercher, agir…' })

    await userEvent.click(entry)

    expect(entry).toHaveTextContent(/^Rechercher, agir…⌘K$/)
    expect(entry).toHaveAttribute('aria-keyshortcuts', 'Meta+K Control+K')
    expect(within(thePalette()).getByRole('combobox')).toHaveFocus()
  })

  it('keeps only its icon in the folded sidebar, named by a tooltip', async () => {
    usePreferences.setState({ sidebarCollapsed: true })
    await renderTheSpaAt('/contacts')
    const entry = await within(screen.getByRole('complementary')).findByRole('button', {
      name: 'Rechercher, agir…',
    })

    await userEvent.hover(entry)

    expect(entry).toHaveTextContent(/^Rechercher, agir…$/)
    expect(await screen.findByRole('tooltip', { name: 'Rechercher, agir…' })).toBeInTheDocument()
  })

  it('opens from the mobile menu, which closes', async () => {
    await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Ouvrir le menu' }))
    const menu = await screen.findByRole('dialog', { name: 'Navigation principale' })

    const entry = within(menu).getByRole('button', { name: 'Rechercher, agir…' })
    expect(entry).toHaveTextContent(/^Rechercher, agir…⌘K$/)

    await userEvent.click(entry)

    expect(within(thePalette()).getByRole('combobox')).toHaveFocus()
    await userEvent.keyboard('{Escape}')
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('says that the search reads the start of the names, the emails and the cities, and the contacts of an organization', async () => {
    await openThePaletteAt('/contacts')

    expect(thePalette()).toHaveAccessibleDescription(
      'La recherche lit le début des noms, des e-mails et des villes, et trouve une organisation par ses contacts.',
    )
    expect(within(thePalette()).getByRole('combobox')).toHaveAttribute(
      'placeholder',
      'Une organisation, un contact, une page…',
    )
    expect(thePalette()).not.toHaveTextContent(/échange/i)
  })

  it('tells the keys that move through it and open what it found', async () => {
    await openThePaletteAt('/contacts')

    expect(thePalette()).toHaveTextContent(/↑↓naviguerEntréeouvrir/)
  })

  it('has no close button: Escape closes it', async () => {
    await openThePaletteAt('/contacts')

    expect(within(thePalette()).queryByRole('button')).not.toBeInTheDocument()
  })

  it('reads the text without the spaces around it', async () => {
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), ' cal ')

    expect(await theOptionsOf('Pages')).toEqual(['Calendrier'])
    await vi.waitFor(() => expect(reads).toContain('/api/organizations?q=cal'))
  })

  it('finds the organizations and the contacts whose names start with what I type', async () => {
    theApiAnswers(safranAndSophie)
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')

    expect(await theOptionsOf('Organisations')).toEqual(['Safran SA · 75015 Paris'])
    expect(await theOptionsOf('Contacts')).toEqual(['Sophie Safra · Acheteuse · Safran SA'])
  })

  it('names first the contacts whose names found an organization, which a long line would cut', async () => {
    theApiAnswers({
      '/api/organizations?q=bonn': {
        ...safranFound,
        items: [
          {
            ...safranFound.items[0],
            contactsFound: [
              { id: SOPHIE, firstName: 'Nicolas', lastName: 'Bonnet' },
              { id: '0190a1c0-0000-7000-8000-00000000b002', firstName: 'Léa', lastName: 'Bonneau' },
            ],
          },
        ],
      },
    })
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'bonn')

    expect(await theOptionsOf('Organisations')).toEqual([
      'Safran SA · contacts\u00a0: Nicolas Bonnet, Léa Bonneau · 75015 Paris',
    ])
  })

  it('names the one contact whose name found an organization, and keeps a contact without a first name', async () => {
    theApiAnswers({
      '/api/organizations?q=bonn': {
        ...safranFound,
        items: [
          { ...safranFound.items[0], contactsFound: [{ id: SOPHIE, firstName: null, lastName: 'Bonnet' }] },
        ],
      },
    })
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'bonn')

    expect(await theOptionsOf('Organisations')).toEqual(['Safran SA · contact\u00a0: Bonnet · 75015 Paris'])
  })

  it('shows only the details an organization and a contact have', async () => {
    theApiAnswers({
      '/api/organizations?q=saf': {
        ...safranFound,
        items: [{ ...safranFound.items[0], postalCode: null, city: null }],
      },
      '/api/contacts?q=saf': {
        ...sophieFound,
        items: [{ ...sophieFound.items[0], jobTitle: null, organizations: [] }],
      },
    })
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')

    expect(await theOptionsOf('Organisations')).toEqual(['Safran SA'])
    expect(await theOptionsOf('Contacts')).toEqual(['Sophie Safra'])
  })

  it('names a contact without a name « Contact sans nom »', async () => {
    theApiAnswers({
      ...safranAndSophie,
      '/api/contacts?q=saf': { ...sophieFound, items: [{ ...sophieFound.items[0], name: {} }] },
    })
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')

    expect(await theOptionsOf('Contacts')).toEqual(['Contact sans nom · Acheteuse · Safran SA'])
  })

  it('shows no contact before I type, though the contacts list has some', async () => {
    theApiAnswers({ '/api/contacts?q=': sophieFound })
    await openThePaletteAt('/contacts')

    await new Promise((resolve) => setTimeout(resolve, PAST_THE_TYPING_PAUSE_MS))

    expect(within(thePalette()).queryByRole('group', { name: 'Contacts' })).not.toBeInTheDocument()
  })

  it('shows no section for a search that finds nothing', async () => {
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'cal')

    await theOptionsOf('Pages')
    await new Promise((resolve) => setTimeout(resolve, PAST_THE_TYPING_PAUSE_MS))
    expect(within(thePalette()).queryByRole('group', { name: 'Organisations' })).not.toBeInTheDocument()
    expect(within(thePalette()).queryByRole('group', { name: 'Contacts' })).not.toBeInTheDocument()
  })

  it('sends each of the two searches once, after a short pause in my typing', async () => {
    theApiAnswers(safranAndSophie)
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')

    await within(thePalette()).findByRole('group', { name: 'Contacts' })
    expect(reads.filter((read) => /\?q=[^&]/.test(read)).sort()).toEqual([
      '/api/contacts?q=saf',
      '/api/organizations?q=saf',
    ])
    expect(reads, 'the palette never reads the whole list').not.toContain('/api/organizations?q=')
  })

  it('goes to the card of the organization I choose with Enter, and closes', async () => {
    theApiAnswers(safranAndSophie)
    const router = await openThePaletteAt('/contacts')
    await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')
    await theOptionsOf('Contacts')

    await userEvent.keyboard('{Enter}')

    expect(await screen.findByRole('heading', { name: 'Safran SA' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe(`/organizations/${SAFRAN}`)
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('goes to the card of the contact I reach with the arrows', async () => {
    theApiAnswers(safranAndSophie)
    const router = await openThePaletteAt('/contacts')
    await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')
    await theOptionsOf('Contacts')

    await userEvent.keyboard('{ArrowDown}{Enter}')

    await vi.waitFor(() => expect(router.state.location.pathname).toBe(`/contacts/${SOPHIE}`))
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('offers the pages whose names start with what I type', async () => {
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'cal')

    expect(await theOptionsOf('Pages')).toEqual(['Calendrier'])
  })

  it.each([
    ['aujo', 'Aujourd’hui'],
    ['reg', 'Réglages'],
  ])('finds a page by the start of any word of its name, its accents aside: %s', async (typed, page) => {
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), typed)

    expect(await theOptionsOf('Pages')).toEqual([page])
  })

  it('offers the campaigns only when my account offers them, as the sidebar does', async () => {
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'camp')

    await new Promise((resolve) => setTimeout(resolve, PAST_THE_TYPING_PAUSE_MS))
    expect(within(thePalette()).queryByRole('group', { name: 'Pages' })).not.toBeInTheDocument()
  })

  it('offers the campaigns to a member whose account offers them', async () => {
    theApiAnswers({
      '/api/me': { ...me, _links: { ...me._links, campaigns: { href: '/api/campaigns', method: 'GET' } } },
    })
    await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'camp')

    expect(await theOptionsOf('Pages')).toEqual(['Campagnes'])
  })

  it('goes to the page I choose', async () => {
    const router = await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'org')
    await theOptionsOf('Pages')
    await userEvent.keyboard('{Enter}')

    await vi.waitFor(() => expect(router.state.location.pathname).toBe('/organizations'))
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('goes to the settings, which open on their first section', async () => {
    const router = await openThePaletteAt('/contacts')

    await userEvent.type(within(thePalette()).getByRole('combobox'), 'reg')
    await theOptionsOf('Pages')
    await userEvent.keyboard('{Enter}')

    await vi.waitFor(() => expect(router.state.location.pathname).toBe('/settings/profile'))
  })

  describe('acting on the active result', () => {
    /** Opens the palette, then finds Safran SA and Sophie Safra, Safran SA active and showing its gestures. */
    async function findSafranAndSophie() {
      theApiAnswers(everyGestureOffered)
      await openThePaletteAt('/contacts')
      await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')
      await theOptionsOf('Contacts')
      await waitFor(() =>
        expect(within(thePalette()).getAllByRole('option')[0]).toHaveAttribute('aria-keyshortcuts'),
      )
    }

    it('notes an exchange with the active organization on Alt L, which sends it once', async () => {
      await findSafranAndSophie()

      await userEvent.keyboard('{Alt>}l{/Alt}')

      const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })
      expect(dialog).toHaveAccessibleDescription('Un appel, un message ou un rendez-vous avec Safran SA.')
      await within(dialog).findByRole('button', { name: /^Canal/ })
      await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))
      await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
      expect(sent).toEqual([
        {
          path: `/api/organizations/${SAFRAN}/exchanges`,
          body: expect.objectContaining({
            personId: null,
            exchange: expect.objectContaining({ channel: 'call' }),
          }),
        },
      ])
    })

    it('types an l without Alt into the field, and starts no gesture', async () => {
      await findSafranAndSophie()

      await userEvent.keyboard('l')

      expect(within(thePalette()).getByRole('combobox')).toHaveValue('safl')
      expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument()
    })

    it('plans an exchange with the contact I reach with the arrows on Alt P, which sends it once', async () => {
      await findSafranAndSophie()

      await userEvent.keyboard('{ArrowDown}{Alt>}p{/Alt}')

      const dialog = await screen.findByRole('dialog', { name: 'Planifier un échange' })
      expect(dialog).toHaveAccessibleDescription(
        'Un appel, un rendez-vous ou une visio à venir avec Sophie Safra.',
      )
      await userEvent.click(await within(dialog).findByRole('radio', { name: 'Appel' }))
      await chooseTheShortcut(userEvent, 'Demain', 'Quand')
      await userEvent.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))
      await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
      expect(sent).toEqual([
        {
          path: `/api/contacts/${SOPHIE}/upcoming-exchanges`,
          body: expect.objectContaining({
            channel: 'call',
            occurredAt: new Date(2026, 10, 19, 9, 0).toISOString(),
          }),
        },
      ])
    })

    it('notes a to-do for the contact I reach with the arrows on Alt A, which sends it once', async () => {
      await findSafranAndSophie()

      await userEvent.keyboard('{ArrowDown}{Alt>}a{/Alt}')

      const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
      await userEvent.type(
        await within(dialog).findByLabelText('Ce qu’il y a à faire'),
        'Relancer pour le devis',
      )
      await chooseTheShortcut(userEvent, 'Aujourd’hui', 'Pour le')
      await userEvent.click(within(dialog).getByRole('button', { name: 'Ajouter' }))
      await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
      expect(sent).toEqual([
        {
          path: `/api/contacts/${SOPHIE}/to-dos`,
          body: { text: 'Relancer pour le devis', dueOn: '2026-11-18', dueAt: null },
        },
      ])
    })

    it('names the contact the to-do is for on Alt A', async () => {
      await findSafranAndSophie()

      await userEvent.keyboard('{ArrowDown}{Alt>}a{/Alt}')

      const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
      expect(within(dialog).getByText('Pour Sophie Safra')).toBeVisible()
    })

    it('closes the contact’s to-do dialog on Escape, and notes nothing', async () => {
      await findSafranAndSophie()
      await userEvent.keyboard('{ArrowDown}{Alt>}a{/Alt}')
      await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })

      await userEvent.keyboard('{Escape}')

      await waitFor(() =>
        expect(screen.queryByRole('dialog', { name: 'Nouvelle action à faire' })).not.toBeInTheDocument(),
      )
      expect(sent).toEqual([])
    })

    it('names the contact on Alt A as the contacts list names them, when I may not read their personal data', async () => {
      theApiAnswers({
        ...everyGestureOffered,
        '/api/contacts?q=saf': {
          ...sophieFound,
          items: [{ ...sophieFound.items[0], name: { firstName: 'Sophie' }, masked: true }],
        },
      })
      await openThePaletteAt('/contacts')
      await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')
      await theOptionsOf('Contacts')
      await userEvent.keyboard('{ArrowDown}')
      await waitFor(() =>
        expect(within(thePalette()).getAllByRole('option')[1]).toHaveAttribute('aria-keyshortcuts'),
      )

      await userEvent.keyboard('{Alt>}a{/Alt}')

      const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
      expect(within(dialog).getByText('Pour Sophie')).toBeVisible()
    })

    it('notes a to-do for the active organization on Alt A, its contacts offered as recipients', async () => {
      await findSafranAndSophie()

      await userEvent.keyboard('{Alt>}a{/Alt}')

      const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
      expect(await within(dialog).findByRole('radio', { name: 'Safran SA' })).toBeChecked()
      expect(await within(dialog).findByRole('radio', { name: 'Sophie Safra' })).not.toBeChecked()
      await userEvent.type(within(dialog).getByLabelText('Ce qu’il y a à faire'), 'Envoyer le devis')
      await chooseTheShortcut(userEvent, 'Aujourd’hui', 'Pour le')
      await userEvent.click(within(dialog).getByRole('button', { name: 'Ajouter' }))
      await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
      expect(sent).toEqual([
        {
          path: `/api/organizations/${SAFRAN}/to-dos`,
          body: { text: 'Envoyer le devis', dueOn: '2026-11-18', dueAt: null },
        },
      ])
    })

    it('shows the gestures of the active result only, each with its key', async () => {
      await findSafranAndSophie()

      const [safranSA, sophieSafra] = within(thePalette()).getAllByRole('option')
      await waitFor(() =>
        expect(safranSA).toHaveTextContent(/^Safran SA · 75015 ParisNoterAlt LPlanifierAlt PActionAlt A$/),
      )
      expect(safranSA).toHaveAttribute('aria-keyshortcuts', 'Alt+L Alt+P Alt+A')
      expect(sophieSafra).toHaveTextContent(/^Sophie Safra · Acheteuse · Safran SA$/)
      expect(sophieSafra).not.toHaveAttribute('aria-keyshortcuts')
    })

    it('offers no gesture whose link the result lacks, and its key does nothing', async () => {
      const path = `/api/organizations/${SAFRAN}/exchanges`
      theApiAnswers({
        ...everyGestureOffered,
        [path]: {
          items: [],
          toRedact: 0,
          _links: {
            self: { href: path, method: 'GET' },
            planExchange: POST(path.replace('/exchanges', '/upcoming-exchanges')),
          },
        },
      })
      await openThePaletteAt('/contacts')
      await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')
      const [safranSA] = await within(
        await within(thePalette()).findByRole('group', { name: 'Organisations' }),
      ).findAllByRole('option')
      await waitFor(() =>
        expect(safranSA).toHaveTextContent(/^Safran SA · 75015 ParisPlanifierAlt PActionAlt A$/),
      )

      const typed = fireEvent.keyDown(within(thePalette()).getByRole('combobox'), {
        key: 'l',
        code: 'KeyL',
        altKey: true,
      })

      expect(typed).toBe(false)
      expect(safranSA).toHaveAttribute('aria-keyshortcuts', 'Alt+P Alt+A')
      expect(within(thePalette()).getByRole('combobox')).toHaveValue('saf')
      expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument()
    })

    it.each([
      ['¬', 'KeyL', 'Noter un échange'],
      ['π', 'KeyP', 'Planifier un échange'],
      ['å', 'KeyA', 'Nouvelle action à faire'],
      ['æ', 'KeyQ', 'Nouvelle action à faire'],
    ])(
      'starts the gesture on macOS too, where Option composes « %s » on the key %s',
      async (key, code, dialog) => {
        await findSafranAndSophie()

        fireEvent.keyDown(within(thePalette()).getByRole('combobox'), { key, code, altKey: true })

        expect(await screen.findByRole('dialog', { name: dialog })).toBeInTheDocument()
      },
    )

    it('starts no gesture on Option Q of a French Mac, which sits where QWERTY has its A', async () => {
      await findSafranAndSophie()

      const typed = fireEvent.keyDown(within(thePalette()).getByRole('combobox'), {
        key: '‡',
        code: 'KeyA',
        altKey: true,
      })

      expect(typed).toBe(true)
      expect(screen.queryByRole('dialog', { name: 'Nouvelle action à faire' })).not.toBeInTheDocument()
    })

    it.each([
      ['AltGr, which Windows reports as Ctrl and Alt', { ctrlKey: true }],
      ['⌘ with Alt', { metaKey: true }],
    ])('starts no gesture on %s', async (_, modifier) => {
      await findSafranAndSophie()

      const typed = fireEvent.keyDown(within(thePalette()).getByRole('combobox'), {
        key: 'l',
        code: 'KeyL',
        altKey: true,
        ...modifier,
      })

      expect(typed).toBe(true)
      expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument()
    })
  })

  describe('recognizing who calls', () => {
    const NICOLAS = '0190a1c0-0000-7000-8000-00000000b002'

    /** The contacts list offers to recognize a caller. */
    const iMayRecognizeANumber = {
      '/api/contacts?q=': {
        items: [],
        _links: {
          self: { href: '/api/contacts?q=', method: 'GET' },
          recognizeCaller: { href: '/api/phone-numbers/{phoneNumber}', method: 'GET', templated: true },
        },
      },
    }

    /** Nicolas Bonnet, of Safran SA, has the mobile 06 12 34 56 78, and so has Safran SA's switchboard. */
    const nicolasCalls = {
      organizations: [{ ...safran, address: { postalCode: '75015', city: 'Paris' } }],
      contacts: [
        {
          ...sophieFound.items[0],
          id: NICOLAS,
          name: { firstName: 'Nicolas', lastName: 'Bonnet' },
          jobTitle: 'Directeur des achats',
          _links: { self: { href: `/api/contacts/${NICOLAS}`, method: 'GET' } },
        },
      ],
    }

    it('shows in « Appelant » the organization and the contact that have the number I type', async () => {
      theApiAnswers({ ...iMayRecognizeANumber, '/api/phone-numbers/0612345678': nicolasCalls })
      await openThePaletteAt('/contacts')

      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')

      expect(await theOptionsOf('Appelant')).toEqual([
        'Safran SA · 75015 Paris',
        'Nicolas Bonnet · Safran SA · Directeur des achats',
      ])
    })

    it('names a caller who works for no organization by their job alone', async () => {
      theApiAnswers({
        ...iMayRecognizeANumber,
        '/api/phone-numbers/0612345678': {
          organizations: [],
          contacts: [{ ...nicolasCalls.contacts[0], organizations: [] }],
        },
      })
      await openThePaletteAt('/contacts')

      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')

      expect(await theOptionsOf('Appelant')).toEqual(['Nicolas Bonnet · Directeur des achats'])
    })

    it('hides the active result’s gestures on a phone, to keep the caller’s organization in sight', async () => {
      theApiAnswers({
        ...iMayRecognizeANumber,
        '/api/phone-numbers/0612345678': { organizations: [], contacts: nicolasCalls.contacts },
        [`/api/contacts/${NICOLAS}/exchanges`]: aTimelineOfferingBoth(`/api/contacts/${NICOLAS}/exchanges`),
      })
      await openThePaletteAt('/contacts')

      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')

      const caller = await within(thePalette()).findByRole('group', { name: 'Appelant' })
      const gestures = (await within(caller).findByText('Noter')).parentElement
      expect(gestures).toHaveClass('max-sm:hidden')
    })

    it('names the whole caller in a tooltip, for a line too long to show', async () => {
      theApiAnswers({
        ...iMayRecognizeANumber,
        '/api/phone-numbers/0612345678': { organizations: [], contacts: nicolasCalls.contacts },
      })
      await openThePaletteAt('/contacts')

      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')

      const caller = await within(thePalette()).findByRole('group', { name: 'Appelant' })
      expect(
        within(caller).getByTitle('Nicolas Bonnet · Safran SA · Directeur des achats'),
      ).toBeInTheDocument()
    })

    it('notes a to-do for the caller I reach with the arrows on Alt A', async () => {
      theApiAnswers({
        ...iMayRecognizeANumber,
        '/api/phone-numbers/0612345678': nicolasCalls,
        [`/api/contacts/${NICOLAS}/exchanges`]: aTimelineOfferingBoth(`/api/contacts/${NICOLAS}/exchanges`),
        [`/api/contacts/${NICOLAS}/to-dos`]: toDosOfferingANewOne(`/api/contacts/${NICOLAS}/to-dos`),
      })
      await openThePaletteAt('/contacts')
      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')
      await theOptionsOf('Appelant')

      await userEvent.keyboard('{ArrowDown}')
      await waitFor(() =>
        expect(within(thePalette()).getAllByRole('option')[1]).toHaveAttribute(
          'aria-keyshortcuts',
          'Alt+L Alt+P Alt+A',
        ),
      )
      await userEvent.keyboard('{Alt>}a{/Alt}')

      const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
      await userEvent.type(await within(dialog).findByLabelText('Ce qu’il y a à faire'), 'Rappeler Nicolas')
      await chooseTheShortcut(userEvent, 'Aujourd’hui', 'Pour le')
      await userEvent.click(within(dialog).getByRole('button', { name: 'Ajouter' }))
      await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
      expect(sent).toEqual([
        {
          path: `/api/contacts/${NICOLAS}/to-dos`,
          body: { text: 'Rappeler Nicolas', dueOn: '2026-11-18', dueAt: null },
        },
      ])
    })

    it('names a caller without a name « Contact sans nom »', async () => {
      theApiAnswers({
        ...iMayRecognizeANumber,
        '/api/phone-numbers/0612345678': {
          organizations: [],
          contacts: [{ ...nicolasCalls.contacts[0], name: {} }],
        },
      })
      await openThePaletteAt('/contacts')

      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')

      expect(await theOptionsOf('Appelant')).toEqual(['Contact sans nom · Safran SA · Directeur des achats'])
    })

    it('keeps the caller apart from the same contact found by their name', async () => {
      theApiAnswers({
        ...iMayRecognizeANumber,
        '/api/phone-numbers/0612345678': { organizations: [], contacts: nicolasCalls.contacts },
        '/api/contacts?q=0612345678': { ...sophieFound, items: nicolasCalls.contacts },
      })
      await openThePaletteAt('/contacts')
      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')
      await theOptionsOf('Contacts')
      const [inTheCaller] = await theOptionsIn('Appelant')

      await waitFor(() => expect(inTheCaller).toHaveAttribute('aria-selected', 'true'))

      const [inTheContacts] = await theOptionsIn('Contacts')
      expect(inTheContacts).toHaveAttribute('aria-selected', 'false')
    })

    it('says that nobody has a number I do not know, and offers « Nouveau contact »', async () => {
      theApiAnswers({
        ...iMayRecognizeANumber,
        '/api/phone-numbers/0699999999': { organizations: [], contacts: [] },
      })
      const router = await openThePaletteAt('/contacts')
      await userEvent.type(within(thePalette()).getByRole('combobox'), '0699999999')

      const caller = await within(thePalette()).findByRole('group', { name: 'Appelant' })
      expect(caller).toHaveTextContent('Aucun contact ni aucune organisation n’a ce numéro.')
      expect(await theOptionsOf('Appelant')).toEqual(['Nouveau contact'])

      await userEvent.keyboard('{Enter}')

      await vi.waitFor(() => expect(router.state.location.pathname).toBe('/contacts/new'))
      expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    })

    it('does not look for who has the number without the right to manage personal data', async () => {
      theApiAnswers({ '/api/phone-numbers/0612345678': nicolasCalls })
      await openThePaletteAt('/contacts')

      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')

      await vi.waitFor(() => expect(reads).toContain('/api/contacts?q=0612345678'))
      await new Promise((resolve) => setTimeout(resolve, PAST_THE_TYPING_PAUSE_MS))
      expect(reads.filter((read) => read.startsWith('/api/phone-numbers/'))).toEqual([])
      expect(within(thePalette()).queryByRole('group', { name: 'Appelant' })).not.toBeInTheDocument()
    })

    it('does not look for who has the number when the contacts list offers to collect a contact, but not to recognize a caller', async () => {
      theApiAnswers({
        '/api/contacts?q=': {
          items: [],
          _links: { self: { href: '/api/contacts?q=', method: 'GET' }, collect: POST('/api/contacts') },
        },
        '/api/phone-numbers/0612345678': nicolasCalls,
      })
      await openThePaletteAt('/contacts')

      await userEvent.type(within(thePalette()).getByRole('combobox'), '0612345678')

      await vi.waitFor(() => expect(reads).toContain('/api/contacts?q=0612345678'))
      await new Promise((resolve) => setTimeout(resolve, PAST_THE_TYPING_PAUSE_MS))
      expect(reads.filter((read) => read.startsWith('/api/phone-numbers/'))).toEqual([])
      expect(within(thePalette()).queryByRole('group', { name: 'Appelant' })).not.toBeInTheDocument()
    })

    it('opens and offers the pages while the contacts list has not answered yet', async () => {
      const theOtherAnswers = theApi.getMockImplementation()
      if (!theOtherAnswers) throw new Error('The API answers nothing yet')
      theApi.mockImplementation((input) =>
        (input as Request).url.endsWith('/api/contacts?q=')
          ? new Promise<Response>(() => {})
          : theOtherAnswers(input),
      )
      await openThePaletteAt('/organizations')

      await userEvent.type(within(thePalette()).getByRole('combobox'), 'cal')

      expect(await theOptionsOf('Pages')).toEqual(['Calendrier'])
    })

    it.each(['saf', 'saf 06123'])(
      'does not look for who has « %s », which holds fewer than six digits',
      async (typed) => {
        theApiAnswers(iMayRecognizeANumber)
        await openThePaletteAt('/contacts')

        await userEvent.type(within(thePalette()).getByRole('combobox'), typed)

        await vi.waitFor(() => expect(reads).toContain(`/api/contacts?q=${encodeURIComponent(typed)}`))
        await new Promise((resolve) => setTimeout(resolve, PAST_THE_TYPING_PAUSE_MS))
        expect(reads.filter((read) => read.startsWith('/api/phone-numbers/'))).toEqual([])
      },
    )

    it('looks for who has a text of six digits', async () => {
      theApiAnswers(iMayRecognizeANumber)
      await openThePaletteAt('/contacts')

      await userEvent.type(within(thePalette()).getByRole('combobox'), '061234')

      await vi.waitFor(() => expect(reads).toContain('/api/phone-numbers/061234'))
    })

    it.each(['06 12 34 56 78', '+33 6 12 34 56 78'])(
      'sends « %s » as I typed it: the API reads every way of writing a number',
      async (typed) => {
        const path = `/api/phone-numbers/${encodeURIComponent(typed)}`
        theApiAnswers({ ...iMayRecognizeANumber, [path]: nicolasCalls })
        await openThePaletteAt('/contacts')

        await userEvent.type(within(thePalette()).getByRole('combobox'), typed)

        expect(await theOptionsOf('Appelant')).toEqual([
          'Safran SA · 75015 Paris',
          'Nicolas Bonnet · Safran SA · Directeur des achats',
        ])
        expect(reads).toContain(path)
      },
    )
  })

  describe('the cards viewed recently', () => {
    const KIABI = '0190a1c0-0000-7000-8000-00000000a002'
    const ADA = '0190a1c0-0000-7000-8000-00000000b003'

    const kiabi: Organization = {
      ...safran,
      id: KIABI,
      name: 'Kiabi SAS',
      legalIdentity: { corporateName: 'Kiabi SAS' },
      _links: { self: { href: `/api/organizations/${KIABI}`, method: 'GET' } },
    }

    const ada: Contact = {
      prospectingStatus: 'neverContacted',
      temperature: 'none',
      id: ADA,
      revision: 1,
      name: { firstName: 'Ada', lastName: 'Lovelace' },
      possibleDuplicates: [],
      createdByAnAI: false,
      title: 'ms',
      contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
      masked: false,
      _links: { self: { href: `/api/contacts/${ADA}`, method: 'GET' } },
    }

    /** The API serves Safran SA, Ada Lovelace and Kiabi SAS, and the given answers. */
    const theThreeCards = {
      [`/api/organizations/${SAFRAN}`]: safran,
      [`/api/contacts/${ADA}`]: ada,
      [`/api/organizations/${KIABI}`]: kiabi,
    }

    /** The tab viewed these cards, the latest first, before the palette's page opened. */
    const theTabViewed = (...cards: { kind: 'organization' | 'person'; id: string }[]) =>
      sessionStorage.setItem('prospecter.recentlyViewed', JSON.stringify(cards))

    /** I view each card, in turn, then open the palette. */
    async function iViewThenOpenThePalette(...paths: string[]) {
      const [first, ...next] = paths
      const router = await renderTheSpaAt(first ?? '/')
      await screen.findByRole('navigation', { name: 'Navigation principale' })
      for (const path of next) {
        await router.navigate({ to: path })
      }
      await screen.findByRole('heading', { level: 1 })
      await userEvent.keyboard('{Meta>}k{/Meta}')
      return router
    }

    it('come first when I type nothing, the latest first', async () => {
      theApiAnswers(theThreeCards)

      await iViewThenOpenThePalette(`/organizations/${SAFRAN}`, `/contacts/${ADA}`, `/organizations/${KIABI}`)

      expect(await theOptionsOf('Consultées récemment')).toEqual(['Kiabi SAS', 'Ada Lovelace', 'Safran SA'])
      expect(within(thePalette()).getAllByRole('group')[0]).toHaveAccessibleName('Consultées récemment')
    })

    it('hold two organizations viewed one after the other', async () => {
      theApiAnswers(theThreeCards)

      await iViewThenOpenThePalette(`/organizations/${SAFRAN}`, `/organizations/${KIABI}`)

      expect(await theOptionsOf('Consultées récemment')).toEqual(['Kiabi SAS', 'Safran SA'])
    })

    it('reopens with Enter the card I choose, and closes', async () => {
      theApiAnswers(theThreeCards)
      const router = await iViewThenOpenThePalette(
        `/organizations/${SAFRAN}`,
        `/contacts/${ADA}`,
        `/organizations/${KIABI}`,
      )
      await theOptionsOf('Consultées récemment')

      await userEvent.keyboard('{ArrowDown}{ArrowDown}{Enter}')

      expect(await screen.findByRole('heading', { name: 'Safran SA', level: 1 })).toBeInTheDocument()
      expect(router.state.location.pathname).toBe(`/organizations/${SAFRAN}`)
      expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    })

    it('leave the results once I type', async () => {
      theApiAnswers({ ...theThreeCards, ...safranAndSophie })
      await iViewThenOpenThePalette(`/organizations/${SAFRAN}`, `/contacts/${ADA}`)
      await theOptionsOf('Consultées récemment')

      await userEvent.type(within(thePalette()).getByRole('combobox'), 'saf')

      expect(await theOptionsOf('Organisations')).toEqual(['Safran SA · 75015 Paris'])
      expect(
        within(thePalette()).queryByRole('group', { name: 'Consultées récemment' }),
      ).not.toBeInTheDocument()
    })

    it('leave out a card the API no longer serves, such as a contact forgotten since', async () => {
      theApiAnswers({ ...theThreeCards, [`/api/contacts/${ADA}`]: notFound })
      theTabViewed({ kind: 'person', id: ADA }, { kind: 'organization', id: SAFRAN })

      await openThePaletteAt('/contacts')

      expect(await theOptionsOf('Consultées récemment')).toEqual(['Safran SA'])
      await waitFor(() => expect(reads).toContain(`/api/contacts/${ADA}`))
      expect(await theOptionsOf('Consultées récemment')).toEqual(['Safran SA'])
    })

    it('name a contact without a name « Contact sans nom », as their card does', async () => {
      theApiAnswers({ [`/api/contacts/${ADA}`]: { ...ada, name: { firstName: null, lastName: null } } })
      theTabViewed({ kind: 'person', id: ADA })

      await openThePaletteAt('/contacts')

      expect(await theOptionsOf('Consultées récemment')).toEqual(['Contact sans nom'])
    })

    it('name an organization without a name by its e-mail, as its card does', async () => {
      theApiAnswers({
        [`/api/organizations/${KIABI}`]: {
          ...kiabi,
          name: null,
          contactDetails: { email: 'contact@kiabi.test', links: [] },
        },
      })
      theTabViewed({ kind: 'organization', id: KIABI })

      await openThePaletteAt('/contacts')

      expect(await theOptionsOf('Consultées récemment')).toEqual(['contact@kiabi.test'])
    })

    it("offer the active card's gestures, and Alt L notes an exchange with it", async () => {
      theApiAnswers(everyGestureOffered)
      theTabViewed({ kind: 'organization', id: SAFRAN })
      await openThePaletteAt('/contacts')
      await waitFor(async () =>
        expect((await theOptionsIn('Consultées récemment'))[0]).toHaveAttribute(
          'aria-keyshortcuts',
          'Alt+L Alt+P Alt+A',
        ),
      )

      await userEvent.keyboard('{Alt>}l{/Alt}')

      const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })
      expect(dialog).toHaveAccessibleDescription('Un appel, un message ou un rendez-vous avec Safran SA.')
    })

    it('are not offered when the tab has viewed no card', async () => {
      await openThePaletteAt('/contacts')

      await theOptionsOf('Pages')

      const groups = within(thePalette()).getAllByRole('group')
      expect(groups).toHaveLength(1)
      expect(groups[0]).toHaveAccessibleName('Pages')
    })
  })
})
