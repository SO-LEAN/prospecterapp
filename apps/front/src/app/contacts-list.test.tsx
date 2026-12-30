import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, onTestFinished, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { ContactInList } from '@/features/contacts/queries'
import { onAWideScreen } from '@/test/a-screen'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { scrollingTheListsByHand, theEndIsInView } from '@/test/the-end-of-a-list'

/** The contacts list on the SPA's routes: a table whose rows fold the tags that Prospecter sets by itself. */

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

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'
const JULIE = '0190a1c0-0000-7000-8000-000000000008'

/** The contacts' names, in the table's order. */
const theNamesInTheTable = () =>
  screen.getAllByRole('link', { name: /^(Nicolas Bonnet|Julie Martin)$/ }).map((link) => link.textContent)

const me: Account = {
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const nicolas: ContactInList = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: NICOLAS,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  title: 'x',
  jobTitle: 'Engineering Manager',
  contactDetails: { email: 'n.bonnet@safran.test', phoneNumber: '+33 6 12 00 00 00', links: [] },
  masked: false,
  organizations: [],
  tags: {
    own: ['#DECISION_MAKER'],
    inherited: [{ name: '#GRAND_EST', from: [], geographic: true }],
    automatic: ['#EMAIL', '#PHONE'],
    toAttach: false,
  },
  _links: { self: { href: `/api/contacts/${NICOLAS}`, method: 'GET' } },
}

/**
 * The contacts the API finds for each text searched, the text followed by « | with others » when the search keeps
 * the contacts a colleague holds, then by « | <order> » and « | <temperatures> » when the search names them. Any other
 * text finds Nicolas. Each slice follows the cursor `after`.
 */
function theApiAnswers(
  found: Record<string, ContactInList[]> = {},
  after: Record<string, ContactInList[]> = {},
) {
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input))
    const cursor = url.searchParams.get('after')
    const everyones = url.searchParams.get('withoutOthersContacts') === 'true' ? '' : ' | with others'
    const ranked = ['order', 'temperature']
      .map((name) => url.searchParams.get(name))
      .filter((value) => value !== null)
      .map((value) => ` | ${value}`)
      .join('')
    const searched = cursor === null ? `${url.searchParams.get('q') ?? ''}${everyones}${ranked}` : cursor
    const slices = cursor === null ? found : after
    const items = slices[searched] ?? [nicolas]
    const next = after[items.at(-1)?.id ?? ''] && items.at(-1)?.id
    const answers: Record<string, unknown> = {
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
      '/api/contacts': {
        items,
        _links: {
          self: { href: '/api/contacts', method: 'GET' },
          ...(next && { next: { href: `/api/contacts?after=${next}`, method: 'GET' } }),
          search: { href: '/api/contacts', method: 'GET' },
          searchByTags: { href: '/api/tagged-contacts', method: 'GET' },
        },
      },
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
}

describe('my contacts as a table', () => {
  afterEach(() => theApi.mockReset())

  it('folds on each row the tags that Prospecter sets, as the list gives them', async () => {
    theApiAnswers()

    await renderTheSpaAt('/contacts')

    const row = (await screen.findByRole('link', { name: 'Nicolas Bonnet' })).closest('tr') as HTMLElement
    expect(within(row).getByRole('button', { name: 'Voir les 3 tags automatiques' })).toBeInTheDocument()
    expect(within(row).getByRole('link', { name: '#DECISION_MAKER' })).toBeInTheDocument()
    expect(within(row).getByRole('link', { name: 'Écrire à Nicolas Bonnet' })).toHaveAttribute(
      'href',
      'mailto:n.bonnet@safran.test',
    )
  })

  it('offers to clear a search that finds no contact, which lists them all again', async () => {
    theApiAnswers({ zzz: [] })
    await renderTheSpaAt('/contacts?q=zzz')

    expect(await screen.findByText('Aucun contact ne correspond à « zzz ».')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Effacer la recherche' }))

    expect(await screen.findByRole('link', { name: 'Nicolas Bonnet' })).toBeInTheDocument()
    expect(screen.getByRole('searchbox')).toHaveValue('')
  })

  it('shows by default only « Mes contacts », without the contacts a colleague holds', async () => {
    theApiAnswers({ '': [], ' | with others': [nicolas] })
    const router = await renderTheSpaAt('/contacts')

    const option = await screen.findByRole('checkbox', { name: 'Mes contacts' })

    expect(option).toBeChecked()
    expect(await screen.findByText('Aucun contact')).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'Nicolas Bonnet' })).not.toBeInTheDocument()
    expect(router.state.location.search).not.toHaveProperty('withOthers')
  })

  it('shows the contacts a colleague holds once the member unticks « Mes contacts », which the address keeps', async () => {
    const held: ContactInList = {
      ...nicolas,
      heldBy: { name: { firstName: 'Camille', lastName: 'Martin' }, email: 'camille@babbage.test' },
    }
    theApiAnswers({ '': [], ' | with others': [held] })
    const router = await renderTheSpaAt('/contacts')
    const option = await screen.findByRole('checkbox', { name: 'Mes contacts' })

    await userEvent.click(option)

    expect(await screen.findByText('À rattacher · détenu par Camille Martin')).toBeInTheDocument()
    expect(option).not.toBeChecked()
    expect(router.state.location.search).toMatchObject({ withOthers: true })
  })

  it('hides again the contacts a colleague holds once the member ticks « Mes contacts » again', async () => {
    theApiAnswers({ '': [], ' | with others': [nicolas] })
    const router = await renderTheSpaAt('/contacts?withOthers=true')
    const option = await screen.findByRole('checkbox', { name: 'Mes contacts' })
    expect(option).not.toBeChecked()
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })

    await userEvent.click(option)

    await waitFor(() =>
      expect(screen.queryByRole('link', { name: 'Nicolas Bonnet' })).not.toBeInTheDocument(),
    )
    expect(option).toBeChecked()
    expect(router.state.location.search).not.toHaveProperty('withOthers')
  })

  it('keeps « Mes contacts » while the member types a search', async () => {
    theApiAnswers({ bon: [], 'bon | with others': [nicolas] })
    await renderTheSpaAt('/contacts')
    expect(await screen.findByRole('checkbox', { name: 'Mes contacts' })).toBeChecked()

    await userEvent.type(screen.getByRole('searchbox'), 'bon')

    expect(await screen.findByText('Aucun contact ne correspond à « bon ».')).toBeInTheDocument()
  })

  it('keeps the contacts a colleague holds while the member types a search, once « Mes contacts » is unticked', async () => {
    theApiAnswers({ bon: [nicolas], 'bon | with others': [] })
    await renderTheSpaAt('/contacts?withOthers=true')
    await screen.findByRole('checkbox', { name: 'Mes contacts' })

    await userEvent.type(screen.getByRole('searchbox'), 'bon')

    expect(await screen.findByText('Aucun contact ne correspond à « bon ».')).toBeInTheDocument()
  })

  it('lists the warmest contacts first, which the address keeps', async () => {
    const julie: ContactInList = { ...nicolas, id: JULIE, name: { firstName: 'Julie', lastName: 'Martin' } }
    theApiAnswers({ '': [nicolas, julie], ' | warmest': [julie, nicolas] })
    const router = await renderTheSpaAt('/contacts')
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })

    await userEvent.click(screen.getByRole('combobox', { name: 'Trier' }))
    await userEvent.click(screen.getByRole('option', { name: 'Les plus chauds d’abord' }))

    await waitFor(() => expect(theNamesInTheTable()).toEqual(['Julie Martin', 'Nicolas Bonnet']))
    expect(router.state.location.search).toMatchObject({ order: 'warmest' })
  })

  it('lists the most recent contacts first again, without naming that order in the address', async () => {
    const julie: ContactInList = { ...nicolas, id: JULIE, name: { firstName: 'Julie', lastName: 'Martin' } }
    theApiAnswers({ '': [nicolas, julie], ' | coldest': [julie, nicolas] })
    const router = await renderTheSpaAt('/contacts?order=coldest')
    await screen.findByRole('link', { name: 'Julie Martin' })

    await userEvent.click(screen.getByRole('combobox', { name: 'Trier' }))
    await userEvent.click(screen.getByRole('option', { name: 'Les plus récents' }))

    await waitFor(() => expect(theNamesInTheTable()).toEqual(['Nicolas Bonnet', 'Julie Martin']))
    expect(router.state.location.search).not.toHaveProperty('order')
  })

  it('keeps only the contacts of the temperatures chosen, which the address names', async () => {
    const julie: ContactInList = { ...nicolas, id: JULIE, name: { firstName: 'Julie', lastName: 'Martin' } }
    theApiAnswers({ ' | cold': [nicolas], ' | cold,none': [julie] })
    const router = await renderTheSpaAt('/contacts?temperature=cold')
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })

    await userEvent.click(
      within(screen.getByRole('group', { name: 'Température' })).getByRole('button', {
        name: 'Aucun échange',
      }),
    )

    await waitFor(() => expect(theNamesInTheTable()).toEqual(['Julie Martin']))
    expect(screen.getByRole('button', { name: 'Froid' })).toHaveAttribute('aria-pressed', 'true')
    expect(router.state.location.search).toMatchObject({ temperature: 'cold,none' })
  })

  it('offers to remove the filters that keep no contact, which lists them all again in the order chosen', async () => {
    theApiAnswers({ ' | coldest | hot': [] })
    const router = await renderTheSpaAt('/contacts?order=coldest&temperature=hot')

    expect(await screen.findByText('Aucun contact ne correspond aux filtres choisis.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Retirer les filtres' }))

    expect(await screen.findByRole('link', { name: 'Nicolas Bonnet' })).toBeInTheDocument()
    expect(router.state.location.search).not.toHaveProperty('temperature')
    expect(router.state.location.search).toMatchObject({ order: 'coldest' })
  })

  it('keeps the order and the temperatures while the member types a search', async () => {
    const julie: ContactInList = { ...nicolas, id: JULIE, name: { firstName: 'Julie', lastName: 'Martin' } }
    theApiAnswers({ 'bon | coldest | cold': [julie] })
    await renderTheSpaAt('/contacts?order=coldest&temperature=cold')
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })

    await userEvent.type(screen.getByRole('searchbox'), 'bon')

    expect(await screen.findByRole('link', { name: 'Julie Martin' })).toBeInTheDocument()
  })

  it('keeps the order and the temperatures once the member unticks « Mes contacts »', async () => {
    const julie: ContactInList = { ...nicolas, id: JULIE, name: { firstName: 'Julie', lastName: 'Martin' } }
    theApiAnswers({ ' | with others | coldest | cold': [julie] })
    await renderTheSpaAt('/contacts?order=coldest&temperature=cold')
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })

    await userEvent.click(screen.getByRole('checkbox', { name: 'Mes contacts' }))

    expect(await screen.findByRole('link', { name: 'Julie Martin' })).toBeInTheDocument()
  })

  it('says that no contact matches the text searched, even with temperatures chosen', async () => {
    theApiAnswers({ 'bon | cold': [] })
    await renderTheSpaAt('/contacts?q=bon&temperature=cold')

    expect(await screen.findByText('Aucun contact ne correspond à « bon ».')).toBeInTheDocument()
  })

  describe('one slice after another', () => {
    scrollingTheListsByHand()

    const aContact = (index: number): ContactInList => ({
      ...nicolas,
      id: `0190a1c0-0000-7000-8000-${String(index).padStart(12, '0')}`,
      name: { firstName: 'Contact', lastName: String(index) },
    })
    const first = Array.from({ length: 20 }, (_, index) => aContact(index + 1))
    const next = Array.from({ length: 20 }, (_, index) => aContact(index + 21))
    const twoSlices = () => theApiAnswers({ '': first }, { [first[19]?.id ?? '']: next })

    it('shows 20 contacts, then the next 20 once the member reaches the end, until the end of the list', async () => {
      twoSlices()
      await renderTheSpaAt('/contacts')
      await screen.findByRole('link', { name: 'Contact 20' })

      theEndIsInView(true)

      expect(await screen.findByRole('link', { name: 'Contact 40' })).toBeInTheDocument()
      expect(within(screen.getByRole('table')).getAllByRole('row')).toHaveLength(1 + 40)
      expect(screen.getByRole('status')).toHaveTextContent('Fin de la liste')
    })

    it('loads the next 20 once the keyboard moves down to the last loaded row', async () => {
      twoSlices()
      await renderTheSpaAt('/contacts')
      await screen.findByRole('link', { name: 'Contact 20' })

      await userEvent.keyboard('{ArrowDown>19/}')

      expect(await screen.findByRole('link', { name: 'Contact 40' })).toBeInTheDocument()
    })
  })
})

describe('the contact chosen before leaving the list', () => {
  scrollingTheListsByHand()
  afterEach(() => theApi.mockReset())

  const aContact = (index: number): ContactInList => ({
    ...nicolas,
    id: `0190a1c0-0000-7000-8000-${String(index).padStart(12, '0')}`,
    name: { firstName: 'Contact', lastName: String(index) },
  })
  const first = Array.from({ length: 20 }, (_, index) => aContact(index + 1))
  const next = Array.from({ length: 20 }, (_, index) => aContact(index + 21))
  const twoSlices = () => theApiAnswers({ '': first }, { [first[19]?.id ?? '']: next })
  const previewButtonOf = (name: string) => screen.getByRole('button', { name: `Aperçu de ${name}` })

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

  it('shows it in the middle of the screen, its row focused, on going back to the list', async () => {
    twoSlices()
    const router = await renderTheSpaAt('/contacts')
    await screen.findByRole('link', { name: 'Contact 20' })
    theEndIsInView(true)
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Contact 30' }))
    await router.navigate({ to: '/contacts/new' })
    await waitFor(() => expect(screen.queryByRole('table')).not.toBeInTheDocument())
    const scrolled = theRowsScrolled()

    router.history.back()

    await waitFor(() =>
      expect(scrolled).toContainEqual({ row: 'Aperçu de Contact 30', options: { block: 'center' } }),
    )
    expect(previewButtonOf('Contact 30')).toHaveFocus()
  })

  it('reads the slices up to it when a link names it, then shows it in the middle of the screen', async () => {
    twoSlices()
    const scrolled = theRowsScrolled()

    await renderTheSpaAt(`/contacts?selected=${aContact(30).id}`)

    await waitFor(() =>
      expect(scrolled).toContainEqual({ row: 'Aperçu de Contact 30', options: { block: 'center' } }),
    )
    expect(previewButtonOf('Contact 30')).toHaveFocus()
    expect(screen.queryByRole('link', { name: 'Contact 40' })).toBeInTheDocument()
  })

  it('shows the contact that followed it once it left the list, as chosen', async () => {
    twoSlices()
    const router = await renderTheSpaAt('/contacts')
    await screen.findByRole('link', { name: 'Contact 20' })
    theEndIsInView(true)
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Contact 30' }))
    await router.navigate({ to: '/contacts/new' })
    await waitFor(() => expect(screen.queryByRole('table')).not.toBeInTheDocument())
    const theThirtiethLeft = next.filter(({ id }) => id !== aContact(30).id)
    theApiAnswers({ '': first }, { [first[19]?.id ?? '']: theThirtiethLeft })
    router.options.context.queryClient.removeQueries()
    const scrolled = theRowsScrolled()

    router.history.back()

    await waitFor(() =>
      expect(scrolled).toContainEqual({ row: 'Aperçu de Contact 31', options: { block: 'center' } }),
    )
    expect(router.state.location.search).toMatchObject({ selected: aContact(31).id })
  })

  it('reads no slice for an address that names no contact by its id', async () => {
    twoSlices()

    await renderTheSpaAt('/contacts?selected=not-a-contact')

    await screen.findByRole('link', { name: 'Contact 20' })
    await act(() => new Promise((resolve) => setTimeout(resolve, 100)))
    expect(
      theApi.mock.calls.filter(([input]) =>
        String(input instanceof Request ? input.url : input).includes('after='),
      ),
    ).toEqual([])
  })

  it('chooses no contact when the member unfolds the tags of their row', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts')

    await userEvent.click(await screen.findByRole('button', { name: 'Voir les 3 tags automatiques' }))

    expect(router.state.location.search).not.toHaveProperty('selected')
  })

  /** Chooses a contact of the two slices, then leaves the list for another page. */
  async function chooseThenLeave(name: string) {
    twoSlices()
    const router = await renderTheSpaAt('/contacts')
    await screen.findByRole('link', { name: 'Contact 20' })
    theEndIsInView(true)
    await userEvent.click(await screen.findByRole('button', { name: `Aperçu de ${name}` }))
    await router.navigate({ to: '/contacts/new' })
    await waitFor(() => expect(screen.queryByRole('table')).not.toBeInTheDocument())
    return router
  }

  const without = (contacts: ContactInList[], ...left: number[]) =>
    contacts.filter(({ id }) => !left.some((index) => aContact(index).id === id))

  it('shows the contact that preceded it once every slice is read without it or the contact after it', async () => {
    const router = await chooseThenLeave('Contact 30')
    theApiAnswers({ '': first }, { [first[19]?.id ?? '']: without(next, 30, 31) })
    router.options.context.queryClient.removeQueries()
    const scrolled = theRowsScrolled()

    router.history.back()

    await waitFor(() =>
      expect(scrolled).toContainEqual({ row: 'Aperçu de Contact 29', options: { block: 'center' } }),
    )
    expect(router.state.location.search).toMatchObject({ selected: aContact(29).id })
  })

  it('shows the contact that preceded it once the next slice fails, without it', async () => {
    const router = await chooseThenLeave('Contact 20')
    const theFirstWithout20 = without(first, 20)
    theApiAnswers({ '': theFirstWithout20 }, { [theFirstWithout20.at(-1)?.id ?? '']: next })
    const answered = theApi.getMockImplementation()
    theApi.mockImplementation(async (input) => {
      const url = new URL(input instanceof Request ? input.url : String(input))
      if (url.searchParams.has('after')) return Response.json({}, { status: 500 })
      return answered ? answered(input) : Response.json({})
    })
    router.options.context.queryClient.removeQueries()
    const scrolled = theRowsScrolled()

    router.history.back()

    await waitFor(() =>
      expect(scrolled).toContainEqual({ row: 'Aperçu de Contact 19', options: { block: 'center' } }),
    )
    expect(router.state.location.search).toMatchObject({ selected: aContact(19).id })
  })

  describe('on a wide screen', () => {
    onAWideScreen()

    it('opens its preview again on going back to the list', async () => {
      twoSlices()
      const router = await renderTheSpaAt('/contacts')
      await screen.findByRole('link', { name: 'Contact 20' })
      theEndIsInView(true)
      await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Contact 30' }))
      await router.navigate({ to: '/contacts/new' })
      await waitFor(() => expect(screen.queryByRole('table')).not.toBeInTheDocument())

      router.history.back()

      expect(await screen.findByRole('complementary', { name: 'Aperçu de Contact 30' })).toBeInTheDocument()
      await waitFor(() => expect(previewButtonOf('Contact 30')).toHaveFocus())
    })
  })
})
