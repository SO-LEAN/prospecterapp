import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, onTestFinished, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Organization, OrganizationContact, OrganizationInList } from '@/features/organizations/queries'
import { applyLanguage } from '@/shared/i18n/language'
import { onAWideScreen } from '@/test/a-screen'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { scrollingTheListsByHand, theEndIsInView } from '@/test/the-end-of-a-list'

/** The organizations' list, on the SPA's routes: a dense table whose rows offer their gestures. */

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
    organizations: { href: '/api/organizations', method: 'GET' },
  },
}

const NO_TAG = { own: [], automatic: [] }

const anOrganization = (index: number): OrganizationInList => ({
  id: `0190a1c0-0000-7000-8000-${String(index).padStart(12, '0')}`,
  name: `Organisation ${index}`,
  possibleDuplicates: [],
  contacts: 0,
  contactsFound: [],
  tags: NO_TAG,
})

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a000'
const safran: OrganizationInList = {
  id: SAFRAN,
  name: 'Safran SA',
  city: 'Paris',
  possibleDuplicates: [],
  contacts: 0,
  contactsFound: [],
  tags: NO_TAG,
}
const acme = anOrganization(1)

/** Safran's record, which the preview reads for the means to reach it. */
const SAFRANS_RECORD: Organization = {
  id: SAFRAN,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'Safran SA',
  legalIdentity: { corporateName: 'Safran SA' },
  contactDetails: { phoneNumber: '+33 1 40 00 00 00', links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-10-15T12:30:00+00:00',
  modifiedAt: '2026-10-15T12:30:00+00:00',
  _links: { self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' } },
}

const NICOLAS = '0190a1c0-0000-7000-8000-00000000b000'
const nicolas: OrganizationContact = {
  id: NICOLAS,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  title: 'mr',
  contactDetails: { email: null, phoneNumber: null, links: [] },
  masked: false,
  _links: {
    self: { href: `/api/contacts/${NICOLAS}`, method: 'GET' },
    noteToDo: { href: `/api/contacts/${NICOLAS}/to-dos`, method: 'POST' },
  },
}

const aSlice = (items: OrganizationInList[], next?: string) => ({
  items,
  _links: {
    self: { href: '/api/organizations', method: 'GET' },
    startProspecting: { href: '/api/organizations', method: 'POST' },
    ...(next && { next: { href: `/api/organizations?after=${next}`, method: 'GET' } }),
  },
})

/** Safran's timeline is the only one that offers to note and to plan: neither another organization's nor a contact's. */
const SAFRANS_TIMELINE = `/api/organizations/${SAFRAN}/exchanges`

/** The organization's timeline, which offers to note and to plan. */
const aTimelineOffering = (path: string) => ({
  items: [],
  toRedact: 0,
  _links: {
    self: { href: path, method: 'GET' },
    noteExchange: { href: path, method: 'POST' },
    planExchange: { href: path, method: 'POST' },
  },
})

/** What the shell reads around every page. */
const THE_SHELLS_READS = {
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
  '/api/dashboard': {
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
  },
}

/** The API serves the shell's reads and the given reads, keyed by their path and query or by their path. Any other read finds nothing. */
function theApiAnswers(answers: Record<string, unknown>) {
  const read: string[] = []
  theApi.mockImplementation(async (input) => {
    const url = new URL((input as Request).url)
    const key = `${url.pathname}${url.search}`
    read.push(key)
    if (url.pathname === SAFRANS_TIMELINE) return Response.json(aTimelineOffering(url.pathname))
    const answer = { ...THE_SHELLS_READS, ...answers }
    return Response.json(
      answer[key as keyof typeof answer] ??
        answer[url.pathname as keyof typeof answer] ?? { items: [], _links: {} },
    )
  })
  return read
}

afterEach(() => theApi.mockReset())

describe('the organizations’ table', () => {
  it('plans an exchange with the row the arrows reach, on P', async () => {
    theApiAnswers({ '/api/organizations?q=': aSlice([acme, safran]) })
    await renderTheSpaAt('/organizations')
    await focusTheRowOf('Organisation 1')

    await userEvent.keyboard('{ArrowDown}p')

    const dialog = await screen.findByRole('dialog', { name: 'Planifier un échange' })
    expect(
      within(dialog).getByText('Un appel, un rendez-vous ou une visio à venir avec Safran SA.'),
    ).toBeInTheDocument()
    expect(await within(dialog).findByRole('radio', { name: 'Appel' })).toBeInTheDocument()
  })

  it('notes an exchange with the row on L', async () => {
    theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
    await renderTheSpaAt('/organizations')
    await focusTheRowOf('Safran SA')

    await userEvent.keyboard('l')

    const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })
    expect(
      within(dialog).getByText('Un appel, un message ou un rendez-vous avec Safran SA.'),
    ).toBeInTheDocument()
    expect(await within(dialog).findByRole('button', { name: /^Canal/ })).toBeInTheDocument()
  })

  it('notes a to-do on A, for the row’s organization or one of its contacts', async () => {
    theApiAnswers({
      '/api/organizations?q=': aSlice([safran]),
      [`/api/organizations/${SAFRAN}/to-dos`]: {
        toDos: [],
        _links: {
          self: { href: `/api/organizations/${SAFRAN}/to-dos`, method: 'GET' },
          noteToDo: { href: `/api/organizations/${SAFRAN}/to-dos`, method: 'POST' },
        },
      },
      [`/api/organizations/${SAFRAN}/contacts`]: { items: [nicolas] },
    })
    await renderTheSpaAt('/organizations')
    await focusTheRowOf('Safran SA')

    await userEvent.keyboard('a')

    const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    expect(await within(dialog).findByRole('radio', { name: 'Safran SA' })).toBeChecked()
    expect(await within(dialog).findByRole('radio', { name: 'Nicolas Bonnet' })).toBeInTheDocument()
  })

  it('opens the card of the row previewed on Enter, once Enter previewed it', async () => {
    theApiAnswers({
      '/api/organizations?q=': aSlice([acme, safran]),
      [`/api/organizations/${SAFRAN}`]: SAFRANS_RECORD,
    })
    const router = await renderTheSpaAt('/organizations')
    await screen.findByRole('link', { name: 'Safran SA' })

    await userEvent.keyboard('{ArrowDown}{Enter}')
    expect(router.state.location.pathname).toBe('/organizations')
    await userEvent.keyboard('{Enter}')

    await waitFor(() => expect(router.state.location.pathname).toBe(`/organizations/${SAFRAN}`))
  })

  describe('its preview', () => {
    const safranPreviewed = () =>
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        [`/api/organizations/${SAFRAN}`]: SAFRANS_RECORD,
      })

    it('previews the organization J and Enter reach, as soon as the list opens', async () => {
      safranPreviewed()
      await renderTheSpaAt('/organizations')
      await screen.findByRole('link', { name: 'Safran SA' })

      await userEvent.keyboard('j{Enter}')

      const preview = await screen.findByRole('complementary', { name: 'Aperçu de Safran SA' })
      expect(within(preview).getByRole('heading', { name: 'Safran SA' })).toBeInTheDocument()
      expect(await within(preview).findByRole('link', { name: '+33 1 40 00 00 00' })).toBeInTheDocument()
    })

    it('previews the organization of the row clicked, which the address names, and keeps the list', async () => {
      safranPreviewed()
      const router = await renderTheSpaAt('/organizations?view=list')

      await userEvent.click(within(await rowOf('Safran SA')).getByText('Paris'))

      expect(await screen.findByRole('complementary', { name: 'Aperçu de Safran SA' })).toBeInTheDocument()
      expect(screen.getByRole('link', { name: 'Organisation 1' })).toBeInTheDocument()
      expect(router.state.location.search).toEqual({ q: '', tags: '', view: 'list', selected: SAFRAN })
    })

    it('offers the gestures its timeline offers, which open their dialog', async () => {
      safranPreviewed()
      await renderTheSpaAt('/organizations')
      await userEvent.click(within(await rowOf('Safran SA')).getByText('Paris'))
      const preview = await screen.findByRole('complementary', { name: 'Aperçu de Safran SA' })

      await userEvent.click(await within(preview).findByRole('button', { name: /Planifier/ }))

      const dialog = await screen.findByRole('dialog', { name: 'Planifier un échange' })
      expect(
        within(dialog).getByText('Un appel, un rendez-vous ou une visio à venir avec Safran SA.'),
      ).toBeInTheDocument()
    })

    it('shows its exchanges at a glance', async () => {
      safranPreviewed()
      await renderTheSpaAt('/organizations')
      await userEvent.click(within(await rowOf('Safran SA')).getByText('Paris'))
      const preview = await screen.findByRole('complementary', { name: 'Aperçu de Safran SA' })

      expect(await within(preview).findByText('Aucun échange n’est encore noté.')).toBeInTheDocument()
    })

    it('closes on Escape', async () => {
      safranPreviewed()
      await renderTheSpaAt('/organizations')
      await userEvent.click(within(await rowOf('Safran SA')).getByText('Paris'))
      await screen.findByRole('complementary', { name: 'Aperçu de Safran SA' })

      await userEvent.keyboard('{Escape}')

      await waitFor(() =>
        expect(screen.queryByRole('complementary', { name: 'Aperçu de Safran SA' })).not.toBeInTheDocument(),
      )
    })

    it('closes with its button', async () => {
      safranPreviewed()
      await renderTheSpaAt('/organizations')
      await userEvent.click(within(await rowOf('Safran SA')).getByText('Paris'))
      const preview = await screen.findByRole('complementary', { name: 'Aperçu de Safran SA' })

      await userEvent.click(within(preview).getByRole('button', { name: 'Fermer l’aperçu' }))

      await waitFor(() =>
        expect(screen.queryByRole('complementary', { name: 'Aperçu de Safran SA' })).not.toBeInTheDocument(),
      )
    })
  })

  describe('its preview as a reading pane, on a wide screen', () => {
    onAWideScreen()

    const twoOrganizations = () =>
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        [`/api/organizations/${acme.id}`]: { ...SAFRANS_RECORD, id: acme.id, name: acme.name },
        [`/api/organizations/${SAFRAN}`]: SAFRANS_RECORD,
      })

    it('shows the first organization from the first display', async () => {
      twoOrganizations()
      await renderTheSpaAt('/organizations')

      expect(
        await screen.findByRole('complementary', { name: 'Aperçu d’Organisation 1' }),
      ).toBeInTheDocument()
    })

    it('moves along with J', async () => {
      twoOrganizations()
      await renderTheSpaAt('/organizations')
      await screen.findByRole('complementary', { name: 'Aperçu d’Organisation 1' })

      await userEvent.keyboard('j')

      expect(await screen.findByRole('complementary', { name: 'Aperçu de Safran SA' })).toBeInTheDocument()
    })

    it('stays closed once Escape closed it, until Enter opens it again', async () => {
      twoOrganizations()
      await renderTheSpaAt('/organizations')
      await screen.findByRole('complementary', { name: 'Aperçu d’Organisation 1' })

      await userEvent.keyboard('{Escape}j')

      expect(screen.queryByRole('complementary', { name: /^Aperçu/ })).not.toBeInTheDocument()
      await userEvent.keyboard('{Enter}')
      expect(await screen.findByRole('complementary', { name: 'Aperçu de Safran SA' })).toBeInTheDocument()
    })
  })

  describe('one slice after another', () => {
    scrollingTheListsByHand()

    const first = Array.from({ length: 20 }, (_, index) => anOrganization(index + 1))
    const next = Array.from({ length: 20 }, (_, index) => anOrganization(index + 21))
    const twoSlices = () =>
      theApiAnswers({
        '/api/organizations?q=': aSlice(first, first[19]?.id),
        [`/api/organizations?q=&after=${first[19]?.id}`]: aSlice(next),
      })

    it('shows 20 organizations, then the next 20 once the member reaches the end, until the end of the list', async () => {
      twoSlices()
      await renderTheSpaAt('/organizations')
      await screen.findByRole('link', { name: 'Organisation 20' })
      expect(within(screen.getByRole('table')).getAllByRole('row')).toHaveLength(1 + 20)

      theEndIsInView(true)

      expect(await screen.findByRole('link', { name: 'Organisation 40' })).toBeInTheDocument()
      expect(within(screen.getByRole('table')).getAllByRole('row')).toHaveLength(1 + 40)
      expect(screen.getByRole('status')).toHaveTextContent('Fin de la liste')
    })

    it('loads the next 20 once the keyboard moves down to the last loaded row', async () => {
      twoSlices()
      await renderTheSpaAt('/organizations')
      await screen.findByRole('link', { name: 'Organisation 20' })

      await userEvent.keyboard('{ArrowDown>19/}')

      expect(previewButtonOf('Organisation 20')).toHaveFocus()
      expect(await screen.findByRole('link', { name: 'Organisation 40' })).toBeInTheDocument()
    })
  })

  describe('the organization chosen before leaving the list', () => {
    scrollingTheListsByHand()

    const first = Array.from({ length: 20 }, (_, index) => anOrganization(index + 1))
    const next = Array.from({ length: 20 }, (_, index) => anOrganization(index + 21))

    /** The preview buttons scrolled into view, by their name, with how they were scrolled. */
    function theRowsScrolled() {
      const scrolled: { row: string | null; options: unknown }[] = []
      const spy = vi.spyOn(Element.prototype, 'scrollIntoView').mockImplementation(function (
        this: Element,
        options,
      ) {
        scrolled.push({ row: this.getAttribute('aria-label'), options })
      })
      onTestFinished(() => spy.mockRestore())
      return scrolled
    }

    it('returns to it once only: a search that shows it elsewhere leaves the focus in the search box', async () => {
      theApiAnswers({
        '/api/organizations?q=org': aSlice(first, first[19]?.id),
        [`/api/organizations?q=org&after=${first[19]?.id}`]: aSlice(next),
        '/api/organizations?q=orga': aSlice([next[9], ...first].filter((organization) => !!organization)),
      })
      const scrolled = theRowsScrolled()
      const router = await renderTheSpaAt(`/organizations?q=org&selected=${next[9]?.id}`)
      await waitFor(() => expect(previewButtonOf('Organisation 30')).toHaveFocus())

      await userEvent.type(screen.getByRole('searchbox'), 'a')

      await waitFor(() => expect(router.state.location.search).toMatchObject({ q: 'orga' }))
      await waitFor(() => expect(within(screen.getByRole('table')).getAllByRole('row')).toHaveLength(1 + 21))
      expect(screen.getByRole('searchbox')).toHaveFocus()
      expect(scrolled).toEqual([{ row: 'Aperçu d’Organisation 30', options: { block: 'center' } }])
    })

    it('shows it again in the middle of the screen, its row focused, the search kept, on going back', async () => {
      theApiAnswers({
        '/api/organizations?q=org': aSlice(first, first[19]?.id),
        [`/api/organizations?q=org&after=${first[19]?.id}`]: aSlice(next),
      })
      const router = await renderTheSpaAt('/organizations?q=org')
      await screen.findByRole('link', { name: 'Organisation 20' })
      theEndIsInView(true)
      await userEvent.click(await screen.findByRole('button', { name: 'Aperçu d’Organisation 30' }))
      await router.navigate({ to: '/organizations/new' })
      await waitFor(() => expect(screen.queryByRole('table')).not.toBeInTheDocument())
      const scrolled = theRowsScrolled()

      router.history.back()

      await waitFor(() =>
        expect(scrolled).toContainEqual({ row: 'Aperçu d’Organisation 30', options: { block: 'center' } }),
      )
      expect(previewButtonOf('Organisation 30')).toHaveFocus()
      expect(screen.getByRole('searchbox')).toHaveValue('org')
      expect(router.state.location.search).toMatchObject({ q: 'org', selected: next[9]?.id })
    })

    it('is the organization whose card the member opened from its row', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        [`/api/organizations/${SAFRAN}`]: SAFRANS_RECORD,
      })
      const router = await renderTheSpaAt('/organizations')

      await userEvent.click(await screen.findByRole('link', { name: 'Safran SA' }))
      await waitFor(() => expect(router.state.location.pathname).toBe(`/organizations/${SAFRAN}`))
      router.history.back()

      await waitFor(() => expect(router.state.location.search).toMatchObject({ selected: SAFRAN }))
    })

    it('reads the slices up to it when a link names it', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice(first, first[19]?.id),
        [`/api/organizations?q=&after=${first[19]?.id}`]: aSlice(next),
      })

      await renderTheSpaAt(`/organizations?selected=${next[9]?.id}`)

      await waitFor(() => expect(previewButtonOf('Organisation 30')).toHaveFocus())
    })
  })

  it('searches the organizations whose name or email starts with what is typed', async () => {
    const read = theApiAnswers({
      '/api/organizations?q=': aSlice([acme, safran]),
      '/api/organizations?q=saf': aSlice([safran]),
    })
    await renderTheSpaAt('/organizations')

    await userEvent.type(await screen.findByRole('searchbox'), 'saf')

    await waitFor(() =>
      expect(screen.queryByRole('link', { name: 'Organisation 1' })).not.toBeInTheDocument(),
    )
    expect(read).toContain('/api/organizations?q=saf')
    expect(screen.getByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
  })

  describe('its follow-up', () => {
    it('lists the organizations reached longest ago first, once sorted by their last exchange', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        '/api/organizations?q=&order=lastExchangeAscending': aSlice([safran, acme]),
      })
      const router = await renderTheSpaAt('/organizations')
      await screen.findByRole('link', { name: 'Organisation 1' })

      await userEvent.click(screen.getByRole('combobox', { name: 'Trier' }))
      await userEvent.click(screen.getByRole('option', { name: 'Dernier échange, le plus ancien d’abord' }))

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Safran SA', 'Organisation 1']))
      expect(router.state.location.search).toMatchObject({ order: 'lastExchangeAscending' })
    })

    it('describes the list without naming an order, since the sort menu shows it', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        '/api/organizations?q=&order=lastExchangeAscending': aSlice([safran, acme]),
      })
      await renderTheSpaAt('/organizations?order=lastExchangeAscending')
      await screen.findByRole('link', { name: 'Safran SA' })

      expect(screen.getByText('Les organisations que vous prospectez.')).toBeInTheDocument()
    })

    it.each([
      ['warmest', 'Les plus chaudes d’abord'],
      ['coldest', 'Les plus froides d’abord'],
    ])('lists the organizations by their temperature, %s first', async (order, label) => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        [`/api/organizations?q=&order=${order}`]: aSlice([safran, acme]),
      })
      const router = await renderTheSpaAt('/organizations')
      await screen.findByRole('link', { name: 'Organisation 1' })

      await userEvent.click(screen.getByRole('combobox', { name: 'Trier' }))
      await userEvent.click(screen.getByRole('option', { name: label }))

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Safran SA', 'Organisation 1']))
      expect(router.state.location.search).toMatchObject({ order })
    })

    it('keeps only the organizations of the temperatures chosen, which the address names', async () => {
      theApiAnswers({
        '/api/organizations?q=&temperature=cold': aSlice([acme, safran]),
        [`/api/organizations?${new URLSearchParams({ q: '', temperature: 'cold,none' })}`]: aSlice([safran]),
      })
      const router = await renderTheSpaAt('/organizations?temperature=cold')
      await screen.findByRole('link', { name: 'Organisation 1' })

      await userEvent.click(
        within(screen.getByRole('group', { name: 'Température' })).getByRole('button', {
          name: 'Aucun échange',
        }),
      )

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Safran SA']))
      expect(screen.getByRole('button', { name: 'Froid' })).toHaveAttribute('aria-pressed', 'true')
      expect(router.state.location.search).toMatchObject({ temperature: 'cold,none' })
    })

    it('keeps only the organizations with nothing planned and nothing to do, once filtered so', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        '/api/organizations?q=&withoutNextStep=true': aSlice([safran]),
      })
      const router = await renderTheSpaAt('/organizations')
      await screen.findByRole('link', { name: 'Organisation 1' })

      await userEvent.click(screen.getByRole('button', { name: 'Sans prochaine étape' }))

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Safran SA']))
      expect(screen.getByRole('button', { name: 'Sans prochaine étape' })).toHaveAttribute(
        'aria-pressed',
        'true',
      )
      expect(router.state.location.search).toMatchObject({ withoutNextStep: true })
    })

    it('lists them all again once the filter is off, which the address no longer names', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        '/api/organizations?q=&withoutNextStep=true': aSlice([safran]),
      })
      const router = await renderTheSpaAt('/organizations?withoutNextStep=true')
      await screen.findByRole('link', { name: 'Safran SA' })

      await userEvent.click(screen.getByRole('button', { name: 'Sans prochaine étape' }))

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Organisation 1', 'Safran SA']))
      expect(screen.getByRole('button', { name: 'Sans prochaine étape' })).toHaveAttribute(
        'aria-pressed',
        'false',
      )
      expect(router.state.location.href).not.toContain('withoutNextStep')
    })

    it('keeps only the organizations of the status chosen, which the address names', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        '/api/organizations?q=&status=inConversation': aSlice([safran]),
      })
      const router = await renderTheSpaAt('/organizations')
      await screen.findByRole('link', { name: 'Organisation 1' })

      await userEvent.click(
        within(screen.getByRole('group', { name: 'Statut' })).getByRole('button', {
          name: 'En conversation',
        }),
      )

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Safran SA']))
      expect(screen.getByRole('button', { name: 'En conversation' })).toHaveAttribute('aria-pressed', 'true')
      expect(router.state.location.search).toMatchObject({ status: 'inConversation' })
    })

    it('keeps the organizations of each status chosen, in the order the statuses follow', async () => {
      theApiAnswers({
        '/api/organizations?q=&status=inConversation': aSlice([safran]),
        [`/api/organizations?${new URLSearchParams({ q: '', status: 'contacted,inConversation' })}`]: aSlice([
          acme,
          safran,
        ]),
      })
      const router = await renderTheSpaAt('/organizations?status=inConversation')
      await screen.findByRole('link', { name: 'Safran SA' })

      await userEvent.click(screen.getByRole('button', { name: 'Contactée' }))

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Organisation 1', 'Safran SA']))
      expect(router.state.location.search).toMatchObject({ status: 'contacted,inConversation' })
    })

    it('leaves out of the search a status the address names that is none', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        '/api/organizations?q=&status=inConversation': aSlice([safran]),
      })
      await renderTheSpaAt('/organizations?status=inConversation,warm')

      await screen.findByRole('link', { name: 'Safran SA' })
      expect(theNamesInTheTable()).toEqual(['Safran SA'])
      expect(screen.getByRole('button', { name: 'En conversation' })).toHaveAttribute('aria-pressed', 'true')
    })

    it('sets each chosen status apart with a check, and no other', async () => {
      theApiAnswers({
        [`/api/organizations?${new URLSearchParams({ q: '', status: 'contacted,client' })}`]: aSlice([acme]),
      })
      await renderTheSpaAt('/organizations?status=contacted,client')
      await screen.findByRole('link', { name: 'Organisation 1' })

      const checked = within(screen.getByRole('group', { name: 'Statut' }))
        .getAllByRole('button')
        .filter((status) => status.querySelector('.lucide-check') !== null)
      expect(checked.map((status) => status.textContent)).toEqual(['Contactée', 'Cliente'])
    })

    it('sets « Sans prochaine étape » apart with a check once it is on', async () => {
      theApiAnswers({ '/api/organizations?q=&withoutNextStep=true': aSlice([safran]) })
      await renderTheSpaAt('/organizations?withoutNextStep=true')
      await screen.findByRole('link', { name: 'Safran SA' })

      expect(
        screen.getByRole('button', { name: 'Sans prochaine étape' }).querySelector('.lucide-check'),
      ).not.toBeNull()
    })

    it('marks only the chosen temperatures, with the other filters’ check and stroke', async () => {
      theApiAnswers({
        [`/api/organizations?${new URLSearchParams({ q: '', temperature: 'hot,cold' })}`]: aSlice([acme]),
      })
      await renderTheSpaAt('/organizations?temperature=hot,cold')
      await screen.findByRole('link', { name: 'Organisation 1' })

      const checked = within(screen.getByRole('group', { name: 'Température' }))
        .getAllByRole('button')
        .filter((temperature) => temperature.querySelector('.lucide-check') !== null)
      expect(checked.map((temperature) => temperature.textContent)).toEqual(['Opportunité ouverte', 'Froid'])
      expect(screen.getByRole('button', { name: 'Froid' })).toHaveClass('aria-pressed:border-primary')
    })

    it('lists them all again once no status is chosen, which the address no longer names', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        '/api/organizations?q=&status=inConversation': aSlice([safran]),
      })
      const router = await renderTheSpaAt('/organizations?status=inConversation')
      await screen.findByRole('link', { name: 'Safran SA' })

      await userEvent.click(screen.getByRole('button', { name: 'En conversation' }))

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Organisation 1', 'Safran SA']))
      expect(router.state.location.href).not.toContain('status')
    })

    it('flags « À relancer » the organizations the core lists to follow up', async () => {
      const inConversation = {
        openToDos: 0,
        prospectingStatus: 'inConversation',
        temperature: 'none',
      } as const
      theApiAnswers({
        '/api/organizations?q=': aSlice([
          { ...acme, followUp: inConversation },
          { ...safran, followUp: inConversation },
        ]),
        '/api/me/organizations-to-follow-up': {
          quietForDays: 14,
          items: [
            {
              id: SAFRAN,
              name: 'Safran SA',
              reason: 'quiet',
              quietDays: 17,
              _links: { organization: { href: `/api/organizations/${SAFRAN}`, method: 'GET' } },
            },
          ],
          _links: { self: { href: '/api/me/organizations-to-follow-up', method: 'GET' } },
        },
      })
      await renderTheSpaAt('/organizations')

      const safransRow = await rowOf('Safran SA')
      await waitFor(() => expect(safransRow).toHaveTextContent(/En conversation À relancer/))
      expect(await rowOf('Organisation 1')).not.toHaveTextContent(/À relancer/)
    })

    it('lists the most recently prospected first again, without naming that order in the address', async () => {
      theApiAnswers({
        '/api/organizations?q=': aSlice([acme, safran]),
        '/api/organizations?q=&order=lastExchangeAscending': aSlice([safran, acme]),
      })
      const router = await renderTheSpaAt('/organizations?order=lastExchangeAscending')
      await screen.findByRole('link', { name: 'Organisation 1' })

      await userEvent.click(screen.getByRole('combobox', { name: 'Trier' }))
      await userEvent.click(screen.getByRole('option', { name: 'Les plus récentes' }))

      await waitFor(() => expect(theNamesInTheTable()).toEqual(['Organisation 1', 'Safran SA']))
      expect(router.state.location.search).not.toHaveProperty('order')
    })
  })

  it('offers to clear a search that finds no organization, which lists them all again', async () => {
    theApiAnswers({ '/api/organizations?q=': aSlice([safran]), '/api/organizations?q=zz': aSlice([]) })
    await renderTheSpaAt('/organizations?q=zz')

    expect(await screen.findByText('Aucune organisation ne correspond à « zz ».')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Effacer la recherche' }))

    expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
    expect(screen.getByRole('searchbox')).toHaveValue('')
  })

  describe('a filter that finds no organization', () => {
    it('says no organization matches the filters, rather than inviting the member to prospect a first one', async () => {
      theApiAnswers({ '/api/organizations?q=&status=client': aSlice([]) })
      await renderTheSpaAt('/organizations?status=client')

      expect(await screen.findByRole('heading', { name: 'Aucun résultat' })).toBeInTheDocument()
      expect(screen.getByText('Aucune organisation ne correspond aux filtres choisis.')).toBeInTheDocument()
      expect(screen.queryByRole('heading', { name: 'Aucune organisation' })).not.toBeInTheDocument()
    })

    it('offers to remove the filters, which lists them all again and leaves the address naming none', async () => {
      theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
      const router = await renderTheSpaAt('/organizations?status=client')

      await userEvent.click(await screen.findByRole('button', { name: 'Retirer les filtres' }))

      expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
      expect(router.state.location.href).not.toContain('status')
    })

    it('says so for a temperature, and removes it with the other filters', async () => {
      theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
      const router = await renderTheSpaAt('/organizations?temperature=hot')

      expect(
        await screen.findByText('Aucune organisation ne correspond aux filtres choisis.'),
      ).toBeInTheDocument()
      await userEvent.click(screen.getByRole('button', { name: 'Retirer les filtres' }))

      expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
      expect(router.state.location.href).not.toContain('temperature')
    })

    it('says so for « Sans prochaine étape », and removes it with the other filters', async () => {
      theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
      const router = await renderTheSpaAt('/organizations?withoutNextStep=true')

      expect(
        await screen.findByText('Aucune organisation ne correspond aux filtres choisis.'),
      ).toBeInTheDocument()
      await userEvent.click(screen.getByRole('button', { name: 'Retirer les filtres' }))

      expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
      expect(router.state.location.href).not.toContain('withoutNextStep')
    })

    it('keeps the order chosen once the filters are removed', async () => {
      theApiAnswers({ '/api/organizations?q=&order=lastExchangeAscending': aSlice([safran]) })
      const router = await renderTheSpaAt('/organizations?status=client&order=lastExchangeAscending')

      await userEvent.click(await screen.findByRole('button', { name: 'Retirer les filtres' }))

      expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
      expect(router.state.location.search).toMatchObject({ order: 'lastExchangeAscending' })
    })

    it('removes them without a step the back button would return to', async () => {
      theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
      const router = await renderTheSpaAt('/organizations?status=client')

      await userEvent.click(await screen.findByRole('button', { name: 'Retirer les filtres' }))

      expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
      expect(router.history.length).toBe(1)
    })
  })

  it('empties the search box when the navigation clears the search', async () => {
    theApiAnswers({
      '/api/organizations?q=': aSlice([acme, safran]),
      '/api/organizations?q=saf': aSlice([safran]),
    })
    const router = await renderTheSpaAt('/organizations?q=saf')

    await userEvent.click(theNavigationEntry('Organisations'))

    expect(await screen.findByRole('link', { name: 'Organisation 1' })).toBeInTheDocument()
    expect(router.state.location.search).toMatchObject({ q: '' })
    expect(screen.getByRole('searchbox')).toHaveValue('')
  })

  it('offers a new organization while there is none yet', async () => {
    theApiAnswers({ '/api/organizations?q=': aSlice([]) })
    await renderTheSpaAt('/organizations')

    const empty = (await screen.findByRole('heading', { name: 'Aucune organisation' })).closest('div')
      ?.parentElement as HTMLElement
    expect(within(empty).getByRole('link', { name: 'Nouvelle organisation' })).toHaveAttribute(
      'href',
      '/organizations/new',
    )
  })

  it('offers no new organization when the list does not offer to start prospecting', async () => {
    theApiAnswers({
      '/api/organizations?q=': { items: [], _links: { self: { href: '/api/organizations', method: 'GET' } } },
    })
    await renderTheSpaAt('/organizations')

    expect(await screen.findByRole('heading', { name: 'Aucune organisation' })).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'Nouvelle organisation' })).not.toBeInTheDocument()
  })

  it('tells each key the table answers to, beside what it does', async () => {
    theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
    await renderTheSpaAt('/organizations')

    const legend = (await screen.findByText('naviguer')).parentElement
    expect(legend).toHaveTextContent('↑↓naviguer↵aperçu, puis ficheÉchapfermerLnoterPplanifierAaction')
  })

  it('names the escape key in the language the front speaks', async () => {
    applyLanguage('en')
    theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
    await renderTheSpaAt('/organizations')

    const legend = (await screen.findByText('navigate')).parentElement
    expect(legend).toHaveTextContent('Esc')
    expect(legend).not.toHaveTextContent('Échap')
  })

  it('closes the dialog of the row’s gesture on Escape', async () => {
    theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
    await renderTheSpaAt('/organizations')
    await focusTheRowOf('Safran SA')
    await userEvent.keyboard('p')
    await screen.findByRole('dialog', { name: 'Planifier un échange' })

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
  })

  it.each([
    ['p', 'Planifier un échange'],
    ['a', 'Nouvelle action à faire'],
  ])(
    'gives the focus back to the row once the dialog of %s closes, for its keys to go on',
    async (key, dialog) => {
      theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
      await renderTheSpaAt('/organizations')
      await focusTheRowOf('Safran SA')
      await userEvent.keyboard(key)
      await screen.findByRole('dialog', { name: dialog })

      await userEvent.keyboard('{Escape}')

      await waitFor(() => expect(previewButtonOf('Safran SA')).toHaveFocus())
    },
  )

  it('reads no organization’s contacts until a to-do is noted from its row', async () => {
    const read = theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
    await renderTheSpaAt('/organizations')
    await focusTheRowOf('Safran SA')
    await userEvent.keyboard('p')
    await screen.findByRole('dialog', { name: 'Planifier un échange' })

    expect(read.filter((path) => path.endsWith('/contacts'))).toEqual([])
  })

  it('lists its keys in the help on « ? »', async () => {
    theApiAnswers({ '/api/organizations?q=': aSlice([safran]) })
    await renderTheSpaAt('/organizations')
    await screen.findByRole('link', { name: 'Safran SA' })

    await userEvent.keyboard('?')

    const help = screen.getByRole('dialog', { name: 'Raccourcis clavier' })
    const ofThePage = within(help).getByRole('list', { name: 'Sur cette page' })
    expect(
      within(ofThePage)
        .getAllByRole('listitem')
        .map((line) => line.textContent),
    ).toEqual([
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
})

/** The organizations' names, in the table's order. */
const theNamesInTheTable = () =>
  screen
    .getAllByRole('row')
    .slice(1)
    .map((row) => within(row).getAllByRole('link')[0]?.textContent)

async function rowOf(name: string) {
  return (await screen.findByRole('link', { name })).closest('tr') as HTMLElement
}

/** A row's preview button, which holds the row's focus. */
const previewButtonOf = (name: string) =>
  screen.getByRole('button', { name: new RegExp(`^Aperçu d(e |’)${name}$`) })

async function focusTheRowOf(name: string) {
  await screen.findByRole('link', { name })
  act(() => previewButtonOf(name).focus())
}

/** An entry of the main navigation, by the name it starts with: its count follows it. */
function theNavigationEntry(name: string) {
  return within(screen.getByRole('navigation', { name: 'Navigation principale' })).getByRole('link', {
    name: new RegExp(`^${name}`),
  })
}
