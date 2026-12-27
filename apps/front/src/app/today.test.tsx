import type { QueryClient } from '@tanstack/react-query'
import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { organizationsQuery } from '@/features/organizations/queries'
import { UNDO_TOAST_DURATION_MS } from '@/shared/ui/undo-toast'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * « Aujourd’hui » on the SPA's routes (`routes/_app/index.tsx`): the queue beside my day's agenda, under the
 * appointments to come, then my other figures on one line.
 */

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

/** Friday 13 November 2026, 10:00 in the browser's time zone. */
const NOW = new Date(2026, 10, 13, 10, 0)
const NO_BREAK_SPACE = '\u00a0'

const json = (body: unknown, status = 200) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })

const notFound = () =>
  json(
    { type: 'about:blank', title: 'Refused', status: 404, detail: 'Refused: notFound', reason: 'notFound' },
    404,
  )

const self = (href: string) => ({ self: { href, method: 'GET' } })

function planned(id: string, channel: 'meeting' | 'videoCall', occurredAt: Date) {
  return {
    exchange: {
      id,
      channel,
      direction: 'outbound',
      occurredAt: occurredAt.toISOString(),
      status: 'planned',
      durationInMinutes: 60,
      textFlagged: false,
      textToRedact: false,
      toRedact: false,
      organizationIds: [],
      attachmentCount: 0,
      contactToAttach: false,
      bookedByLink: false,
      createdByAnAI: false,
      _links: self(`/api/exchanges/${id}`),
    },
    interlocutor: { kind: 'person', id: `contact-${id}`, name: 'Ada Lovelace', presence: 'present' },
  }
}

const myAnswers: Record<string, unknown> = {
  '/api/me/sign-in': { loginEmail: 'ada@babbage.test' },
  '/api/me': {
    name: { firstName: 'Ada', lastName: 'Lovelace' },
    contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
    organization: {
      legalIdentity: { corporateName: 'Babbage & Co' },
      address: { street: null, postalCode: '67000', city: 'Strasbourg', country: 'FR' },
    },
    twoFactorRequired: false,
    _links: self('/api/me'),
  },
  '/api/dashboard': {
    organizationName: 'Babbage & Co',
    markers: [],
    stats: {
      activeOrganizations: 66,
      locatedOrganizations: 49,
      unlocatedOrganizations: 17,
      leadingRegions: [],
      otherLocatedOrganizations: 49,
      contacts: 97,
      exchanges: 34,
      exchangesThisMonth: 26,
      exchangesByMonth: [],
      opportunities: NO_OPPORTUNITY_FIGURES,
    },
  },
  '/api/me/day': {
    today: [
      planned('meeting-at-11', 'meeting', new Date(2026, 10, 13, 11, 0)),
      planned('visio-at-13', 'videoCall', new Date(2026, 10, 13, 13, 0)),
    ],
    next: [],
    upcoming: 2,
    _links: self('/api/me/day'),
  },
  '/api/me/exchanges-to-process': {
    items: [],
    toDos: [],
    contactsToAttach: [],
    toFollowUp: 0,
    sleepingOpportunities: 0,
    _links: self('/api/me/exchanges-to-process'),
  },
  '/api/me/organizations-to-follow-up': {
    quietForDays: 14,
    items: [],
    _links: self('/api/me/organizations-to-follow-up'),
  },
  '/api/me/sleeping-opportunities': {
    asleepAfterDays: 14,
    items: [],
    _links: self('/api/me/sleeping-opportunities'),
  },
}

/** Kiabi, whose call planned yesterday at 14:00 was never logged, then Safran, quiet for 17 days. */
const TWO_ORGANIZATIONS_TO_FOLLOW_UP = {
  quietForDays: 14,
  items: [
    {
      id: 'kiabi',
      name: 'Kiabi SAS',
      reason: 'missedCall',
      quietDays: null,
      lastExchange: null,
      missedCallAt: new Date(2026, 10, 12, 14, 0).toISOString(),
      _links: { organization: { href: '/api/organizations/kiabi', method: 'GET' } },
    },
    {
      id: 'safran',
      name: 'Safran SA',
      reason: 'quiet',
      quietDays: 17,
      lastExchange: { at: new Date(2026, 9, 27, 9, 0).toISOString(), channel: 'call' },
      missedCallAt: null,
      _links: { organization: { href: '/api/organizations/safran', method: 'GET' } },
    },
  ],
  _links: self('/api/me/organizations-to-follow-up'),
}

const ENDED = planned('ended-meeting', 'meeting', new Date(2026, 10, 12, 14, 30))

/** A meeting whose end has passed, still to process, which I may mark done, missed or move. */
const AN_ENDED_MEETING_TO_PROCESS = {
  items: [
    {
      ...ENDED,
      exchange: {
        ...ENDED.exchange,
        _links: {
          ...self(`/api/exchanges/${ENDED.exchange.id}`),
          move: { href: `/api/exchanges/${ENDED.exchange.id}/moment`, method: 'PATCH' },
          markDone: { href: `/api/exchanges/${ENDED.exchange.id}/done`, method: 'POST' },
          markMissed: { href: `/api/exchanges/${ENDED.exchange.id}/missed`, method: 'POST' },
        },
      },
    },
  ],
  toDos: [],
  contactsToAttach: [],
  toFollowUp: 0,
  sleepingOpportunities: 0,
  _links: self('/api/me/exchanges-to-process'),
}

/** The API serves my account, my dashboard, my day and nothing to process, then the given reads. It serves nothing else. */
function theApiAnswersMyDay(otherAnswers: Record<string, unknown> = {}) {
  const answers = { ...myAnswers, ...otherAnswers }
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    return pathname in answers ? json(answers[pathname]) : notFound()
  })
}

/** My one organization: with none, the organizations' page shows its empty state instead of its views. */
const MY_ORGANIZATION = {
  '/api/organizations': {
    items: [
      {
        id: '0190a1c0-0000-7000-8000-000000000001',
        name: 'Safran SA',
        location: { latitude: 48.85, longitude: 2.35 },
        possibleDuplicates: [],
        tags: { own: [], automatic: [] },
      },
    ],
    _links: self('/api/organizations'),
  },
}

/** Whether the page shows the first element before the second. */
const comesBefore = (first: Node, second: Node) =>
  (first.compareDocumentPosition(second) & Node.DOCUMENT_POSITION_FOLLOWING) !== 0

beforeEach(() => {
  vi.setSystemTime(NOW)
})

describe('« Aujourd’hui »', () => {
  it('shows today’s agenda beside what I have to process', async () => {
    theApiAnswersMyDay()
    await renderTheSpaAt('/')

    const agenda = (await screen.findByRole('heading', { name: 'Aujourd’hui ven. 13 nov.' })).closest(
      '[data-slot="card"]',
    ) as HTMLElement
    const toProcess = screen.getByText('À traiter').closest('[data-slot="card"]') as HTMLElement
    expect(comesBefore(toProcess, agenda)).toBe(true)
    expect(
      within(agenda).getByRole('button', { name: /^11h00, Rendez-vous avec Ada Lovelace/ }),
    ).toBeInTheDocument()
    expect(
      within(agenda).getByRole('button', { name: /^13h00, Visio avec Ada Lovelace/ }),
    ).toBeInTheDocument()
    expect(within(agenda).getByLabelText('Maintenant')).toBeInTheDocument()
  })

  it('lays « À traiter », my day’s agenda, « À relancer », « Opportunités qui dorment », the sales climate and « Terrain » out on one grid, in that order', async () => {
    theApiAnswersMyDay()
    await renderTheSpaAt('/')

    const agenda = (await screen.findByRole('heading', { name: 'Aujourd’hui ven. 13 nov.' })).closest(
      '[data-slot="card"]',
    ) as HTMLElement
    const blocks = [
      screen.getByText('À traiter').closest('[data-slot="card"]') as HTMLElement,
      agenda,
      await screen.findByRole('region', { name: 'À relancer' }),
      await screen.findByRole('region', { name: 'Opportunités qui dorment' }),
      screen.getByRole('region', { name: 'Climat de vente' }),
      screen.getByRole('region', { name: 'Terrain' }),
    ]
    const grid = screen.getByTestId('today-grid')
    expect(blocks.map((block) => grid.contains(block))).toEqual([true, true, true, true, true, true])
    expect(blocks.every((block, index) => index === 0 || comesBefore(blocks[index - 1] as Node, block))).toBe(
      true,
    )
  })

  it('shows what my opportunities teach below « Terrain », as Reporting counts it', async () => {
    theApiAnswersMyDay({
      '/api/dashboard': {
        organizationName: 'Babbage & Co',
        markers: [],
        stats: {
          activeOrganizations: 66,
          locatedOrganizations: 49,
          unlocatedOrganizations: 17,
          leadingRegions: [],
          otherLocatedOrganizations: 49,
          contacts: 97,
          exchanges: 34,
          exchangesThisMonth: 26,
          exchangesByMonth: [],
          opportunities: { ...NO_OPPORTUNITY_FIGURES, won: 2, lost: 3, conversionRate: 40 },
        },
      },
    })
    await renderTheSpaAt('/')

    const opportunities = await screen.findByRole('region', { name: 'Opportunités' })
    expect(opportunities).toHaveTextContent('taux de transformation, sur 2 gagnées et 3 perdues')
    expect(screen.getByTestId('today-grid')).toContainElement(opportunities)
    expect(comesBefore(screen.getByRole('region', { name: 'Terrain' }), opportunities)).toBe(true)
  })

  it('shows « À relancer », a missed call first, then an organization left quiet, each leading to its page', async () => {
    theApiAnswersMyDay({ '/api/me/organizations-to-follow-up': TWO_ORGANIZATIONS_TO_FOLLOW_UP })
    await renderTheSpaAt('/')

    const toFollowUp = await screen.findByRole('region', { name: 'À relancer' })
    const lines = await within(toFollowUp).findAllByRole('listitem')
    expect(lines.map((line) => line.textContent)).toEqual([
      'Kiabi SASAppel manqué du jeu. 12 nov. · 14h00',
      'Safran SASilencieuse depuis 17 jours',
    ])
    expect(within(toFollowUp).getByRole('link', { name: 'Kiabi SAS' })).toHaveAttribute(
      'href',
      '/organizations/kiabi',
    )
    expect(within(toFollowUp).getByRole('link', { name: 'Safran SA' })).toHaveAttribute(
      'href',
      '/organizations/safran',
    )
    expect(within(toFollowUp).getByText('2')).toBeInTheDocument()
  })

  it('says that nobody is to follow up after 14 quiet days', async () => {
    theApiAnswersMyDay()
    await renderTheSpaAt('/')

    const toFollowUp = await screen.findByRole('region', { name: 'À relancer' })
    expect(
      await within(toFollowUp).findByText('Aucune organisation à relancer après 14 jours de silence.'),
    ).toBeInTheDocument()
  })

  it('writes my figures on one line at the foot of the page, the appointments to come last', async () => {
    theApiAnswersMyDay()
    await renderTheSpaAt('/')

    const figures = await screen.findByRole('list', { name: 'Mes chiffres' })
    await waitFor(() =>
      expect(
        within(figures)
          .getAllByRole('listitem')
          .map((figure) => figure.textContent),
      ).toEqual([
        '66 organisations actives',
        '97 contacts',
        '34 échanges tenus',
        '26 échanges ce mois-ci',
        '2 rendez-vous à venir',
      ]),
    )
    expect(comesBefore(screen.getByRole('region', { name: 'Terrain' }), figures)).toBe(true)
    expect(
      screen.getByRole('link', { name: `2 rendez-vous à venir${NO_BREAK_SPACE}: voir l’agenda` }),
    ).toHaveAttribute('href', '/calendar?view=agenda')
  })

  it('opens the organizations’ map from my active organizations, inviting me to search as its tab does', async () => {
    theApiAnswersMyDay(MY_ORGANIZATION)
    const router = await renderTheSpaAt('/')

    await userEvent.click(await screen.findByRole('link', { name: /^66 organisations actives/ }))

    expect(
      await screen.findByText('Cherchez une organisation pour la placer sur la carte.'),
    ).toBeInTheDocument()
    expect(screen.getByRole('tab', { name: 'Carte', selected: true })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/organizations')
    expect(router.state.location.search).toMatchObject({ view: 'map' })
  })

  it('shows the sales climate of my account’s region, then where my organizations stand', async () => {
    theApiAnswersMyDay()
    await renderTheSpaAt('/')

    const climate = await screen.findByRole('region', { name: 'Climat de vente' })
    expect(
      within(climate).getByText('8 semaines · fériés d’Alsace-Moselle et vacances scolaires de la zone B'),
    ).toBeInTheDocument()
    expect(within(climate).getByRole('listitem', { current: 'date' })).toHaveAccessibleName(
      'S46, 9 – 13 nov., 4 jours ouvrés, Pleine',
    )
    const terrain = screen.getByRole('region', { name: 'Terrain' })
    expect(within(terrain).getByText('49 sur 66 placées')).toBeInTheDocument()
    expect(within(terrain).getByRole('link', { name: 'Ouvrir la carte' })).toHaveAttribute(
      'href',
      '/organizations?view=map',
    )
  })

  it('keeps « À traiter » once everything is processed, where I note a to-do for someone I choose first', async () => {
    theApiAnswersMyDay()
    await renderTheSpaAt('/')

    const toProcess = (await screen.findByText('À traiter')).closest('[data-slot="card"]') as HTMLElement
    expect(within(toProcess).getByText('Tout est traité.')).toBeInTheDocument()
    await userEvent.click(within(toProcess).getByRole('button', { name: 'Ajouter une action' }))

    const noting = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    expect(
      within(noting).getByText('Avec un contact ou une organisation, à choisir d’abord.'),
    ).toBeInTheDocument()
  })

  it('closes the to-do dialog when I leave it, back on « À traiter »', async () => {
    theApiAnswersMyDay()
    await renderTheSpaAt('/')
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter une action' }))
    await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })

    await userEvent.keyboard('{Escape}')

    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: 'Nouvelle action à faire' })).not.toBeInTheDocument(),
    )
    expect(screen.getByRole('button', { name: 'Ajouter une action' })).toBeInTheDocument()
  })

  it('no longer shows my last organizations, nor reads them', async () => {
    theApiAnswersMyDay()
    const router = await renderTheSpaAt('/')

    expect(await screen.findByText('Tout est traité.')).toBeInTheDocument()
    expect(screen.queryByText('Dernières organisations')).not.toBeInTheDocument()
    const queryClient = router.options.context.queryClient as QueryClient
    expect(queryClient.getQueryState(organizationsQuery('').queryKey)).toBeUndefined()
  })

  it('offers to plan an exchange once no appointment is to come, with someone I choose first', async () => {
    theApiAnswersMyDay({ '/api/me/day': { today: [], next: [], upcoming: 0, _links: self('/api/me/day') } })
    await renderTheSpaAt('/')

    expect(await screen.findByText('Aucun rendez-vous à venir')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Planifier' }))

    const planning = await screen.findByRole('dialog', { name: 'Planifier un échange' })
    expect(
      within(planning).getByText('Avec un contact ou une organisation, à choisir d’abord.'),
    ).toBeInTheDocument()
  })

  it('opens the planning on P', async () => {
    theApiAnswersMyDay({ '/api/me/day': { today: [], next: [], upcoming: 0, _links: self('/api/me/day') } })
    await renderTheSpaAt('/')
    expect(await screen.findByRole('button', { name: 'Planifier' })).toHaveAttribute('aria-keyshortcuts', 'P')

    await userEvent.keyboard('p')

    expect(await screen.findByRole('dialog', { name: 'Planifier un échange' })).toBeInTheDocument()
  })

  it('shows P in « Planifier »’s tooltip, and not in the button, while the agenda’s keys act', async () => {
    theApiAnswersMyDay({ '/api/me/day': { today: [], next: [], upcoming: 0, _links: self('/api/me/day') } })
    await renderTheSpaAt('/')
    const plan = await screen.findByRole('button', { name: 'Planifier' })

    await userEvent.hover(plan)

    expect(plan).toHaveTextContent(/^Planifier$/)
    expect(await screen.findByRole('tooltip')).toHaveTextContent(/^PlanifierP$/)
  })

  it('marks the first line to process missed on M as the page opens, without a click', async () => {
    theApiAnswersMyDay({ '/api/me/exchanges-to-process': AN_ENDED_MEETING_TO_PROCESS })
    await renderTheSpaAt('/')
    const queue = await screen.findByRole('list', { name: 'À traiter' })

    await userEvent.keyboard('m')

    expect(within(queue).getByRole('listitem', { hidden: true })).toHaveAttribute('aria-hidden', 'true')
  })

  describe('after a gesture its toast can take back, once I open the organizations', () => {
    const ENDED_ID = ENDED.exchange.id
    /** The ended meeting, which I may also cancel. */
    const AN_ENDED_MEETING_I_MAY_CANCEL = {
      ...AN_ENDED_MEETING_TO_PROCESS,
      items: AN_ENDED_MEETING_TO_PROCESS.items.map((item) => ({
        ...item,
        exchange: {
          ...item.exchange,
          _links: {
            ...item.exchange._links,
            cancel: { href: `/api/exchanges/${ENDED_ID}/cancellation`, method: 'POST' },
          },
        },
      })),
    }

    const TO_DO_ID = '0190a1c0-0000-7000-8000-0000000070d0'
    /** A to-do due today, which I may erase. */
    const A_TO_DO_I_MAY_ERASE = {
      ...AN_ENDED_MEETING_TO_PROCESS,
      items: [],
      toDos: [
        {
          toDo: {
            id: TO_DO_ID,
            text: 'Envoyer le CV à Nicolas Bonnet',
            dueOn: '2026-11-13',
            dueAt: null,
            doneAt: null,
            heldBy: { name: { firstName: 'Ada', lastName: 'Lovelace' } },
            contact: null,
            _links: {
              ...self(`/api/to-dos/${TO_DO_ID}`),
              erase: { href: `/api/to-dos/${TO_DO_ID}`, method: 'DELETE' },
            },
          },
          daysOverdue: 0,
        },
      ],
    }

    const COMMANDS = ['POST', 'PATCH', 'PUT', 'DELETE']
    const methodOf = (input: RequestInfo | URL, init?: RequestInit) =>
      input instanceof Request ? input.method : (init?.method ?? 'GET')
    const pathOf = (input: RequestInfo | URL) =>
      new URL(input instanceof Request ? input.url : String(input)).pathname

    /** The commands the SPA sent, each by its method and its path. */
    const sent = () =>
      theApi.mock.calls
        .filter(([input, init]) => COMMANDS.includes(methodOf(input, init)))
        .map(([input, init]) => [methodOf(input, init), pathOf(input)])

    /** Lets time run, so that the toasts close while the member waits. */
    function letTimeRun() {
      vi.useFakeTimers({ shouldAdvanceTime: true })
      vi.setSystemTime(NOW)
      return userEvent.setup({ advanceTimers: (delay) => vi.advanceTimersByTime(delay) })
    }

    afterEach(() => {
      vi.useRealTimers()
    })

    /** The API serves my day with what I have to process and the organizations in reach, and takes every command. */
    async function openTodayWithTheOrganizationsInReach(toProcess: object) {
      const me = myAnswers['/api/me'] as { _links: object }
      theApiAnswersMyDay({
        '/api/me/exchanges-to-process': toProcess,
        '/api/me': { ...me, _links: { ...me._links, organizations: self('/api/organizations').self } },
        ...MY_ORGANIZATION,
      })
      const reads = theApi.getMockImplementation()
      theApi.mockClear()
      theApi.mockImplementation(async (input, init) =>
        COMMANDS.includes(methodOf(input, init))
          ? new Response(null, { status: 204 })
          : (reads?.(input, init) ?? notFound()),
      )
      await renderTheSpaAt('/')
      await screen.findByRole('list', { name: 'À traiter' })
    }

    async function openTheOrganizations(user: ReturnType<typeof userEvent.setup>) {
      const navigation = screen.getByRole('navigation', { name: 'Navigation principale' })
      await user.click(within(navigation).getByRole('link', { name: 'Organisations' }))
      await screen.findByRole('tab', { name: 'Carte' })
    }

    const theToastOf = (told: HTMLElement) => told.closest('[data-sonner-toast]') as HTMLElement

    /**
     * Halfway through its delay, the toast is still there and still offers « Annuler »: sonner marks a closing toast
     * removed while it fades out. The gesture waits for it.
     */
    async function expectTheToastStillHalfway(told: HTMLElement) {
      await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS / 2))
      expect(theToastOf(told)).toHaveAttribute('data-removed', 'false')
      expect(within(theToastOf(told)).getByRole('button', { name: 'Annuler' })).toBeInTheDocument()
      expect(sent()).toEqual([])
    }

    /** Once its delay is over, the toast closes and the gesture goes, once. */
    async function expectTheGestureOnceTheToastCloses(command: string[]) {
      await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS / 2))
      await waitFor(() => expect(sent()).toEqual([command]))
    }

    it('keeps the toast of an exchange marked missed on M, then marks it missed once the toast closes', async () => {
      const user = letTimeRun()
      await openTodayWithTheOrganizationsInReach(AN_ENDED_MEETING_I_MAY_CANCEL)
      await user.keyboard('m')
      const told = await screen.findByText('Échange marqué manqué')

      await openTheOrganizations(user)

      await expectTheToastStillHalfway(told)
      await expectTheGestureOnceTheToastCloses(['POST', `/api/exchanges/${ENDED_ID}/missed`])
    })

    it('keeps the toast of an exchange cancelled on X, then cancels it once the toast closes', async () => {
      const user = letTimeRun()
      await openTodayWithTheOrganizationsInReach(AN_ENDED_MEETING_I_MAY_CANCEL)
      await user.keyboard('x')
      await user.click(await screen.findByRole('button', { name: 'Annuler l’échange' }))
      const told = await screen.findByText('Échange annulé')

      await openTheOrganizations(user)

      await expectTheToastStillHalfway(told)
      await expectTheGestureOnceTheToastCloses(['POST', `/api/exchanges/${ENDED_ID}/cancellation`])
    })

    it('keeps the toast of a to-do erased on Delete, then erases it once the toast closes', async () => {
      const user = letTimeRun()
      await openTodayWithTheOrganizationsInReach(A_TO_DO_I_MAY_ERASE)
      await user.keyboard('{Delete}')
      await screen.findByRole('dialog', { name: /^Supprimer «\sEnvoyer le CV à Nicolas Bonnet\s»\s\?$/ })
      await user.keyboard('{Enter}')
      const told = await screen.findByText('Action supprimée')

      await openTheOrganizations(user)

      await expectTheToastStillHalfway(told)
      await expectTheGestureOnceTheToastCloses(['DELETE', `/api/to-dos/${TO_DO_ID}`])
    })
  })

  describe('with something to process, and « Planifier » in my day’s agenda', () => {
    const theLineLeft = () =>
      within(screen.getByRole('list', { name: 'À traiter' })).getByRole('listitem', { hidden: true })
    const theAgenda = () =>
      screen.getByText('Aucun rendez-vous à venir').closest('[data-slot="card"]') as HTMLElement
    const theQueue = () =>
      screen.getByRole('list', { name: 'À traiter' }).closest('[data-slot="card"]') as HTMLElement

    const NOTHING_TO_COME = { today: [], next: [], upcoming: 0, _links: self('/api/me/day') }

    async function openToday() {
      theApiAnswersMyDay({
        '/api/me/exchanges-to-process': AN_ENDED_MEETING_TO_PROCESS,
        '/api/me/day': NOTHING_TO_COME,
      })
      await renderTheSpaAt('/')
      await screen.findByRole('button', { name: 'Planifier' })
      await screen.findByRole('list', { name: 'À traiter' })
    }

    it('gives the keys to « À traiter » as the page opens, and shows it active', async () => {
      await openToday()
      await userEvent.keyboard('p')

      expect(screen.queryByRole('dialog', { name: 'Planifier un échange' })).not.toBeInTheDocument()
      expect(theQueue()).toHaveAttribute('data-active')
      expect(theAgenda()).not.toHaveAttribute('data-active')
    })

    it('neither names nor shows P on « Planifier » while « À traiter »’s keys act', async () => {
      await openToday()
      const plan = screen.getByRole('button', { name: 'Planifier' })

      await userEvent.hover(plan)

      expect(plan).not.toHaveAttribute('aria-keyshortcuts')
      expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
    })

    it('gives the keys to my day’s agenda once I click in it, whose header recalls no key', async () => {
      await openToday()
      await userEvent.click(screen.getByText('Aucun rendez-vous à venir'))
      await userEvent.keyboard('m')

      expect(theLineLeft()).not.toHaveAttribute('aria-hidden')
      expect(theAgenda()).toHaveAttribute('data-active')
      expect(within(theAgenda()).queryByLabelText('Touches de la carte')).not.toBeInTheDocument()
      expect(within(theQueue()).queryByRole('list', { name: 'Touches de la carte' })).not.toBeInTheDocument()

      await userEvent.keyboard('p')
      expect(await screen.findByRole('dialog', { name: 'Planifier un échange' })).toBeInTheDocument()
    })

    it('gives the keys to « À traiter » even when it shows after my day’s agenda', async () => {
      let showWhatIsToProcess = () => {}
      const answers: Record<string, unknown> = { ...myAnswers, '/api/me/day': NOTHING_TO_COME }
      theApi.mockImplementation(async (input) => {
        const { pathname } = new URL(input instanceof Request ? input.url : String(input))
        if (pathname !== '/api/me/exchanges-to-process')
          return pathname in answers ? json(answers[pathname]) : notFound()
        await new Promise<void>((resolve) => {
          showWhatIsToProcess = resolve
        })
        return json(AN_ENDED_MEETING_TO_PROCESS)
      })
      await renderTheSpaAt('/')
      await screen.findByRole('button', { name: 'Planifier' })

      showWhatIsToProcess()
      await screen.findByRole('list', { name: 'À traiter' })
      await userEvent.keyboard('m')

      expect(theLineLeft()).toHaveAttribute('aria-hidden', 'true')
    })

    it('gives the keys back to « À traiter » once I click in it again', async () => {
      await openToday()
      await userEvent.click(screen.getByText('Aucun rendez-vous à venir'))
      await userEvent.click(within(theQueue()).getByText('À traiter'))
      await userEvent.keyboard('m')

      expect(theLineLeft()).toHaveAttribute('aria-hidden', 'true')
    })
  })

  describe('while a gesture’s toast can still take it back', () => {
    /** The API serves my day with the ended meeting to process, and my account with the link to « Aujourd’hui ». */
    async function openTodayWithTheMeetingToProcess() {
      const me = myAnswers['/api/me'] as { _links: object }
      theApiAnswersMyDay({
        '/api/me/exchanges-to-process': AN_ENDED_MEETING_TO_PROCESS,
        '/api/me': { ...me, _links: { ...me._links, dashboard: self('/').self } },
      })
      await renderTheSpaAt('/')
      await screen.findByRole('list', { name: 'À traiter' })
    }

    const theBadgeOfToday = () =>
      within(screen.getByRole('navigation', { name: 'Navigation principale' })).queryByText(
        '1 élément à traiter',
      )

    it('says « Rien à traiter » under the greeting at once when the only call is marked missed', async () => {
      await openTodayWithTheMeetingToProcess()
      expect(screen.getByText(/Une chose à traiter/)).toBeInTheDocument()

      await userEvent.click(screen.getByRole('button', { name: 'Manqué' }))

      expect(screen.getByText(/Rien à traiter/)).toBeInTheDocument()
    })

    it('drops the badge beside « Aujourd’hui » at once when the only call is marked missed', async () => {
      await openTodayWithTheMeetingToProcess()
      expect(theBadgeOfToday()).toBeInTheDocument()

      await userEvent.click(screen.getByRole('button', { name: 'Manqué' }))

      expect(theBadgeOfToday()).not.toBeInTheDocument()
    })

    it('counts the call again under the greeting and beside « Aujourd’hui » once its toast takes the gesture back', async () => {
      await openTodayWithTheMeetingToProcess()
      await userEvent.click(screen.getByRole('button', { name: 'Manqué' }))
      const told = await screen.findByText('Échange marqué manqué')

      await userEvent.click(
        within(told.closest('[data-sonner-toast]') as HTMLElement).getByRole('button', { name: 'Annuler' }),
      )

      expect(screen.getByText(/Une chose à traiter/)).toBeInTheDocument()
      expect(theBadgeOfToday()).toBeInTheDocument()
    })

    it('counts the other call alone once the missed one is sent and what is to process is read again without it', async () => {
      const meeting = AN_ENDED_MEETING_TO_PROCESS
        .items[0] as (typeof AN_ENDED_MEETING_TO_PROCESS.items)[number]
      const other = {
        ...meeting,
        exchange: {
          ...meeting.exchange,
          id: 'other-ended-meeting',
          occurredAt: new Date(2026, 10, 12, 16, 0).toISOString(),
          _links: self('/api/exchanges/other-ended-meeting'),
        },
      }
      const me = myAnswers['/api/me'] as { _links: object }
      const answers: Record<string, unknown> = {
        ...myAnswers,
        '/api/me': { ...me, _links: { ...me._links, dashboard: self('/').self } },
      }
      let sent = false
      theApi.mockImplementation(async (input) => {
        const request = input as Request
        const { pathname } = new URL(request.url)
        if (request.method === 'POST' && pathname === `/api/exchanges/${ENDED.exchange.id}/missed`) {
          sent = true
          return json({ ...ENDED.exchange, status: 'missed' })
        }
        if (pathname === '/api/me/exchanges-to-process')
          return json({ ...AN_ENDED_MEETING_TO_PROCESS, items: sent ? [other] : [meeting, other] })
        return pathname in answers ? json(answers[pathname]) : notFound()
      })
      vi.useFakeTimers({ shouldAdvanceTime: true })
      vi.setSystemTime(NOW)
      const user = userEvent.setup({ advanceTimers: (delay) => vi.advanceTimersByTime(delay) })
      await renderTheSpaAt('/')
      await screen.findByText(/2 choses à traiter/)

      await user.click(screen.getByRole('button', { name: 'Manqué' }))
      await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
      await waitFor(() => expect(sent).toBe(true))

      expect(await screen.findByText(/Une chose à traiter/)).toBeInTheDocument()
      expect(theBadgeOfToday()).toBeInTheDocument()
    })
  })

  it('leaves Ctrl P to the browser', async () => {
    theApiAnswersMyDay({ '/api/me/day': { today: [], next: [], upcoming: 0, _links: self('/api/me/day') } })
    await renderTheSpaAt('/')
    await screen.findByRole('button', { name: 'Planifier' })

    await userEvent.keyboard('{Control>}p{/Control}')

    expect(screen.queryByRole('dialog', { name: 'Planifier un échange' })).not.toBeInTheDocument()
  })
})
