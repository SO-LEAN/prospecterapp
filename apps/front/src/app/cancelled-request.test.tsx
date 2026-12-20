import type { QueryClient, QueryKey } from '@tanstack/react-query'
import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { BookingPage } from '@/features/booking/mutations'
import { myBookingPageQuery } from '@/features/booking/queries'
import { type Campaign, type CampaignList, campaignQuery, campaignsQuery } from '@/features/campaigns/queries'
import {
  type Contact,
  type ContactInList,
  contactQuery,
  contactSlicesQuery,
} from '@/features/contacts/queries'
import {
  type Organization,
  type OrganizationInList,
  organizationQuery,
  organizationSlicesQuery,
} from '@/features/organizations/queries'
import { remindersQuery } from '@/features/settings/queries'
import { queryKeys } from '@/shared/api/keys'
import type { components } from '@/shared/api/schema'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * A request the SPA cancels is not an outage. The shell reads my account, my reminders' settings and my booking page, as
 * their pages do. The shell's breadcrumb reads the card shown. When such a reader leaves while the request runs, as
 * StrictMode makes it do, TanStack Query cancels the request. A list's page that the member leaves cancels its read too.
 * The home page prefetches my day and the exchanges to process, which its cards read. A search the next one replaces is not an
 * outage either. A real outage still shows the network failure.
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

const me: Account = {
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const meRunningCampaigns: Account = {
  ...me,
  _links: {
    ...me._links,
    campaigns: { href: '/api/campaigns', method: 'GET' },
    prepare: { href: '/api/campaigns', method: 'POST' },
  },
}

const noCampaign: CampaignList = {
  items: [],
  messageVariables: [],
  _links: {
    self: { href: '/api/campaigns', method: 'GET' },
    prepare: { href: '/api/campaigns', method: 'POST' },
  },
}

const safran: OrganizationInList = {
  id: '0190a1c0-0000-7000-8000-00000000a000',
  name: 'Safran SA',
  possibleDuplicates: [],
  contacts: 0,
  contactsFound: [],
  tags: { own: [], automatic: [] },
}

const ada: ContactInList = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: '0190a1c0-0000-7000-8000-00000000b000',
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  title: 'x',
  jobTitle: null,
  contactDetails: { links: [] },
  masked: false,
  organizations: [],
  tags: { own: [], inherited: [], automatic: [], toAttach: false },
  _links: { self: { href: '/api/contacts/0190a1c0-0000-7000-8000-00000000b000', method: 'GET' } },
}

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a001'

const safransCard: Organization = {
  id: SAFRAN,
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
  _links: { self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' } },
}

const ADA = '0190a1c0-0000-7000-8000-00000000b001'

const adasCard: Contact = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: ADA,
  revision: 1,
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'x',
  contactDetails: { email: 'ada@acme.test', phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: { href: `/api/contacts/${ADA}`, method: 'GET' } },
}

const CAMPAIGN = '0190a1c0-0000-7000-8000-00000000ca01'

const relancePhpsCard: Campaign = {
  id: CAMPAIGN,
  name: 'Relance PHP',
  channel: 'linkedIn',
  tags: ['#PHP'],
  targetedTags: ['#PHP'],
  message: 'Bonjour {firstName}',
  subject: null,
  messageMode: 'asIs',
  status: 'draft',
  author: { name: { firstName: 'Alan', lastName: 'Turing' }, email: null },
  progress: { processed: 0, dismissed: 0 },
  targeted: 0,
  startedAt: null,
  stoppedAt: null,
  endedAt: null,
  dailyCap: 30,
  processedToday: 0,
  _links: { self: { href: `/api/campaigns/${CAMPAIGN}`, method: 'GET' } },
}

const myEmptyDashboard: components['schemas']['DashboardResource'] = {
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

/** What the shell reads around every page. */
const THE_SHELLS_READS: Record<string, unknown> = {
  '/api/me': me,
  '/api/me/connections': { connections: [], _links: {} },
  '/api/me/reminders': { enabled: false, minutesBefore: 10, _links: {} },
  '/api/me/day': { today: [], next: [], upcoming: 0, _links: {} },
  '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
  '/api/dashboard': myEmptyDashboard,
}

const THE_NETWORK_FAILURE = 'Impossible de joindre le serveur. Vérifiez votre connexion.'

/**
 * The API answers the shell's reads at once. It holds the reads of the given list until the test lets it answer them,
 * and rejects one with an `AbortError` once the SPA cancels it, as the browser's fetch does.
 */
function theApiHoldsTheReadsOf(list: string, slice: unknown, shellsReads = THE_SHELLS_READS) {
  const held: Array<() => void> = []
  let answering = false
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const path = new URL(request.url).pathname
    if (path !== list) {
      return Response.json(shellsReads[path] ?? { items: [], _links: {} })
    }
    if (answering) {
      return Response.json(slice)
    }
    return new Promise<Response>((resolve, reject) => {
      held.push(() => resolve(Response.json(slice)))
      request.signal.addEventListener('abort', () =>
        reject(new DOMException('The user aborted a request.', 'AbortError')),
      )
    })
  })
  return {
    asked: () => held.length,
    answers: () => {
      answering = true
      for (const answer of held) {
        answer()
      }
    },
  }
}

/** The browser's fetch once its request's signal aborts: it rejects with an `AbortError`. */
const anAnswerTheSpaCancels = (request: Request) =>
  new Promise<Response>((_resolve, reject) => {
    request.signal.addEventListener('abort', () =>
      reject(new DOMException('The user aborted a request.', 'AbortError')),
    )
  })

/** The API answers the shell's reads and the searches it is given. A search it finds nothing for waits for ever. */
function theApiAnswersTheSearches(searches: Record<string, OrganizationInList[]>) {
  const searched: string[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const url = new URL(request.url)
    if (url.pathname !== '/api/organizations') {
      return Response.json(THE_SHELLS_READS[url.pathname] ?? { items: [], _links: {} })
    }
    const q = url.searchParams.get('q') ?? ''
    searched.push(q)
    const found = searches[q]
    return found
      ? Response.json({ items: found, _links: { self: { href: '/api/organizations', method: 'GET' } } })
      : anAnswerTheSpaCancels(request)
  })
  return searched
}

/** The API answers the shell's reads, and the given list's reads fail as when the server cannot be reached. */
function theApiIsUnreachableFor(list: string) {
  theApi.mockImplementation(async (input) => {
    const path = new URL((input as Request).url).pathname
    if (path === list) {
      throw new TypeError('Failed to fetch')
    }
    return Response.json(THE_SHELLS_READS[path] ?? { items: [], _links: {} })
  })
}

/** The API answers the shell's reads, and the empty list to any other read. */
function theApiAnswersTheShellsReads() {
  theApi.mockImplementation(async (input) =>
    Response.json(THE_SHELLS_READS[new URL((input as Request).url).pathname] ?? { items: [], _links: {} }),
  )
}

const queryClientOf = (router: Awaited<ReturnType<typeof renderTheSpaAt>>) =>
  router.options.context.queryClient as QueryClient

/** The shell reads my booking page as the app opens. Forgetting it makes the page that also reads it ask again. */
const forgetWhatTheShellRead = (router: Awaited<ReturnType<typeof renderTheSpaAt>>, queryKey: QueryKey) =>
  queryClientOf(router).removeQueries({ queryKey, exact: true })

afterEach(() => theApi.mockReset())

describe('a request the SPA cancels while a page loads', () => {
  it('lets the organizations’ list load, with no network failure', async () => {
    const theApiFor = theApiHoldsTheReadsOf('/api/organizations', {
      items: [safran],
      _links: { self: { href: '/api/organizations', method: 'GET' } },
    })
    const router = await renderTheSpaAt('/contacts')

    void router.navigate({ to: '/organizations' })
    await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
    await queryClientOf(router).cancelQueries({ queryKey: organizationSlicesQuery('').queryKey })
    theApiFor.answers()

    expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
    expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
  })

  it('lets the contacts’ list load, with no network failure', async () => {
    const theApiFor = theApiHoldsTheReadsOf('/api/contacts', {
      items: [ada],
      _links: { self: { href: '/api/contacts', method: 'GET' } },
    })
    const router = await renderTheSpaAt('/campaigns')

    void router.navigate({ to: '/contacts' })
    await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
    await queryClientOf(router).cancelQueries({ queryKey: contactSlicesQuery('').queryKey })
    theApiFor.answers()

    expect(await screen.findByRole('link', { name: 'Ada Lovelace' })).toBeInTheDocument()
    expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
  })

  it.each([
    ['/campaigns', 'Campagnes'],
    ['/campaigns/new', 'Nouvelle campagne'],
  ] as const)(
    'lets %s load, which reads the campaigns’ list, with no network failure',
    async (path, title) => {
      const theApiFor = theApiHoldsTheReadsOf('/api/campaigns', noCampaign, {
        ...THE_SHELLS_READS,
        '/api/me': meRunningCampaigns,
      })
      const router = await renderTheSpaAt('/contacts')

      void router.navigate({ to: path })
      await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
      await queryClientOf(router).cancelQueries({ queryKey: campaignsQuery().queryKey })
      theApiFor.answers()

      expect(await screen.findByRole('heading', { name: title, level: 1 })).toBeInTheDocument()
      expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
    },
  )

  it('lets my reminders’ settings load, with no network failure', async () => {
    const theApiFor = theApiHoldsTheReadsOf('/api/me/reminders', {
      enabled: false,
      minutesBefore: 10,
      _links: {
        self: { href: '/api/me/reminders', method: 'GET' },
        changeMyReminders: { href: '/api/me/reminders', method: 'PATCH' },
      },
    })
    const router = await renderTheSpaAt('/contacts')

    void router.navigate({ to: '/settings/reminders' })
    await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
    await queryClientOf(router).cancelQueries({ queryKey: remindersQuery().queryKey })
    theApiFor.answers()

    expect(
      await screen.findByRole('switch', { name: 'Me rappeler mes échanges planifiés' }),
    ).not.toBeChecked()
    expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
  })

  it('lets my booking page’s settings load, with no network failure', async () => {
    const neverOpened: BookingPage = {
      open: false,
      windows: [],
      timeZone: null,
      inactivePeriods: [],
      channels: [],
      code: null,
      calendarConnected: true,
      suspended: false,
      slotMinutes: 15,
      _links: {
        self: { href: '/api/me/booking-page', method: 'GET' },
        setWindows: { href: '/api/me/booking-page/windows', method: 'PATCH' },
        addInactivePeriod: { href: '/api/me/booking-page/inactive-periods', method: 'POST' },
        offerChannels: { href: '/api/me/booking-page/channels', method: 'PATCH' },
        chooseSlotDuration: { href: '/api/me/booking-page/slot-duration', method: 'PATCH' },
        open: { href: '/api/me/booking-page/opening', method: 'POST' },
      },
    }
    theApiAnswersTheShellsReads()
    const router = await renderTheSpaAt('/contacts')
    const theApiFor = theApiHoldsTheReadsOf('/api/me/booking-page', neverOpened)
    forgetWhatTheShellRead(router, myBookingPageQuery().queryKey)

    void router.navigate({ to: '/settings/booking' })
    await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
    await queryClientOf(router).cancelQueries({ queryKey: myBookingPageQuery().queryKey })
    theApiFor.answers()

    expect(
      await screen.findByRole('switch', { name: 'Lien de prise de rendez-vous coupé' }),
    ).not.toBeChecked()
    expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
  })
})

/**
 * The breadcrumb reads a card's name through the card's own query. It leaves while the card's read runs, as StrictMode
 * makes it do, and TanStack Query cancels that read.
 */
describe('a card’s read that the breadcrumb leaves while the card loads', () => {
  it('lets an organization’s card load, with no network failure', async () => {
    const theApiFor = theApiHoldsTheReadsOf(`/api/organizations/${SAFRAN}`, safransCard)
    const router = await renderTheSpaAt('/contacts')

    void router.navigate({ to: '/organizations/$organizationId', params: { organizationId: SAFRAN } })
    await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
    await queryClientOf(router).cancelQueries({ queryKey: organizationQuery(SAFRAN).queryKey })
    theApiFor.answers()

    expect(await screen.findByRole('heading', { name: 'Safran SA', level: 1 })).toBeInTheDocument()
    expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
  })

  it('lets a contact’s card load, with no network failure', async () => {
    const theApiFor = theApiHoldsTheReadsOf(`/api/contacts/${ADA}`, adasCard)
    const router = await renderTheSpaAt('/organizations')

    void router.navigate({ to: '/contacts/$contactId', params: { contactId: ADA } })
    await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
    await queryClientOf(router).cancelQueries({ queryKey: contactQuery(ADA).queryKey })
    theApiFor.answers()

    expect(await screen.findByRole('heading', { name: 'Ada Lovelace', level: 1 })).toBeInTheDocument()
    expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
  })

  it('lets a campaign’s card load, with no network failure', async () => {
    const theApiFor = theApiHoldsTheReadsOf(`/api/campaigns/${CAMPAIGN}`, relancePhpsCard, {
      ...THE_SHELLS_READS,
      '/api/me': meRunningCampaigns,
      '/api/campaigns': noCampaign,
    })
    const router = await renderTheSpaAt('/contacts')

    void router.navigate({ to: '/campaigns/$campaignId', params: { campaignId: CAMPAIGN } })
    await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
    await queryClientOf(router).cancelQueries({ queryKey: campaignQuery(CAMPAIGN).queryKey })
    theApiFor.answers()

    expect(await screen.findByRole('heading', { name: 'Relance PHP', level: 1 })).toBeInTheDocument()
    expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
  })
})

describe('a read the SPA cancels while the home page loads', () => {
  it.each([
    [
      'my day',
      '/api/me/day',
      queryKeys.myDay,
      THE_SHELLS_READS['/api/me/day'],
      () => screen.findByRole('heading', { name: /^Aujourd’hui/, level: 2 }),
    ],
    [
      'the exchanges to process',
      '/api/me/exchanges-to-process',
      queryKeys.exchangesToProcess,
      THE_SHELLS_READS['/api/me/exchanges-to-process'],
      () => screen.findByText(/Rien à traiter/),
    ],
  ] as const)(
    'shows what the home page reads once it cancels %s, with no network failure',
    async (_read, path, queryKey, answer, whatItShows) => {
      const theApiFor = theApiHoldsTheReadsOf(path, answer)
      const router = await renderTheSpaAt('/contacts')

      void router.navigate({ to: '/' })
      await waitFor(() => expect(theApiFor.asked()).toBeGreaterThan(0))
      await queryClientOf(router).cancelQueries({ queryKey })
      theApiFor.answers()

      expect(await whatItShows()).toBeInTheDocument()
      expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
    },
  )
})

describe('a search the next one replaces', () => {
  it('shows the last search only, and no network failure', async () => {
    const searched = theApiAnswersTheSearches({
      '': [{ ...safran, id: '0190a1c0-0000-7000-8000-00000000c000', name: 'Babbage & Co' }],
      safran: [safran],
    })
    await renderTheSpaAt('/organizations')
    const searchBox = await screen.findByRole('searchbox', { name: 'Rechercher par nom ou e-mail…' })

    await userEvent.type(searchBox, 'saf')
    await waitFor(() => expect(searched).toContain('saf'))
    await userEvent.type(searchBox, 'ran')

    expect(await screen.findByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
    expect(
      within(screen.getByRole('main')).queryByRole('link', { name: 'Babbage & Co' }),
    ).not.toBeInTheDocument()
    expect(screen.queryByText(THE_NETWORK_FAILURE)).not.toBeInTheDocument()
  })
})

describe('a real outage while a list loads', () => {
  it('says the server cannot be reached, and offers to retry', async () => {
    theApiIsUnreachableFor('/api/organizations')
    const router = await renderTheSpaAt('/contacts')

    void router.navigate({ to: '/organizations' })

    expect(await screen.findByText(THE_NETWORK_FAILURE)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Réessayer' })).toBeInTheDocument()
  })
})

describe('a real outage while the home page loads', () => {
  it('says the server cannot be reached, and offers to retry', async () => {
    theApiAnswersTheShellsReads()
    const router = await renderTheSpaAt('/contacts')
    theApiIsUnreachableFor('/api/dashboard')

    void router.navigate({ to: '/' })

    expect(await screen.findByText(THE_NETWORK_FAILURE)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Réessayer' })).toBeInTheDocument()
  })
})
