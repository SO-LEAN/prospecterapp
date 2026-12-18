import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import {
  type Exchange,
  type OrganizationTimeline,
  organizationTimelineQuery,
  organizationUpcomingQuery,
  type Timeline,
  timelineQuery,
  upcomingQuery,
} from '../queries'
import { ExchangesAtAGlance, OrganizationExchangesAtAGlance } from './exchanges-at-a-glance'

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'
const timelineLink = { href: `/api/contacts/${NICOLAS}/exchanges`, method: 'GET' }
const upcomingLink = { href: `/api/contacts/${NICOLAS}/upcoming-exchanges`, method: 'GET' }

const anExchange = (id: string, exchange: Partial<Exchange>): Exchange => ({
  id,
  channel: 'call',
  direction: 'outbound',
  canceller: null,
  occurredAt: '2026-11-16T14:00:00+00:00',
  status: 'done',
  durationInMinutes: null,
  text: null,
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [],
  attachmentCount: 0,
  contactToAttach: false,
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self: { href: `/api/exchanges/${id}`, method: 'GET' } },
  ...exchange,
})

const aMeetingOnSunday = anExchange('0190a1c0-0000-7000-8000-000000000020', {
  channel: 'meeting',
  occurredAt: '2026-11-29T17:45:00+00:00',
  status: 'planned',
  durationInMinutes: 60,
})

const noteLink = { href: `/api/contacts/${NICOLAS}/exchanges`, method: 'POST' }

/** The past exchanges, in a timeline that offers to note one. */
const thePast = (...items: Exchange[]): Timeline => ({
  items,
  _links: { self: timelineLink, noteExchange: noteLink },
})
const toCome = (...items: Exchange[]): Timeline => ({ items, _links: { self: upcomingLink } })

async function renderAtAGlance(past: Timeline, upcoming: Timeline) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  mySalesCalendarIs(queryClient)
  queryClient.setQueryData(timelineQuery(NICOLAS).queryKey, { pages: [past], pageParams: [undefined] })
  queryClient.setQueryData(upcomingQuery(NICOLAS).queryKey, { pages: [upcoming], pageParams: [undefined] })
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <TooltipProvider>
        <ExchangesAtAGlance contactId={NICOLAS} name="Nicolas Bonnet" />
      </TooltipProvider>
    </QueryClientProvider>,
  )
}

/** A request to the API that stays pending, as a slow answer does. */
function theApiNeverAnswers() {
  vi.stubGlobal(
    'fetch',
    vi.fn<typeof globalThis.fetch>(() => new Promise(() => {})),
  )
}

afterEach(() => vi.unstubAllGlobals())

describe("a contact's exchanges at a glance", () => {
  it('shows the next exchange planned with them, at its moment', async () => {
    await renderAtAGlance(thePast(), toCome(aMeetingOnSunday))

    const next = await screen.findByRole('region', { name: 'Prochain échange' })
    expect(within(next).getByRole('time')).toHaveTextContent('dim. 29 nov. 17h45 à 18h45')
    expect(within(next).getByText('Rendez-vous')).toBeInTheDocument()
    expect(screen.queryByText('Aucun échange n’est encore noté.')).not.toBeInTheDocument()
  })

  it('shows only the soonest of the exchanges planned with them', async () => {
    const aCallOnMonday = anExchange('0190a1c0-0000-7000-8000-000000000021', {
      occurredAt: '2026-11-30T10:00:00+00:00',
      status: 'planned',
    })

    await renderAtAGlance(thePast(), toCome(aMeetingOnSunday, aCallOnMonday))

    const next = await screen.findByRole('region', { name: 'Prochain échange' })
    expect(
      within(next)
        .getAllByRole('time')
        .map((moment) => moment.textContent),
    ).toEqual(['dim. 29 nov. 17h45 à 18h45'])
  })

  it('shows their last three exchanges, the most recent first, at their moments', async () => {
    const exchangeOn = (id: string, occurredAt: string) =>
      anExchange(`0190a1c0-0000-7000-8000-00000000003${id}`, { occurredAt })

    await renderAtAGlance(
      thePast(
        exchangeOn('1', '2026-11-16T14:00:00+00:00'),
        exchangeOn('2', '2026-11-10T14:21:00+00:00'),
        exchangeOn('3', '2026-10-02T09:00:00+00:00'),
        exchangeOn('4', '2026-09-01T09:00:00+00:00'),
      ),
      toCome(),
    )

    const last = await screen.findByRole('region', { name: 'Derniers échanges' })
    expect(
      within(last)
        .getAllByRole('time')
        .map((moment) => moment.textContent),
    ).toEqual(['lun. 16 nov. 14h00', 'mar. 10 nov. 14h21', 'ven. 2 oct. 9h00'])
    expect(screen.queryByRole('region', { name: 'Prochain échange' })).not.toBeInTheDocument()
  })

  it('shows their last exchanges at a glance, each text behind its icon', async () => {
    const said = 'Besoin d’un renfort TypeScript en janvier.'

    await renderAtAGlance(
      thePast(anExchange('0190a1c0-0000-7000-8000-000000000031', { text: said })),
      toCome(),
    )

    const last = await screen.findByRole('region', { name: 'Derniers échanges' })
    expect(within(last).getByRole('button', { name: 'Texte de l’échange' })).toBeInTheDocument()
    expect(screen.queryByText(said)).not.toBeInTheDocument()
  })

  it('says that no exchange is noted yet, and offers to note one with them', async () => {
    await renderAtAGlance(thePast(), toCome())

    expect(await screen.findByText('Aucun échange n’est encore noté.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Noter un échange' }))
    const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })
    expect(dialog).toHaveAccessibleDescription('Un appel, un message ou un rendez-vous avec Nicolas Bonnet.')
  })

  it('says nothing while their upcoming exchanges are still read', async () => {
    const queryClient = new QueryClient()
    mySalesCalendarIs(queryClient)
    queryClient.setQueryData(timelineQuery(NICOLAS).queryKey, { pages: [thePast()], pageParams: [undefined] })
    theApiNeverAnswers()
    await renderInARouter(
      <QueryClientProvider client={queryClient}>
        <ExchangesAtAGlance contactId={NICOLAS} name="Nicolas Bonnet" />
      </QueryClientProvider>,
    )

    expect(screen.queryByText('Aucun échange n’est encore noté.')).not.toBeInTheDocument()
  })

  it('closes the exchange to note once it is cancelled', async () => {
    await renderAtAGlance(thePast(), toCome())
    await userEvent.click(await screen.findByRole('button', { name: 'Noter un échange' }))
    const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })

    await userEvent.click(within(dialog).getByRole('button', { name: 'Annuler' }))

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
  })

  it('offers no exchange to note when their timeline does not offer it', async () => {
    await renderAtAGlance({ ...thePast(), _links: { self: timelineLink } }, toCome())

    expect(await screen.findByText('Aucun échange n’est encore noté.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Noter un échange' })).not.toBeInTheDocument()
  })
})

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a000'

const aCallNobodyHandled = anExchange('0190a1c0-0000-7000-8000-000000000041', {
  occurredAt: '2026-11-17T10:00:00+00:00',
  status: 'planned',
  durationInMinutes: 30,
})
const organizationTimelineLink = { href: `/api/organizations/${SAFRAN}/exchanges`, method: 'GET' }

/** An organization's exchanges, each with Nicolas Bonnet, in a timeline that offers to note one. */
const itsPast = (...exchanges: Exchange[]): OrganizationTimeline => ({
  items: exchanges.map(withNicolas),
  toRedact: 0,
  _links: {
    self: organizationTimelineLink,
    noteExchange: { href: `/api/organizations/${SAFRAN}/exchanges`, method: 'POST' },
  },
})
const itsFuture = (...exchanges: Exchange[]): OrganizationTimeline => ({
  items: exchanges.map(withNicolas),
  toRedact: 0,
  _links: { self: { href: `/api/organizations/${SAFRAN}/upcoming-exchanges`, method: 'GET' } },
})
const withNicolas = (exchange: Exchange) => ({
  exchange,
  interlocutor: {
    kind: 'person' as const,
    id: NICOLAS,
    name: 'Nicolas Bonnet',
    presence: 'present' as const,
  },
})

async function renderItsExchangesAtAGlance(past: OrganizationTimeline, upcoming: OrganizationTimeline) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  mySalesCalendarIs(queryClient)
  queryClient.setQueryData(organizationTimelineQuery(SAFRAN).queryKey, {
    pages: [past],
    pageParams: [undefined],
  })
  queryClient.setQueryData(organizationUpcomingQuery(SAFRAN).queryKey, {
    pages: [upcoming],
    pageParams: [undefined],
  })
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <OrganizationExchangesAtAGlance organizationId={SAFRAN} name="Safran SA" />
    </QueryClientProvider>,
  )
}

describe("an organization's exchanges at a glance", () => {
  it('shows the next exchange planned with it, at its moment, with whom', async () => {
    await renderItsExchangesAtAGlance(itsPast(), itsFuture(aMeetingOnSunday))

    const next = await screen.findByRole('region', { name: 'Prochain échange' })
    expect(within(next).getByRole('time')).toHaveTextContent('dim. 29 nov. 17h45 à 18h45')
    expect(next).toHaveTextContent('Nicolas Bonnet')
  })

  it('shows its last three exchanges, the most recent first', async () => {
    const exchangeOn = (id: string, occurredAt: string) =>
      anExchange(`0190a1c0-0000-7000-8000-00000000003${id}`, { occurredAt })

    await renderItsExchangesAtAGlance(
      itsPast(
        exchangeOn('1', '2026-11-16T14:00:00+00:00'),
        exchangeOn('2', '2026-11-10T14:21:00+00:00'),
        exchangeOn('3', '2026-10-02T09:00:00+00:00'),
        exchangeOn('4', '2026-09-01T09:00:00+00:00'),
      ),
      itsFuture(),
    )

    const last = await screen.findByRole('region', { name: 'Derniers échanges' })
    expect(
      within(last)
        .getAllByRole('time')
        .map((moment) => moment.textContent),
    ).toEqual(['lun. 16 nov. 14h00', 'mar. 10 nov. 14h21', 'ven. 2 oct. 9h00'])
  })

  it('shows a past planned call that nobody handled apart from its last exchanges', async () => {
    const aCallDone = anExchange('0190a1c0-0000-7000-8000-000000000042', {
      occurredAt: '2026-11-16T14:00:00+00:00',
    })

    await renderItsExchangesAtAGlance(itsPast(aCallNobodyHandled, aCallDone), itsFuture())

    const toHandle = await screen.findByRole('region', { name: 'À traiter' })
    expect(
      within(toHandle)
        .getAllByRole('time')
        .map((moment) => moment.textContent),
    ).toEqual(['mar. 17 nov. 10h00 à 10h30'])
    const last = screen.getByRole('region', { name: 'Derniers échanges' })
    expect(
      within(last)
        .getAllByRole('time')
        .map((moment) => moment.textContent),
    ).toEqual(['lun. 16 nov. 14h00'])
  })

  it('still shows its last three exchanges beside a call nobody handled', async () => {
    const exchangeOn = (id: string, occurredAt: string) =>
      anExchange(`0190a1c0-0000-7000-8000-00000000003${id}`, { occurredAt })

    await renderItsExchangesAtAGlance(
      itsPast(
        aCallNobodyHandled,
        exchangeOn('1', '2026-11-16T14:00:00+00:00'),
        exchangeOn('2', '2026-11-10T14:21:00+00:00'),
        exchangeOn('3', '2026-10-02T09:00:00+00:00'),
      ),
      itsFuture(),
    )

    const last = await screen.findByRole('region', { name: 'Derniers échanges' })
    expect(
      within(last)
        .getAllByRole('time')
        .map((moment) => moment.textContent),
    ).toEqual(['lun. 16 nov. 14h00', 'mar. 10 nov. 14h21', 'ven. 2 oct. 9h00'])
  })

  it('shows a call nobody handled, even without any other exchange', async () => {
    await renderItsExchangesAtAGlance(itsPast(aCallNobodyHandled), itsFuture())

    expect(await screen.findByRole('region', { name: 'À traiter' })).toHaveTextContent('Nicolas Bonnet')
    expect(screen.queryByText('Aucun échange n’est encore noté.')).not.toBeInTheDocument()
    expect(screen.queryByRole('region', { name: 'Derniers échanges' })).not.toBeInTheDocument()
  })

  it('says that no exchange is noted yet, and offers to note one with it', async () => {
    await renderItsExchangesAtAGlance(itsPast(), itsFuture())

    expect(await screen.findByText('Aucun échange n’est encore noté.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Noter un échange' }))
    const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })
    expect(dialog).toHaveAccessibleDescription('Un appel, un message ou un rendez-vous avec Safran SA.')
  })

  it('notes the exchange with the organization itself, as its timeline offers', async () => {
    await renderItsExchangesAtAGlance(itsPast(), itsFuture())

    await userEvent.click(await screen.findByRole('button', { name: 'Noter un échange' }))

    const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })
    expect(await within(dialog).findByRole('button', { name: /Enregistrer/ })).toBeInTheDocument()
  })

  it('offers no exchange to note when its timeline does not offer it', async () => {
    await renderItsExchangesAtAGlance(
      { ...itsPast(), _links: { self: organizationTimelineLink } },
      itsFuture(),
    )

    expect(await screen.findByText('Aucun échange n’est encore noté.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Noter un échange' })).not.toBeInTheDocument()
  })
})
