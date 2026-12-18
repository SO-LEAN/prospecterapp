import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { type OrganizationOfContact, organizationsOfContactQuery } from '@/features/contacts/queries'
import { ON_THE_RULE } from '@/shared/ui/feed-section'
import { mySalesCalendarIs, THE_SALES_CALENDAR_IN_PARIS, withMySalesCalendar } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { scrollingTheListsByHand, theEndIsInView } from '@/test/the-end-of-a-list'
import {
  type Exchange,
  type ExchangeDetail,
  exchangeQuery,
  type Timeline,
  timelineQuery,
  upcomingQuery,
} from '../queries'
import { ContactActivityFeed } from './contact-activity-feed'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

afterEach(() => theApi.mockReset())

scrollingTheListsByHand()

const ADA = '0190a1c0-0000-7000-8000-000000000001'
const timelineLink = { href: `/api/contacts/${ADA}/exchanges`, method: 'GET' }
const noteLink = { href: `/api/contacts/${ADA}/exchanges`, method: 'POST' }
const planLink = { href: `/api/contacts/${ADA}/upcoming-exchanges`, method: 'POST' }

const EXCHANGE = '0190a1c0-0000-7000-8000-000000000010'
const CAMPAIGN = '0190a1c0-0000-7000-8000-00000000ca00'

const anExchange = (exchange: Partial<Exchange>): Exchange => ({
  id: EXCHANGE,
  channel: 'sms',
  direction: 'inbound',
  canceller: null,
  occurredAt: '2026-10-15T12:30:00+00:00',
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
  _links: { self: { href: `/api/exchanges/${exchange.id ?? EXCHANGE}`, method: 'GET' } },
  ...exchange,
})

/** The exchange's detail, as Ada Lovelace's exchange that Michel logged. */
const theDetailOf = (exchange: Exchange): ExchangeDetail => ({
  ...exchange,
  revision: 1,
  interlocutor: { kind: 'person', id: ADA, name: 'Ada Lovelace', presence: 'present' },
  linkAwaited: false,
  noted: {
    at: '2026-10-15T12:35:00+00:00',
    by: { name: { firstName: 'Michel' }, email: 'michel@solean-it.io' },
  },
  corrected: null,
  redacted: null,
  attachments: [],
  hiddenAttachments: 0,
  opportunities: [],
  _links: { ...exchange._links, interlocutor: timelineLink },
})

const AMADEUS = '0190a1c0-0000-7000-8000-00000000a001'
const ACME = '0190a1c0-0000-7000-8000-00000000a002'
const anOrganization = (id: string, name: string): OrganizationOfContact => ({
  id,
  name,
  _links: { self: { href: `/api/organizations/${id}`, method: 'GET' } },
})

const upcomingLink = { href: `/api/contacts/${ADA}/upcoming-exchanges`, method: 'GET' }
const nothingToCome: Timeline = { items: [], _links: { self: upcomingLink } }

/** What the feed shows besides the past, and what the page passes in. */
type Besides = {
  detail?: ExchangeDetail
  upcoming?: Timeline
  mayCatchUpGmail?: boolean
  organizations?: OrganizationOfContact[]
  toDos?: ReactNode
  /** The page is still reading what it passes in. */
  stillReading?: boolean
}

async function renderTheSection(
  timeline: Timeline,
  {
    detail,
    upcoming = nothingToCome,
    mayCatchUpGmail = false,
    organizations = [],
    toDos,
    stillReading,
  }: Besides = {},
) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  mySalesCalendarIs(queryClient)
  queryClient.setQueryData(timelineQuery(ADA).queryKey, { pages: [timeline], pageParams: [undefined] })
  queryClient.setQueryData(upcomingQuery(ADA).queryKey, { pages: [upcoming], pageParams: [undefined] })
  queryClient.setQueryData(organizationsOfContactQuery(ADA).queryKey, { items: organizations })
  if (detail) {
    queryClient.setQueryData(exchangeQuery(detail.id).queryKey, detail)
  }
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <ContactActivityFeed
        contactId={ADA}
        reimportGmail={
          mayCatchUpGmail ? { href: `/api/contacts/${ADA}/gmail-reimports`, method: 'POST' } : undefined
        }
        salesCalendar={THE_SALES_CALENDAR_IN_PARIS}
        toDos={toDos}
        stillReading={stillReading}
      />
    </QueryClientProvider>,
  )
}

/** The feed holds its place, titled, while its content is still loading. None of its parts shows yet. */
function expectTheFeedUnderItsSkeleton() {
  const feed = screen.getByRole('region', { name: 'Fil d’activité' })
  expect(feed).toHaveAttribute('aria-busy', 'true')
  expect(within(feed).queryByRole('region')).not.toBeInTheDocument()
}

describe('ContactActivityFeed', () => {
  it('shows each exchange by its channel, its direction and the beginning of its text, the most recent first', async () => {
    await renderTheSection({
      items: [
        anExchange({
          id: '0190a1c0-0000-7000-8000-000000000012',
          channel: 'linkedIn',
          text: 'Intéressée par une mission en mars',
        }),
        anExchange({
          id: '0190a1c0-0000-7000-8000-000000000011',
          channel: 'call',
          direction: 'outbound',
          status: 'missed',
        }),
      ],
      _links: { self: timelineLink, noteExchange: noteLink },
    })

    const [linkedIn, call] = screen.getAllByRole('listitem')
    expect(linkedIn).toHaveTextContent('LinkedIn reçu')
    expect(linkedIn).toHaveTextContent('Intéressée par une mission en mars')
    expect(within(call as HTMLElement).getByText('Appel émis, manqué')).toBeInTheDocument()
    expect(screen.queryByText('Aucun échange noté.')).not.toBeInTheDocument()
  })

  it('leaves logging and planning an exchange to the card’s header', async () => {
    await renderTheSection({
      items: [],
      _links: { self: timelineLink, noteExchange: noteLink, planExchange: planLink },
    })

    const feed = screen.getByRole('region', { name: 'Fil d’activité' })
    expect(within(feed).queryByRole('button', { name: /^(Noter|Planifier)/ })).not.toBeInTheDocument()
  })

  it('names the organization of the contact an exchange is kept for, and no other of their organizations', async () => {
    await renderTheSection(
      {
        items: [anExchange({ channel: 'call', organizationIds: [AMADEUS] })],
        _links: { self: timelineLink },
      },
      { organizations: [anOrganization(ACME, 'ACME'), anOrganization(AMADEUS, 'Amadeus SAS')] },
    )

    const call = screen.getByRole('listitem')
    expect(call).toHaveTextContent('Amadeus SAS')
    expect(call).not.toHaveTextContent('ACME')
  })

  it('shows a Malt message by its own label and icon', async () => {
    await renderTheSection({
      items: [
        anExchange({ id: '0190a1c0-0000-7000-8000-000000000013', channel: 'malt', direction: 'outbound' }),
      ],
      _links: { self: timelineLink, noteExchange: noteLink },
    })

    const malt = screen.getByRole('listitem')
    expect(malt).toHaveTextContent('Malt envoyé')
    expect(malt.querySelector('svg.lucide-handshake')).not.toBeNull()
  })

  it('tells the relation in one feed: what is to come, what is to do, then what is past', async () => {
    const planned = anExchange({
      id: '0190a1c0-0000-7000-8000-000000000020',
      channel: 'videoCall',
      direction: 'outbound',
      occurredAt: '2099-11-17T13:00:00+00:00',
      status: 'planned',
      durationInMinutes: 60,
    })
    await renderTheSection(
      { items: [anExchange({ channel: 'call' })], _links: { self: timelineLink } },
      {
        upcoming: { items: [planned], _links: { self: upcomingLink } },
        toDos: <section aria-label="À faire" />,
      },
    )

    const feed = screen.getByRole('region', { name: 'Fil d’activité' })
    expect(
      within(feed)
        .getAllByRole('region')
        .map((part) => part.getAttribute('aria-label') ?? part.textContent),
    ).toEqual([expect.stringMatching(/^À venir/), 'À faire', expect.stringMatching(/^Passés/)])
    const upcoming = within(feed).getByRole('list', { name: 'À venir' })
    expect(within(upcoming).getByText('Visio')).toBeInTheDocument()
    expect(within(upcoming).getByText('mar. 17 nov. 2099')).toBeInTheDocument()
    expect(within(feed).getByRole('list', { name: 'Passés' })).toHaveTextContent('Appel reçu')
  })

  it('shows a past planned call that nobody handled apart from the past ones, before the to-dos', async () => {
    const nobodyHandledIt = anExchange({
      id: '0190a1c0-0000-7000-8000-000000000041',
      channel: 'call',
      occurredAt: '2026-11-17T10:00:00+00:00',
      status: 'planned',
      durationInMinutes: 30,
    })
    await renderTheSection(
      { items: [nobodyHandledIt, anExchange({ channel: 'call' })], _links: { self: timelineLink } },
      { toDos: <section aria-label="À faire" /> },
    )

    const feed = screen.getByRole('region', { name: 'Fil d’activité' })
    expect(
      within(feed)
        .getAllByRole('region')
        .map((part) => part.getAttribute('aria-label') ?? part.textContent),
    ).toEqual([expect.stringMatching(/^À traiter/), 'À faire', expect.stringMatching(/^Passés/)])
    const toHandle = within(feed).getByRole('list', { name: 'À traiter' })
    expect(within(toHandle).getByRole('listitem')).toHaveTextContent(/mar\. 17 nov\..*Appel/)
    const past = within(feed).getByRole('list', { name: 'Passés' })
    expect(within(past).getByRole('listitem')).toHaveTextContent('Appel reçu')
  })

  it('shows nothing to handle while every past exchange is handled', async () => {
    await renderTheSection({ items: [anExchange({ channel: 'call' })], _links: { self: timelineLink } })

    expect(screen.queryByRole('region', { name: 'À traiter' })).not.toBeInTheDocument()
  })

  it('reads as a timeline: no rule between the lines, the empty past said on the rule', async () => {
    const planned = anExchange({ id: '0190a1c0-0000-7000-8000-000000000020', status: 'planned' })
    await renderTheSection(
      { items: [], _links: { self: timelineLink } },
      { upcoming: { items: [planned], _links: { self: upcomingLink } } },
    )

    const timeline = screen.getByRole('region', { name: 'Fil d’activité' }).querySelector('[data-timeline]')
    expect(timeline).toContainElement(screen.getByRole('region', { name: 'À venir' }))
    expect(screen.getByRole('list', { name: 'À venir' })).not.toHaveClass('divide-y')
    expect(screen.getByRole('listitem')).not.toHaveClass('-mx-2')
    expect(screen.getByText('Aucun échange noté.')).toHaveClass('ps-11.5')
  })

  it('warns in context about an exchange planned on a day off', async () => {
    const onASunday = anExchange({ status: 'planned', occurredAt: new Date(2026, 10, 29, 9).toISOString() })
    await renderTheSection(
      { items: [], _links: { self: timelineLink } },
      { upcoming: { items: [onASunday], _links: { self: upcomingLink } } },
    )

    expect(screen.getByRole('region', { name: 'À venir' })).toHaveTextContent('dimanche, jour non ouvré')
  })

  it('leaves out what is to come while nothing is', async () => {
    await renderTheSection({ items: [anExchange({ channel: 'call' })], _links: { self: timelineLink } })

    expect(screen.queryByRole('region', { name: 'À venir' })).not.toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'Passés' })).toBeInTheDocument()
  })

  it('loads the next exchanges to come by itself once the member reaches the end of « À venir »', async () => {
    const later = anExchange({
      id: '0190a1c0-0000-7000-8000-000000000031',
      channel: 'videoCall',
      status: 'planned',
    })
    theApi.mockResolvedValue(Response.json({ items: [later], _links: { self: upcomingLink } }))
    await renderTheSection(
      { items: [], _links: { self: timelineLink } },
      {
        upcoming: {
          items: [anExchange({ status: 'planned' })],
          _links: {
            self: upcomingLink,
            next: { href: `${upcomingLink.href}?after=the-cursor`, method: 'GET' },
          },
        },
      },
    )
    const toCome = screen.getByRole('region', { name: 'À venir' })
    expect(theApi).not.toHaveBeenCalled()

    theEndIsInView(true)

    expect(await within(toCome).findByText('Visio')).toBeInTheDocument()
    const request = theApi.mock.calls[0]?.[0] as Request
    expect(new URL(request.url).pathname).toBe(`/api/contacts/${ADA}/upcoming-exchanges`)
    expect(new URL(request.url).searchParams.get('after')).toBe('the-cursor')
  })

  it('offers to join a video call to come from its line, by its link', async () => {
    const meet = 'https://meet.google.com/abc-defg-hij'
    const planned = anExchange({
      channel: 'videoCall',
      status: 'planned',
      occurredAt: '2099-11-17T13:00:00+00:00',
      link: meet,
    })
    await renderTheSection(
      { items: [], _links: { self: timelineLink } },
      { upcoming: { items: [planned], _links: { self: upcomingLink } } },
    )

    const upcoming = screen.getByRole('list', { name: 'À venir' })
    expect(within(upcoming).getByRole('link', { name: 'Rejoindre' })).toHaveAttribute('href', meet)
  })

  it('offers on its line the gestures a planned exchange links', async () => {
    const id = '0190a1c0-0000-7000-8000-000000000020'
    const planned = anExchange({
      id,
      channel: 'call',
      status: 'planned',
      occurredAt: '2099-11-17T13:00:00+00:00',
      _links: {
        self: { href: `/api/exchanges/${id}`, method: 'GET' },
        markDone: { href: `/api/exchanges/${id}/done`, method: 'POST' },
        markMissed: { href: `/api/exchanges/${id}/missed`, method: 'POST' },
        cancel: { href: `/api/exchanges/${id}/cancellation`, method: 'POST' },
        move: { href: `/api/exchanges/${id}/moment`, method: 'PATCH' },
      },
    })
    await renderTheSection(
      { items: [], _links: { self: timelineLink } },
      {
        detail: theDetailOf({ ...planned, durationInMinutes: 30 }),
        upcoming: { items: [planned], _links: { self: upcomingLink } },
      },
    )

    const line = within(screen.getByRole('list', { name: 'À venir' })).getByRole('listitem')
    expect(
      within(line)
        .getAllByRole('button')
        .map((button) => button.textContent?.trim()),
    ).toEqual(['Appel', 'Fait', 'Manqué', 'Annulé', 'Déplacer'])
    expect(within(line).getByRole('button', { name: /Fait/ }).closest('.opacity-0')).toHaveClass(
      'group-hover/line:opacity-100',
    )
  })

  it('shows how many files are joined to an exchange', async () => {
    await renderTheSection({
      items: [anExchange({ attachmentCount: 2 })],
      _links: { self: timelineLink, noteExchange: noteLink },
    })

    expect(screen.getByText('2 pièces jointes')).toBeInTheDocument()
  })

  it('leads to the campaign an exchange was noted in, beside its line, when the api links it', async () => {
    await renderTheSection({
      items: [
        anExchange({
          channel: 'call',
          direction: 'outbound',
          campaign: { id: CAMPAIGN, name: 'Appels ESN' },
          _links: {
            self: { href: `/api/exchanges/${EXCHANGE}`, method: 'GET' },
            campaign: { href: `/api/campaigns/${CAMPAIGN}`, method: 'GET' },
          },
        }),
      ],
      _links: { self: timelineLink, noteExchange: noteLink },
    })

    const [line] = screen.getAllByRole('listitem')
    expect(
      within(line as HTMLElement).getByRole('link', { name: /^Campagne\s«\sAppels ESN\s»$/ }),
    ).toHaveAttribute('href', `/campaigns/${CAMPAIGN}`)
  })

  it('names the campaign an exchange was noted in without leading to it when the api does not link it', async () => {
    await renderTheSection({
      items: [anExchange({ campaign: { id: CAMPAIGN, name: 'Appels ESN' } })],
      _links: { self: timelineLink },
    })

    expect(screen.getByText('Campagne « Appels ESN »')).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: /Appels ESN/ })).not.toBeInTheDocument()
  })

  it('says the campaign an exchange was noted in was erased', async () => {
    await renderTheSection({
      items: [anExchange({ campaign: { id: CAMPAIGN, name: null } })],
      _links: { self: timelineLink },
    })

    expect(screen.getByText('Campagne effacée')).toBeInTheDocument()
  })

  it('flags a text that may hold personal data the reader may not manage', async () => {
    await renderTheSection({
      items: [anExchange({ text: 'Grace rappellera lundi', textFlagged: true })],
      _links: { self: timelineLink },
    })

    const [line] = screen.getAllByRole('listitem')
    expect(line).toHaveTextContent('Peut contenir des données personnelles')
    expect(line).toHaveTextContent('Grace rappellera lundi')
  })

  it('offers to catch up Gmail in its header when the contact links it', async () => {
    await renderTheSection({ items: [], _links: { self: timelineLink } }, { mayCatchUpGmail: true })

    expect(screen.getByRole('button', { name: 'Rattraper Gmail' })).toBeInTheDocument()
  })

  it('offers no catch-up of Gmail when the contact does not link it', async () => {
    await renderTheSection({ items: [], _links: { self: timelineLink } })

    expect(screen.queryByRole('button', { name: 'Rattraper Gmail' })).not.toBeInTheDocument()
  })

  it('says there is none yet', async () => {
    await renderTheSection({ items: [], _links: { self: timelineLink, noteExchange: noteLink } })

    expect(screen.getByRole('region', { name: 'Passés' })).toHaveTextContent('Aucun échange noté.')
    expect(screen.queryByRole('button', { name: 'Voir plus' })).not.toBeInTheDocument()
  })

  it('shows the most recent past exchanges, and loads what follows by itself once the member reaches their end', async () => {
    const older = anExchange({ id: '0190a1c0-0000-7000-8000-000000000030', channel: 'sms' })
    theApi.mockResolvedValue(Response.json({ items: [older], _links: { self: timelineLink } }))
    await renderTheSection({
      items: [anExchange({ channel: 'call' })],
      _links: { self: timelineLink, next: { href: `${timelineLink.href}?after=the-cursor`, method: 'GET' } },
    })
    const past = screen.getByRole('region', { name: 'Passés' })
    expect(theApi).not.toHaveBeenCalled()
    expect(screen.queryByRole('button', { name: 'Voir plus' })).not.toBeInTheDocument()

    theEndIsInView(true)

    expect(await within(past).findByText('SMS reçu')).toBeInTheDocument()
    const request = theApi.mock.calls[0]?.[0] as Request
    expect(new URL(request.url).searchParams.get('after')).toBe('the-cursor')
  })

  it('says nothing at the end of a part, since another part may follow it', async () => {
    await renderTheSection({ items: [anExchange({ channel: 'call' })], _links: { self: timelineLink } })

    expect(screen.queryByText('Fin de la liste')).not.toBeInTheDocument()
  })

  it('says on the timeline’s rule that the next past exchanges load', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    await renderTheSection({
      items: [anExchange({ channel: 'call' })],
      _links: { self: timelineLink, next: { href: `${timelineLink.href}?after=the-cursor`, method: 'GET' } },
    })

    theEndIsInView(true)

    const loading = await within(screen.getByRole('region', { name: 'Passés' })).findByRole('status')
    await vi.waitFor(() => expect(loading).toHaveTextContent('Chargement…'))
    expect(loading).toHaveClass(ON_THE_RULE, 'justify-start')
  })

  it('loads the next past exchanges once the focus reaches the last line, as the keyboard moves it there', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    await renderTheSection({
      items: [anExchange({ channel: 'call' })],
      _links: { self: timelineLink, next: { href: `${timelineLink.href}?after=the-cursor`, method: 'GET' } },
    })

    within(screen.getByRole('list', { name: 'Passés' }))
      .getAllByRole('button')
      .at(0)
      ?.focus()

    await vi.waitFor(() => expect(theApi).toHaveBeenCalledOnce())
  })

  it('keeps its place under a skeleton while its past is not read yet', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    await renderInARouter(
      <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
        <ContactActivityFeed contactId={ADA} salesCalendar={THE_SALES_CALENDAR_IN_PARIS} />
      </QueryClientProvider>,
    )

    expectTheFeedUnderItsSkeleton()
  })

  it('keeps its place under a skeleton while what is to come is not read yet', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    const queryClient = new QueryClient({
      defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
    })
    mySalesCalendarIs(queryClient)
    queryClient.setQueryData(timelineQuery(ADA).queryKey, {
      pages: [{ items: [], _links: { self: timelineLink } }],
      pageParams: [undefined],
    })
    await renderInARouter(
      <QueryClientProvider client={queryClient}>
        <ContactActivityFeed contactId={ADA} salesCalendar={THE_SALES_CALENDAR_IN_PARIS} />
      </QueryClientProvider>,
    )

    expectTheFeedUnderItsSkeleton()
  })

  it('keeps its place under a skeleton while the page is still reading what it passes in', async () => {
    await renderTheSection(
      { items: [], _links: { self: timelineLink } },
      { toDos: <section aria-label="À faire" />, stillReading: true },
    )

    expectTheFeedUnderItsSkeleton()
  })
})
