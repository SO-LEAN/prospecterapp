import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { startOfDay } from '../../calendar/dates'
import { OpenedExchange } from '../../components/opened-exchange'
import type { ExchangeDetail } from '../../queries'
import { type DayExchange, type MyDay, myDayQuery } from '../queries'
import { DayAgenda } from './day-agenda'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

/** Friday 13 November 2026, 10:00 in the browser's time zone. */
const NOW = new Date(2026, 10, 13, 10, 0)
const ADA = '0190a1c0-0000-7000-8000-00000000a000'
const ACME = '0190a1c0-0000-7000-8000-00000000ac00'
const DAY_SELF = { href: '/api/me/day', method: 'GET' }

let lastId = 0
const nextId = () => `0190a1c0-0000-7000-8000-${String(++lastId).padStart(12, '0')}`

/** An exchange planned with ACME's Ada Lovelace, as the API returns it. */
function planned(
  channel: DayExchange['exchange']['channel'],
  occurredAt: Date,
  exchange: Partial<DayExchange['exchange']> = {},
): DayExchange {
  const id = nextId()
  return {
    exchange: {
      id,
      channel,
      direction: 'outbound',
      occurredAt: occurredAt.toISOString(),
      status: 'planned',
      durationInMinutes: 30,
      textFlagged: false,
      textToRedact: false,
      toRedact: false,
      organizationIds: [ACME],
      attachmentCount: 0,
      contactToAttach: false,
      bookedByLink: false,
      createdByAnAI: false,
      _links: { self: { href: `/api/exchanges/${id}`, method: 'GET' } },
      ...exchange,
    },
    interlocutor: { kind: 'person', id: ADA, name: 'Ada Lovelace', presence: 'present' },
    organization: {
      id: ACME,
      name: 'ACME',
      _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
    },
  }
}

const aDayOf = (today: DayExchange[], next: DayExchange[] = []): MyDay => ({
  today,
  next,
  upcoming: next.length,
  _links: { self: DAY_SELF },
})

const theDetail = (item: DayExchange, detail: Partial<ExchangeDetail> = {}): ExchangeDetail => ({
  revision: 1,
  ...item.exchange,
  interlocutor: item.interlocutor,
  canceller: null,
  linkAwaited: false,
  text: null,
  noted: { at: NOW.toISOString(), by: { name: { firstName: 'Michel', lastName: 'Maier' } } },
  corrected: null,
  redacted: null,
  attachments: [],
  hiddenAttachments: 0,
  opportunities: [],
  ...detail,
  _links: { ...item.exchange._links, interlocutor: { href: `/api/contacts/${ADA}`, method: 'GET' } },
})

/** Each exchange's detail, by its path. An empty timeline for any other reading. */
function theApiAnswers(details: Record<string, ExchangeDetail> = {}) {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL((input as Request).url)
    return Response.json(details[pathname] ?? { items: [], _links: {} })
  })
}

async function showMyDay(myDay: MyDay) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY, retry: false } },
  })
  mySalesCalendarIs(queryClient)
  queryClient.setQueryData(myDayQuery(startOfDay(NOW)).queryKey, myDay)
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <DayAgenda plan={<button type="button">Planifier un échange</button>} />
      <OpenedExchange contactSummary={(id) => <p>{`Résumé du contact ${id}`}</p>} />
    </QueryClientProvider>,
  )
}

/** Where a line of the agenda is, in hours from the first hour shown. */
const placeOf = (element: HTMLElement, property: '--start' | '--now') =>
  Number((element.closest('li') as HTMLElement).style.getPropertyValue(property))

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(NOW)
  theApiAnswers()
})

afterEach(() => {
  vi.useRealTimers()
  vi.restoreAllMocks()
  theApi.mockReset()
})

describe('my day’s agenda', () => {
  it('shows the hours from the past hour to four hours ahead, today’s exchanges there, and the line of now', async () => {
    vi.setSystemTime(new Date(2026, 10, 13, 10, 20))
    await showMyDay(
      aDayOf([
        planned('call', new Date(2026, 10, 13, 8, 0), { durationInMinutes: 60 }),
        planned('meeting', new Date(2026, 10, 13, 11, 0)),
        planned('videoCall', new Date(2026, 10, 13, 14, 0)),
      ]),
    )

    const hours = screen.getByRole('list', { name: 'Heures' })
    expect(
      within(hours)
        .getAllByRole('listitem')
        .map((hour) => hour.textContent),
    ).toEqual(['9h', '10h', '11h', '12h', '13h'])
    const inTheHours = screen.getByRole('list', { name: 'Heures' }).nextElementSibling as HTMLElement
    expect(
      within(inTheHours)
        .getAllByRole('button')
        .map((exchange) => exchange.getAttribute('aria-label') ?? exchange.textContent),
    ).toEqual([expect.stringMatching(/^11h00, Rendez-vous avec Ada Lovelace/)])
    expect(
      placeOf(screen.getByRole('button', { name: /^11h00, Rendez-vous avec Ada Lovelace/ }), '--start'),
    ).toBe(2)
    expect(placeOf(screen.getByLabelText('Maintenant'), '--now')).toBeCloseTo(1 + 20 / 60)
  })

  it('cuts an exchange that crosses the first hour shown', async () => {
    vi.setSystemTime(new Date(2026, 10, 13, 10, 20))
    await showMyDay(aDayOf([planned('meeting', new Date(2026, 10, 13, 8, 30), { durationInMinutes: 60 })]))

    expect(
      placeOf(screen.getByRole('button', { name: /^8h30, Rendez-vous avec Ada Lovelace/ }), '--start'),
    ).toBe(-0.5)
  })

  it('names the day, and opens it in the calendar’s day view', async () => {
    await showMyDay(aDayOf([]))

    expect(screen.getByRole('heading', { name: 'Aujourd’hui ven. 13 nov.' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Ouvrir le jour' })).toHaveAttribute('href', '/calendar?view=day')
  })

  it('opens an exchange of the day in the exchange’s panel', async () => {
    const meeting = planned('meeting', new Date(2026, 10, 13, 12, 0))
    theApiAnswers({
      [`/api/exchanges/${meeting.exchange.id}`]: theDetail(meeting, { text: 'Démonstration' }),
    })
    await showMyDay(aDayOf([meeting]))

    await userEvent.click(screen.getByRole('button', { name: /^12h00, Rendez-vous avec Ada Lovelace/ }))

    const dialog = await screen.findByRole('dialog')
    expect(await within(dialog).findByText('Démonstration')).toBeInTheDocument()
    expect(within(dialog).getByText(`Résumé du contact ${ADA}`)).toBeInTheDocument()
  })

  it('lists the next three exchanges after the hours shown, even on later days: date, tile, title, with whom', async () => {
    await showMyDay(
      aDayOf(
        [planned('call', new Date(2026, 10, 13, 17, 0))],
        [
          planned('videoCall', new Date(2026, 10, 20, 16, 15)),
          planned('meeting', new Date(2026, 10, 29, 19, 45)),
          planned('meeting', new Date(2026, 11, 2, 9, 0)),
        ],
      ),
    )

    const next = screen.getByRole('list', { name: 'À venir' })
    expect(
      within(next)
        .getAllByRole('listitem')
        .map((line) => line.textContent),
    ).toEqual([
      expect.stringMatching(/^ven\. 13 nov\. 17h00.*Appel avec Ada Lovelace.*ACME$/),
      expect.stringMatching(/^ven\. 20 nov\. 16h15.*Visio avec Ada Lovelace.*ACME$/),
      expect.stringMatching(/^dim\. 29 nov\. 19h45.*Rendez-vous avec Ada Lovelace.*ACME$/),
    ])
  })

  it('opens a next exchange in the exchange’s panel', async () => {
    const call = planned('call', new Date(2026, 10, 20, 9, 0))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}`]: theDetail(call, { text: 'Relance du devis' }) })
    await showMyDay(aDayOf([], [call]))

    await userEvent.click(screen.getByRole('button', { name: /^ven\. 20 nov\. 9h00/ }))

    expect(await within(await screen.findByRole('dialog')).findByText('Relance du devis')).toBeInTheDocument()
  })

  it('strikes a cancelled exchange through', async () => {
    await showMyDay(
      aDayOf(
        [],
        [planned('meeting', new Date(2026, 10, 26, 11, 0), { status: 'cancelled', canceller: 'prospector' })],
      ),
    )

    const line = within(screen.getByRole('list', { name: 'À venir' })).getByRole('listitem')
    expect(within(line).getByText('Rendez-vous avec Ada Lovelace').closest('button')).toHaveClass(
      'line-through',
    )
    expect(within(line).getByText('jeu. 26 nov.').closest('time')).toHaveClass('line-through')
  })

  it('tells when nothing is planned today, and still shows the next exchange', async () => {
    await showMyDay(aDayOf([], [planned('meeting', new Date(2026, 10, 20, 9, 0))]))

    const hours = screen.getByRole('list', { name: 'Heures' }).parentElement as HTMLElement
    expect(within(hours).getByText('Rien de prévu aujourd’hui')).toBeInTheDocument()
    expect(
      within(screen.getByRole('list', { name: 'À venir' }))
        .getAllByRole('listitem')
        .map((line) => line.textContent),
    ).toEqual([expect.stringMatching(/^ven\. 20 nov\. 9h00.*Rendez-vous avec Ada Lovelace.*ACME$/)])
  })

  it('says nothing of an empty day when today holds an exchange', async () => {
    await showMyDay(aDayOf([planned('meeting', new Date(2026, 10, 13, 8, 0))]))

    expect(screen.queryByText('Rien de prévu aujourd’hui')).not.toBeInTheDocument()
  })

  it('tells when no appointment is to come, and offers to plan one', async () => {
    await showMyDay(aDayOf([planned('meeting', new Date(2026, 10, 13, 8, 0))]))

    const nothing = screen.getByText('Aucun rendez-vous à venir')
    expect(nothing.parentElement).toContainElement(
      screen.getByRole('button', { name: 'Planifier un échange' }),
    )
    expect(screen.queryByRole('list', { name: 'À venir' })).not.toBeInTheDocument()
  })

  it('tells when nothing is planned after the appointment to come in the hours shown', async () => {
    await showMyDay(aDayOf([planned('meeting', new Date(2026, 10, 13, 11, 0))]))

    expect(screen.getByText('Rien de prévu ensuite')).toBeInTheDocument()
    expect(screen.queryByText('Aucun rendez-vous à venir')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Planifier un échange' })).not.toBeInTheDocument()
  })

  it('keeps five hours, whatever the day holds', async () => {
    await showMyDay(aDayOf([planned('meeting', new Date(2026, 10, 13, 20, 0))]))

    const hours = screen.getByRole('list', { name: 'Heures' }).parentElement as HTMLElement
    expect(hours.style.getPropertyValue('--hours')).toBe('5')
  })

  it('draws the line of now in the day’s last hours, late in the evening', async () => {
    vi.setSystemTime(new Date(2026, 10, 13, 22, 30))
    await showMyDay(aDayOf([]))

    expect(placeOf(screen.getByLabelText('Maintenant'), '--now')).toBe(3.5)
  })
})
