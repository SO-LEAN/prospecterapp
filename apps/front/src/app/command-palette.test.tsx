import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Organization } from '@/features/organizations/queries'
import { usePreferences } from '@/shared/stores/preferences'
import { renderTheSpaAt } from '@/test/render-the-spa'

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
  _links: { self: { href: '/api/me', method: 'GET' } },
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
  items: [{ id: SAFRAN, name: 'Safran SA', postalCode: '75015', city: 'Paris', possibleDuplicates: [] }],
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
        { id: SAFRAN, name: 'Safran SA', organization: { href: `/api/organizations/${SAFRAN}` } },
      ],
      tags: [],
      contact: { href: `/api/contacts/${SOPHIE}`, method: 'GET' },
    },
  ],
  _links: { self: { href: '/api/contacts?q=saf', method: 'GET' } },
}

const safran: Organization = {
  id: SAFRAN,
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

/** The API serves my account and the shell's reads, then the given answers, keyed by their path and query, or by their path alone. */
function theApiAnswers(answers: Record<string, unknown> = {}) {
  theApi.mockImplementation(async (input) => {
    const url = new URL((input as Request).url)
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
    return Response.json(
      read[`${url.pathname}${url.search}`] ?? read[url.pathname] ?? { items: [], _links: {} },
    )
  })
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

/** A palette section's options, as their texts. */
async function theOptionsOf(section: string) {
  const group = await within(thePalette()).findByRole('group', { name: section })
  return within(group)
    .getAllByRole('option')
    .map((option) => option.textContent)
}

describe('the ⌘K palette', () => {
  beforeEach(() => {
    theApi.mockReset()
    usePreferences.setState({ sidebarCollapsed: false })
    reads = []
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

  it('says that the search reads the start of the names and the emails, and promises nothing more', async () => {
    await openThePaletteAt('/contacts')

    expect(thePalette()).toHaveAccessibleDescription('La recherche lit le début des noms et des e-mails.')
    expect(within(thePalette()).getByRole('combobox')).toHaveAttribute(
      'placeholder',
      'Une organisation, un contact, une page…',
    )
    expect(thePalette()).not.toHaveTextContent(/ville|échange/i)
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
    expect(reads.filter((read) => /\?q=./.test(read)).sort()).toEqual([
      '/api/contacts?q=saf',
      '/api/organizations?q=saf',
    ])
    expect(reads).not.toContain('/api/organizations?q=')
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
    ['bord', 'Tableau de bord'],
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
})
