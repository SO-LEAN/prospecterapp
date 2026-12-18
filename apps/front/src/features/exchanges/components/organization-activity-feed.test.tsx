import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mySalesCalendarIs, THE_SALES_CALENDAR_IN_PARIS, withMySalesCalendar } from '@/test/my-sales-calendar'
import { scrollingTheListsByHand, theEndIsInView } from '@/test/the-end-of-a-list'
import {
  type Exchange,
  exchangesToMakeConformQuery,
  type OrganizationTimeline,
  organizationTimelineQuery,
  organizationUpcomingQuery,
} from '../queries'
import { OrganizationActivityFeed } from './organization-activity-feed'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000001'
const ROBERT = '0190a1c0-0000-7000-8000-000000000002'
const timelineLink = { href: `/api/organizations/${ACME}/exchanges`, method: 'GET' }
const noteLink = { href: `/api/organizations/${ACME}/exchanges`, method: 'POST' }

const anExchange = (exchange: Partial<Exchange>): Exchange => ({
  id: '0190a1c0-0000-7000-8000-000000000010',
  channel: 'call',
  direction: 'inbound',
  canceller: null,
  occurredAt: '2026-10-15T14:00:00+00:00',
  status: 'done',
  durationInMinutes: null,
  text: null,
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [ACME],
  attachmentCount: 0,
  contactToAttach: false,
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self: { href: '/api/exchanges/0190a1c0-0000-7000-8000-000000000010', method: 'GET' } },
  ...exchange,
})

const upcomingLink = { href: `/api/organizations/${ACME}/upcoming-exchanges`, method: 'GET' }
const itself = { kind: 'organization', id: ACME, name: 'ACME', presence: null } as const

/** What the feed shows besides the past: what is to come, and the to-dos the page passes in. */
type Besides = {
  upcoming?: OrganizationTimeline['items']
  /** The link to the next slice of what is to come, when there is one. */
  upcomingNext?: string
  toDos?: ReactNode
  /** The page is still reading what it passes in. */
  stillReading?: boolean
}

function renderTheSection(
  timeline: OrganizationTimeline,
  toMakeConform?: OrganizationTimeline,
  { upcoming = [], upcomingNext, toDos, stillReading }: Besides = {},
) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  mySalesCalendarIs(queryClient)
  queryClient.setQueryData(organizationTimelineQuery(ACME).queryKey, {
    pages: [timeline],
    pageParams: [undefined],
  })
  queryClient.setQueryData(organizationUpcomingQuery(ACME).queryKey, {
    pages: [
      {
        items: upcoming,
        toRedact: 0,
        _links: {
          self: upcomingLink,
          ...(upcomingNext && { next: { href: upcomingNext, method: 'GET' } }),
        },
      },
    ],
    pageParams: [undefined],
  })
  if (toMakeConform) {
    queryClient.setQueryData(exchangesToMakeConformQuery(ACME).queryKey, {
      pages: [toMakeConform],
      pageParams: [undefined],
    })
  }
  render(
    <QueryClientProvider client={queryClient}>
      <OrganizationActivityFeed
        organizationId={ACME}
        salesCalendar={THE_SALES_CALENDAR_IN_PARIS}
        toDos={toDos}
        stillReading={stillReading}
      />
    </QueryClientProvider>,
  )
  return queryClient
}

/** The feed holds its place, titled, while its content is still loading. None of its parts shows yet. */
function expectTheFeedUnderItsSkeleton() {
  const feed = screen.getByRole('region', { name: 'Fil d’activité' })
  expect(feed).toHaveAttribute('aria-busy', 'true')
  expect(within(feed).queryByRole('region')).not.toBeInTheDocument()
  expect(feed.querySelector('[data-timeline]')).toBeInTheDocument()
  expect(feed.querySelectorAll('[data-timeline] [data-slot="skeleton"].size-6\\.5')).toHaveLength(3)
}

/** A part's title starts where the lines' days start, beside the rule that links their tiles. */
const ON_THE_RULE = 'ps-11.5'

const PLAN_LINK = { href: `/api/organizations/${ACME}/upcoming-exchanges`, method: 'POST' }

describe('OrganizationActivityFeed', () => {
  afterEach(() => theApi.mockReset())
  scrollingTheListsByHand()

  it('tells the relation in one feed: what is to come, what is to do, then what is past', () => {
    renderTheSection(
      {
        items: [{ exchange: anExchange({}), interlocutor: itself }],
        toRedact: 0,
        _links: { self: timelineLink },
      },
      undefined,
      {
        upcoming: [
          {
            exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000020', status: 'planned' }),
            interlocutor: itself,
          },
        ],
        toDos: <p>Envoyer le CV</p>,
      },
    )

    const feed = screen.getByRole('region', { name: 'Fil d’activité' })
    const parts = [
      within(feed).getByRole('region', { name: 'À venir' }),
      within(feed).getByText('Envoyer le CV'),
      within(feed).getByRole('region', { name: 'Passés' }),
    ]
    expect(within(parts[0] as HTMLElement).getByRole('list', { name: 'À venir' })).toHaveTextContent(
      'Appel avec ACME',
    )
    expect(within(parts[2] as HTMLElement).getByRole('list', { name: 'Passés' })).toHaveTextContent(
      'Appel reçu d’ACME',
    )
    expect(parts[2]).not.toHaveTextContent('Aucun échange noté.')
    for (const [index, part] of parts.slice(1).entries()) {
      expect(parts[index]?.compareDocumentPosition(part)).toBe(Node.DOCUMENT_POSITION_FOLLOWING)
    }
  })

  it('shows a past planned call that nobody handled apart from the past ones, after what is to come', () => {
    renderTheSection(
      {
        items: [
          {
            exchange: anExchange({
              id: '0190a1c0-0000-7000-8000-000000000041',
              occurredAt: '2026-11-17T10:00:00+00:00',
              status: 'planned',
              durationInMinutes: 30,
            }),
            interlocutor: itself,
          },
          { exchange: anExchange({}), interlocutor: itself },
        ],
        toRedact: 0,
        _links: { self: timelineLink },
      },
      undefined,
      {
        upcoming: [
          {
            exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000020', status: 'planned' }),
            interlocutor: itself,
          },
        ],
        toDos: <p>Envoyer le CV</p>,
      },
    )

    const feed = screen.getByRole('region', { name: 'Fil d’activité' })
    const parts = [
      within(feed).getByRole('region', { name: 'À venir' }),
      within(feed).getByRole('region', { name: 'À traiter' }),
      within(feed).getByText('Envoyer le CV'),
      within(feed).getByRole('region', { name: 'Passés' }),
    ]
    const toHandle = within(parts[1] as HTMLElement).getByRole('list', { name: 'À traiter' })
    expect(within(toHandle).getByRole('listitem')).toHaveTextContent(/mar\. 17 nov\..*Appel avec ACME/)
    const past = within(parts[3] as HTMLElement).getByRole('list', { name: 'Passés' })
    expect(within(past).getByRole('listitem')).toHaveTextContent('Appel reçu d’ACME')
    for (const [index, part] of parts.slice(1).entries()) {
      expect(parts[index]?.compareDocumentPosition(part)).toBe(Node.DOCUMENT_POSITION_FOLLOWING)
    }
  })

  it('shows nothing to handle while every past exchange is handled', () => {
    renderTheSection({
      items: [{ exchange: anExchange({}), interlocutor: itself }],
      toRedact: 0,
      _links: { self: timelineLink },
    })

    expect(screen.getByRole('region', { name: 'Passés' })).toHaveTextContent('Appel reçu d’ACME')
    expect(screen.queryByRole('region', { name: 'À traiter' })).not.toBeInTheDocument()
  })

  it('reads as a timeline: one rule links the tiles, the parts’ titles set on it, no rule between the lines', () => {
    renderTheSection(
      {
        items: [{ exchange: anExchange({}), interlocutor: itself }],
        toRedact: 0,
        _links: { self: timelineLink },
      },
      undefined,
      {
        upcoming: [
          {
            exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000020', status: 'planned' }),
            interlocutor: itself,
          },
        ],
      },
    )

    const timeline = screen.getByRole('region', { name: 'Fil d’activité' }).querySelector('[data-timeline]')
    expect(timeline).toHaveClass(
      'relative',
      'before:absolute',
      'before:inset-y-0',
      'before:w-0.5',
      'before:bg-border',
    )
    for (const part of ['À venir', 'Passés']) {
      expect(timeline).toContainElement(screen.getByRole('region', { name: part }))
      expect(screen.getByRole('heading', { name: part })).toHaveClass(ON_THE_RULE)
      expect(screen.getByRole('list', { name: part })).not.toHaveClass('divide-y')
    }
    for (const line of screen.getAllByRole('listitem')) {
      expect(line).not.toHaveClass('-mx-2')
    }
    for (const tile of screen.getAllByRole('img', { name: /^Appel/ })) {
      expect(tile.parentElement).toHaveClass('relative', 'bg-card')
    }
  })

  it('says on the rule that nothing is past yet', () => {
    renderTheSection({ items: [], toRedact: 0, _links: { self: timelineLink } })

    expect(screen.getByText('Aucun échange noté.')).toHaveClass(ON_THE_RULE)
  })

  it('warns in context about an exchange planned on a day off', () => {
    renderTheSection({ items: [], toRedact: 0, _links: { self: timelineLink } }, undefined, {
      upcoming: [
        {
          exchange: anExchange({ status: 'planned', occurredAt: new Date(2026, 10, 29, 9).toISOString() }),
          interlocutor: itself,
        },
      ],
    })

    expect(screen.getByRole('region', { name: 'À venir' })).toHaveTextContent('dimanche, jour non ouvré')
  })

  it('shows the most recent past exchanges, and loads what follows by itself once the member reaches their end', async () => {
    const older = anExchange({ id: '0190a1c0-0000-7000-8000-000000000030', channel: 'sms' })
    theApi.mockResolvedValue(
      Response.json({
        items: [{ exchange: older, interlocutor: itself }],
        toRedact: 0,
        _links: { self: timelineLink },
      }),
    )
    renderTheSection({
      items: [{ exchange: anExchange({}), interlocutor: itself }],
      toRedact: 0,
      _links: {
        self: timelineLink,
        next: { href: `/api/organizations/${ACME}/exchanges?after=the-cursor`, method: 'GET' },
      },
    })
    const past = screen.getByRole('region', { name: 'Passés' })
    expect(theApi).not.toHaveBeenCalled()
    expect(screen.queryByRole('button', { name: 'Voir plus' })).not.toBeInTheDocument()

    theEndIsInView(true)

    expect(await within(past).findByText(/^SMS reçu/)).toBeInTheDocument()
    const request = theApi.mock.calls[0]?.[0] as Request
    expect(new URL(request.url).searchParams.get('after')).toBe('the-cursor')
  })

  it('shows the gestures of a line to come on hover and on keyboard focus', () => {
    const id = '0190a1c0-0000-7000-8000-000000000020'
    renderTheSection({ items: [], toRedact: 0, _links: { self: timelineLink } }, undefined, {
      upcoming: [
        {
          exchange: anExchange({
            id,
            status: 'planned',
            _links: {
              self: { href: `/api/exchanges/${id}`, method: 'GET' },
              markDone: { href: `/api/exchanges/${id}/done`, method: 'POST' },
            },
          }),
          interlocutor: itself,
        },
      ],
    })

    expect(screen.getByRole('button', { name: /Fait/ }).closest('.opacity-0')).toHaveClass(
      'group-focus-within/line:opacity-100',
    )
  })

  it('loads the next exchanges to come by itself once the member reaches the end of « À venir »', async () => {
    const later = anExchange({
      id: '0190a1c0-0000-7000-8000-000000000031',
      channel: 'videoCall',
      status: 'planned',
    })
    theApi.mockResolvedValue(
      Response.json({
        items: [{ exchange: later, interlocutor: itself }],
        toRedact: 0,
        _links: { self: upcomingLink },
      }),
    )
    renderTheSection({ items: [], toRedact: 0, _links: { self: timelineLink } }, undefined, {
      upcoming: [{ exchange: anExchange({ status: 'planned' }), interlocutor: itself }],
      upcomingNext: `/api/organizations/${ACME}/upcoming-exchanges?after=the-cursor`,
    })
    const toCome = screen.getByRole('region', { name: 'À venir' })

    theEndIsInView(true)

    expect(await within(toCome).findByText(/^Visio avec/)).toBeInTheDocument()
    const request = theApi.mock.calls[0]?.[0] as Request
    expect(new URL(request.url).pathname).toBe(`/api/organizations/${ACME}/upcoming-exchanges`)
    expect(new URL(request.url).searchParams.get('after')).toBe('the-cursor')
  })

  it('leaves out what is to come and what is to do while it shows only the exchanges to redact', async () => {
    const forgotten = { kind: 'person', id: ROBERT, name: null, presence: 'forgotten' } as const
    const toMakeConform = anExchange({ toRedact: true })
    const slice = {
      items: [{ exchange: toMakeConform, interlocutor: forgotten }],
      toRedact: 1,
      _links: { self: timelineLink },
    }
    renderTheSection(slice, slice, {
      upcoming: [
        {
          exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000020', status: 'planned' }),
          interlocutor: itself,
        },
      ],
      toDos: <p>Envoyer le CV</p>,
    })

    await userEvent.click(screen.getByRole('button', { name: '1 à rendre conforme' }))

    expect(screen.queryByRole('region', { name: 'À venir' })).not.toBeInTheDocument()
    expect(screen.queryByText('Envoyer le CV')).not.toBeInTheDocument()
  })

  it('loads the next exchanges to redact by itself once the member reaches their end', async () => {
    const forgotten = { kind: 'person', id: ROBERT, name: null, presence: 'forgotten' } as const
    const all = { items: [], toRedact: 2, _links: { self: timelineLink } }
    const firstToRedact = {
      items: [{ exchange: anExchange({ toRedact: true }), interlocutor: forgotten }],
      toRedact: 2,
      _links: {
        self: timelineLink,
        next: { href: `/api/organizations/${ACME}/exchanges-to-redact?after=the-cursor`, method: 'GET' },
      },
    }
    theApi.mockReturnValue(new Promise(() => {}))
    renderTheSection(all, firstToRedact)
    await userEvent.click(screen.getByRole('button', { name: '2 à rendre conformes' }))

    theEndIsInView(true)

    await vi.waitFor(() => expect(theApi).toHaveBeenCalledOnce())
    const request = theApi.mock.calls[0]?.[0] as Request
    expect(new URL(request.url).searchParams.get('after')).toBe('the-cursor')
  })

  it('names in each title who communicated: the organization itself or one of its contacts', () => {
    renderTheSection({
      items: [
        {
          exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000012' }),
          interlocutor: { kind: 'organization', id: ACME, name: 'ACME', presence: null },
        },
        {
          exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000011', direction: 'outbound' }),
          interlocutor: { kind: 'person', id: ROBERT, name: 'Robert Noyce', presence: 'present' },
        },
        {
          exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000010', channel: 'sms' }),
          interlocutor: {
            kind: 'person',
            id: '0190a1c0-0000-7000-8000-000000000003',
            name: null,
            presence: 'forgotten',
          },
        },
      ],
      toRedact: 0,
      _links: { self: timelineLink, noteExchange: noteLink },
    })

    const [itself, robert, erased] = screen.getAllByRole('listitem')
    expect(itself).toHaveTextContent('Appel reçu d’ACME')
    expect(robert).toHaveTextContent('Appel émis avec Robert Noyce')
    expect(erased).toHaveTextContent('SMS reçu de Contact effacé')
  })

  it('reads the direction of each exchange in the words of its channel', () => {
    const directions = [
      ['call', 'outbound'],
      ['call', 'inbound'],
      ['email', 'outbound'],
      ['email', 'inbound'],
      ['meeting', 'outbound'],
      ['videoCall', 'inbound'],
    ] as const
    renderTheSection({
      items: directions.map(([channel, direction], index) => ({
        exchange: anExchange({ id: `0190a1c0-0000-7000-8000-00000000002${index}`, channel, direction }),
        interlocutor: { kind: 'organization', id: ACME, name: 'ACME', presence: null },
      })),
      toRedact: 0,
      _links: { self: timelineLink, noteExchange: noteLink },
    })

    const summaries = [
      'Appel émis avec ACME',
      'Appel reçu d’ACME',
      'E-mail envoyé à ACME',
      'E-mail reçu d’ACME',
      'Rendez-vous avec ACME',
      'Visio avec ACME',
    ]
    const items = screen.getAllByRole('listitem')
    expect(items).toHaveLength(summaries.length)
    for (const [index, summary] of summaries.entries()) {
      expect(items[index]).toHaveTextContent(summary)
    }
  })

  it('strikes the name of a contact who left the organization', () => {
    renderTheSection({
      items: [
        {
          exchange: anExchange({}),
          interlocutor: { kind: 'person', id: ROBERT, name: 'Robert Noyce', presence: 'removed' },
        },
      ],
      toRedact: 0,
      _links: { self: timelineLink },
    })

    expect(screen.getByText('Robert Noyce')).toHaveClass('line-through')
    expect(screen.getByRole('listitem')).toHaveTextContent('(ne fait plus partie de l’organisation)')
  })

  it('counts the exchanges to redact, and shows only them once the count is pressed', async () => {
    const forgotten = { kind: 'person', id: ROBERT, name: null, presence: 'forgotten' } as const
    const toMakeConform = anExchange({
      text: 'Robert, 06 12 34 56 78',
      textToRedact: true,
      toRedact: true,
    })
    renderTheSection(
      {
        items: [
          { exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000012' }), interlocutor: forgotten },
          { exchange: toMakeConform, interlocutor: forgotten },
        ],
        toRedact: 1,
        _links: { self: timelineLink },
      },
      {
        items: [{ exchange: toMakeConform, interlocutor: forgotten }],
        toRedact: 1,
        _links: { self: timelineLink },
      },
    )
    expect(screen.getAllByRole('listitem')).toHaveLength(2)
    expect(
      screen.getByText('Ce contact a été effacé (RGPD) : retouchez ce contenu pour le rendre conforme.'),
    ).toBeInTheDocument()
    const count = screen.getByRole('button', { name: '1 à rendre conforme' })
    expect(count).toHaveAttribute('title', 'Afficher seulement les échanges à rendre conformes')
    expect(count).toHaveAttribute('data-variant', 'outline')

    await userEvent.setup().click(count)

    expect(count).toHaveAttribute('aria-pressed', 'true')
    expect(count).toHaveAttribute('data-variant', 'secondary')
    expect(screen.getAllByRole('listitem')).toHaveLength(1)
  })

  it('offers no catch-up of Gmail when the timeline does not', () => {
    renderTheSection({ items: [], toRedact: 0, _links: { self: timelineLink } })

    expect(screen.getByText('Aucun échange noté.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Rattraper Gmail' })).not.toBeInTheDocument()
  })

  it('leaves logging and planning an exchange to the card’s header', () => {
    renderTheSection({
      items: [],
      toRedact: 0,
      _links: { self: timelineLink, noteExchange: noteLink, planExchange: PLAN_LINK },
    })

    expect(screen.queryByRole('button', { name: 'Noter un échange' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Planifier' })).not.toBeInTheDocument()
  })

  it('counts no exchange to redact while none is', () => {
    renderTheSection({ items: [], toRedact: 0, _links: { self: timelineLink } })

    expect(screen.queryByRole('button', { name: /à rendre conforme/ })).not.toBeInTheDocument()
  })

  it('shows the whole feed again once nothing is left to redact', async () => {
    const forgotten = { kind: 'person', id: ROBERT, name: null, presence: 'forgotten' } as const
    const slice = {
      items: [{ exchange: anExchange({ toRedact: true }), interlocutor: forgotten }],
      toRedact: 1,
      _links: { self: timelineLink },
    }
    const queryClient = renderTheSection(slice, slice, {
      upcoming: [
        {
          exchange: anExchange({ id: '0190a1c0-0000-7000-8000-000000000020', status: 'planned' }),
          interlocutor: itself,
        },
      ],
    })
    await userEvent.click(screen.getByRole('button', { name: '1 à rendre conforme' }))

    act(() =>
      queryClient.setQueryData(organizationTimelineQuery(ACME).queryKey, {
        pages: [{ ...slice, toRedact: 0 }],
        pageParams: [undefined],
      }),
    )

    expect(await screen.findByRole('region', { name: 'À venir' })).toBeInTheDocument()
  })

  it('keeps its place under a skeleton while its past is not read yet', () => {
    theApi.mockReturnValue(new Promise(() => {}))
    render(
      <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
        <OrganizationActivityFeed organizationId={ACME} salesCalendar={THE_SALES_CALENDAR_IN_PARIS} />
      </QueryClientProvider>,
    )

    expectTheFeedUnderItsSkeleton()
  })

  it('keeps its place under a skeleton while the page is still reading what it passes in', () => {
    renderTheSection({ items: [], toRedact: 0, _links: { self: timelineLink } }, undefined, {
      toDos: <section aria-label="À faire" />,
      stillReading: true,
    })

    expectTheFeedUnderItsSkeleton()
  })

  it('keeps its place under a skeleton while what is to come is not read yet', () => {
    theApi.mockReturnValue(new Promise(() => {}))
    const queryClient = new QueryClient({
      defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
    })
    mySalesCalendarIs(queryClient)
    queryClient.setQueryData(organizationTimelineQuery(ACME).queryKey, {
      pages: [{ items: [], toRedact: 0, _links: { self: timelineLink } }],
      pageParams: [undefined],
    })
    render(
      <QueryClientProvider client={queryClient}>
        <OrganizationActivityFeed organizationId={ACME} salesCalendar={THE_SALES_CALENDAR_IN_PARIS} />
      </QueryClientProvider>,
    )

    expectTheFeedUnderItsSkeleton()
  })

  it('offers to catch up Gmail in its header when the timeline links it', () => {
    renderTheSection({
      items: [],
      toRedact: 0,
      _links: {
        self: timelineLink,
        reimportGmail: { href: `/api/organizations/${ACME}/gmail-reimports`, method: 'POST' },
      },
    })

    expect(screen.getByRole('button', { name: 'Rattraper Gmail' })).toBeInTheDocument()
  })

  it('says beside its title what it holds, ahead of its header’s gestures', () => {
    renderTheSection({
      items: [],
      toRedact: 0,
      _links: {
        self: timelineLink,
        reimportGmail: { href: `/api/organizations/${ACME}/gmail-reimports`, method: 'POST' },
      },
    })

    const header = within(screen.getByRole('region', { name: 'Fil d’activité' }))
      .getByText('Fil d’activité')
      .closest('[data-slot="card-header"]')
    expect(header).toHaveTextContent(/^Fil d’activitéÀ venir, à traiter, à faire, passésRattraper Gmail$/)
  })
})
