import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { Toaster } from '@/shared/ui/sonner'
import { UNDO_TOAST_DURATION_MS } from '@/shared/ui/undo-toast'
import { myAccountIs } from '@/test/my-account'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { chooseTheShortcut } from '@/test/sales-date-picker'
import type { ProspectPlace } from '../prospect-holidays'
import { type ExchangeDetail, exchangeQuery, googleSyncQuery, organizationsOfContactQuery } from '../queries'
import { ExchangeDetailSheet } from './exchange-detail'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

/** The toaster follows the system's theme, which jsdom does not provide. */
vi.hoisted(() => {
  window.matchMedia = (query: string) =>
    ({
      matches: false,
      media: query,
      addEventListener: () => undefined,
      removeEventListener: () => undefined,
    }) as unknown as MediaQueryList
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const EXCHANGE = '0190a1c0-0000-7000-8000-000000000010'
const ADA = '0190a1c0-0000-7000-8000-000000000001'
const ACME = '0190a1c0-0000-7000-8000-000000000002'
const self = { href: `/api/exchanges/${EXCHANGE}`, method: 'GET' }
const ITS_TIME_HAS_COME = '2026-11-10T13:00:00+00:00'
/** A moment before the planned exchange's moment. An exchange moved to its own moment is still to come. */
const BEFORE_ITS_MOMENT = '2026-11-16T09:00:00+00:00'
/** A moment still to come whatever the day of the tests: the exchange moves to it. */
const IN_THE_FUTURE = '2099-11-17T13:00:00+00:00'
const handling = {
  markDone: { href: `${self.href}/done`, method: 'POST' },
  markMissed: { href: `${self.href}/missed`, method: 'POST' },
  move: { href: `${self.href}/moment`, method: 'PATCH' },
  cancel: { href: `${self.href}/cancellation`, method: 'POST' },
}

const attachFile = { href: `${self.href}/attachments`, method: 'POST' }
/** The card of the interlocutor the exchange is with. */
const interlocutor = { href: `/api/contacts/${ADA}`, method: 'GET' }

const aPlannedExchange = (exchange: Partial<ExchangeDetail>): ExchangeDetail => ({
  revision: 1,
  id: EXCHANGE,
  interlocutor: { kind: 'person', id: ADA, name: 'Ada Lovelace', presence: 'present' },
  channel: 'videoCall',
  linkAwaited: false,
  direction: 'outbound',
  canceller: null,
  occurredAt: '2026-11-17T13:00:00+00:00',
  status: 'planned',
  durationInMinutes: 30,
  text: 'Démonstration',
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [],
  noted: { at: '2026-11-13T09:00:00+00:00', by: { name: { firstName: 'Michel', lastName: 'Maier' } } },
  corrected: null,
  redacted: null,
  attachments: [],
  hiddenAttachments: 0,
  opportunities: [],
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self, ...handling, interlocutor },
  ...exchange,
})

/** The exchange's detail, with Ada's organizations at the places given. */
async function renderTheDetail(exchange: ExchangeDetail, placesOfAda: ProspectPlace[] = []) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  queryClient.setQueryData(exchangeQuery(exchange.id).queryKey, exchange)
  queryClient.setQueryData(organizationsOfContactQuery(ADA).queryKey, organizationsAt(placesOfAda))
  queryClient.setQueryData(googleSyncQuery(exchange.id).queryKey, { sync: null, _links: { self } })
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <ExchangeDetailSheet exchangeId={exchange.id} onClose={vi.fn()} />
      <Toaster />
    </QueryClientProvider>,
  )
  return userEvent.setup({
    advanceTimers: (delay) => {
      if (vi.isFakeTimers()) {
        vi.advanceTimersByTime(delay)
      }
    },
    pointerEventsCheck: 0,
  })
}

/**
 * The requests that the API received for the gestures: their method, their path and their body. Reading the push into
 * Google again, while a gesture's reactions run, is not a gesture.
 */
type Sent = [method: string, path: string, body: Record<string, unknown> | null]

/**
 * A gesture changes something: the reads around it, its push into Google or my planned exchanges, are left out. So is
 * a file the browser sends to the storage, which is not the API.
 */
const isAGesture = ([request]: Parameters<typeof globalThis.fetch>) =>
  request instanceof Request && request.method !== 'GET'

async function requestsToTheApi(): Promise<Sent[]> {
  return Promise.all(
    theApi.mock.calls.filter(isAGesture).map(async ([request]): Promise<Sent> => {
      const sent = request as Request
      const body = await sent.clone().text()
      return [sent.method, new URL(sent.url).pathname, body === '' ? null : JSON.parse(body)]
    }),
  )
}

/** Each gesture the API received by a request that outlives its page, by its method and its path. */
const theGesturesKeptAlive = () =>
  theApi.mock.calls
    .filter(isAGesture)
    .map(([request]) => request as Request)
    .filter((request) => request.keepalive)
    .map((request) => `${request.method} ${new URL(request.url).pathname}`)

/** A reload, a closed tab or another address: the browser tells the page it leaves. */
function thePageLeaves() {
  act(() => {
    window.dispatchEvent(new PageTransitionEvent('pagehide'))
  })
}

/** What the API was asked to attach to the exchange once the storage received the file. */
async function joinedToTheExchange() {
  const joining = theApi.mock.calls
    .map(([request]) => request)
    .find((request) => request instanceof Request && request.url.endsWith('/attachments')) as
    | Request
    | undefined
  return joining && JSON.parse(await joining.clone().text())
}

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

describe('handling a planned exchange', () => {
  it('offers only what its links offer: before its time, moving or cancelling it', async () => {
    await renderTheDetail(
      aPlannedExchange({ _links: { self, move: handling.move, cancel: handling.cancel } }),
    )

    expect(screen.getByRole('button', { name: 'Déplacer' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Annuler l’échange' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Fait' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Manqué' })).not.toBeInTheDocument()
  })

  it('marks it done with its report written from its agenda, then offers to plan what follows on its channel', async () => {
    const exchange = aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME })
    theApiAnswersTheReport(exchange)
    const user = await renderTheDetail(exchange)

    await user.click(screen.getByRole('button', { name: 'Fait' }))
    const report = screen.getByLabelText(/Ce qui s’est dit/)
    expect(report).toHaveValue('Démonstration')
    await user.clear(report)
    await user.type(report, 'Mission de 3 mois en mars')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText(/Planifier la suite avec ce même interlocuteur/)).toBeInTheDocument()
    expect(await requestsToTheApi()).toEqual([
      [
        'POST',
        `/api/exchanges/${EXCHANGE}/done`,
        { occurredAt: '2026-11-10T13:00:00.000Z', text: 'Mission de 3 mois en mars' },
      ],
    ])
    await user.click(screen.getByRole('button', { name: 'Planifier la suite' }))
    expect(screen.getByLabelText('Visio')).toBeChecked()
  })

  it('lets what follows be left in a click', async () => {
    const exchange = aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME })
    theApiAnswersTheReport(exchange)
    const user = await renderTheDetail(exchange)

    await user.click(screen.getByRole('button', { name: 'Fait' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
    await user.click(await screen.findByRole('button', { name: 'Plus tard' }))

    expect(screen.getByText('Visio, À mon initiative')).toBeInTheDocument()
  })

  it('proposes its current duration when it moves', async () => {
    const user = await renderTheDetail(aPlannedExchange({ durationInMinutes: 45 }))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))

    expect(screen.getByLabelText('Durée')).toHaveValue(45)
  })

  it('presses the usual duration it lasts when it moves', async () => {
    const user = await renderTheDetail(aPlannedExchange({ durationInMinutes: 30 }))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))

    expect(screen.getByRole('button', { name: '30 min' })).toHaveAttribute('aria-pressed', 'true')
    expect(screen.getByRole('button', { name: '1 h' })).toHaveAttribute('aria-pressed', 'false')
  })

  it('moves it and changes its duration in one request', async () => {
    theApi.mockImplementation(async () =>
      Response.json(aPlannedExchange({ occurredAt: '2026-11-19T13:00:00+00:00' })),
    )
    const user = await renderTheDetail(aPlannedExchange({ durationInMinutes: 30 }))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))
    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: 'jeudi 19 novembre 2026' }))
    await user.click(screen.getByRole('button', { name: '14h00' }))
    await user.click(screen.getByRole('button', { name: '1 h' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await requestsToTheApi()).toEqual([
      [
        'PATCH',
        `/api/exchanges/${EXCHANGE}/moment`,
        { occurredAt: new Date(2026, 10, 19, 14, 0).toISOString(), durationInMinutes: 60 },
      ],
    ])
  })

  it('warns, while it moves, that its contact’s school zone is on holiday on the day chosen', async () => {
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: '2028-03-01T09:00:00+00:00' }), [
      { postalCode: '69002', city: 'Lyon', country: 'FR' },
    ])

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))

    expect(await screen.findByText('Lyon est en zone A, en vacances d’hiver ce jour-là.')).toBeInTheDocument()
  })

  it('refuses a move without a duration, sending nothing', async () => {
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: IN_THE_FUTURE }))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))
    await user.clear(screen.getByLabelText('Durée'))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() =>
      expect(screen.getByLabelText('Durée')).toHaveAccessibleDescription(
        'Une durée de 5 minutes à 8 heures.',
      ),
    )
    expect(theApi).not.toHaveBeenCalled()
  })

  it('clears the refusal of the duration once a quick duration is chosen', async () => {
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: IN_THE_FUTURE }))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))
    await user.clear(screen.getByLabelText('Durée'))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
    await waitFor(() =>
      expect(screen.getByLabelText('Durée')).toHaveAccessibleDescription(
        'Une durée de 5 minutes à 8 heures.',
      ),
    )
    await user.click(screen.getByRole('button', { name: '1 h' }))

    await waitFor(() =>
      expect(screen.getByLabelText('Durée')).not.toHaveAccessibleDescription(
        'Une durée de 5 minutes à 8 heures.',
      ),
    )
  })

  it('shows the refusal of the API under the duration it refuses', async () => {
    theApi.mockResolvedValue(
      Response.json(
        {
          type: 'about:blank',
          title: 'A planned exchange lasts from 5 minutes to 8 hours',
          status: 422,
          reason: 'durationOutOfRange',
          violations: [
            {
              propertyPath: 'duration',
              title: 'A planned exchange lasts from 5 minutes to 8 hours',
              reason: 'durationOutOfRange',
            },
          ],
        },
        { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: IN_THE_FUTURE }))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))
    await user.clear(screen.getByLabelText('Durée'))
    await user.type(screen.getByLabelText('Durée'), '540')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() =>
      expect(screen.getByLabelText('Durée')).toHaveAccessibleDescription(
        'Un échange planifié dure de 5 minutes à 8 heures.',
      ),
    )
    expect(await requestsToTheApi()).toEqual([
      [
        'PATCH',
        `/api/exchanges/${EXCHANGE}/moment`,
        { occurredAt: new Date(IN_THE_FUTURE).toISOString(), durationInMinutes: 540 },
      ],
    ])
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('moves it to another moment and keeps the duration it is not given', async () => {
    theApi.mockImplementation(async () =>
      Response.json(aPlannedExchange({ occurredAt: '2026-11-20T08:00:00+00:00' })),
    )
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))
    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: 'vendredi 20 novembre 2026' }))
    await user.click(screen.getByRole('button', { name: '9h00' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await requestsToTheApi()).toEqual([
      [
        'PATCH',
        `/api/exchanges/${EXCHANGE}/moment`,
        { occurredAt: new Date(2026, 10, 20, 9, 0).toISOString(), durationInMinutes: null },
      ],
    ])
  })

  it('marks it missed once its toast no longer lets it be taken back', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(Response.json(aPlannedExchange({ status: 'missed', _links: { self } })))
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Manqué' }))
    expect(await screen.findByText('Échange marqué manqué')).toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(await requestsToTheApi()).toEqual([['POST', `/api/exchanges/${EXCHANGE}/missed`, null]])
  })

  it('cancels it saying who called it off, unless its toast took it back', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Annuler l’échange' }))
    const dialog = await screen.findByRole('dialog', { name: /Annuler cet échange/ })
    await user.click(within(dialog).getByLabelText('Le contact'))
    await user.click(within(dialog).getByRole('button', { name: 'Annuler l’échange' }))
    const toast = (await screen.findByText('Échange annulé')).closest('li') as HTMLElement
    await user.click(within(toast).getByRole('button', { name: 'Annuler' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(theApi).not.toHaveBeenCalled()
  })

  it('sends who called it off once the toast is gone', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(Response.json(aPlannedExchange({ status: 'cancelled', _links: { self } })))
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Annuler l’échange' }))
    const dialog = await screen.findByRole('dialog', { name: /Annuler cet échange/ })
    await user.click(within(dialog).getByLabelText('Le contact'))
    await user.click(within(dialog).getByRole('button', { name: 'Annuler l’échange' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(await requestsToTheApi()).toEqual([
      ['POST', `/api/exchanges/${EXCHANGE}/cancellation`, { canceller: 'contact' }],
    ])
  })

  it('marks it missed at once when the page leaves before its toast closes, by a request that outlives the page', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(Response.json(aPlannedExchange({ status: 'missed', _links: { self } })))
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Manqué' }))
    await screen.findByText('Échange marqué manqué')
    thePageLeaves()

    await waitFor(() => expect(theGesturesKeptAlive()).toEqual([`POST /api/exchanges/${EXCHANGE}/missed`]))
  })

  it('cancels it at once, saying who called it off, when the page leaves before its toast closes', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(Response.json(aPlannedExchange({ status: 'cancelled', _links: { self } })))
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Annuler l’échange' }))
    const dialog = await screen.findByRole('dialog', { name: /Annuler cet échange/ })
    await user.click(within(dialog).getByLabelText('Le contact'))
    await user.click(within(dialog).getByRole('button', { name: 'Annuler l’échange' }))
    await screen.findByText('Échange annulé')
    thePageLeaves()

    await waitFor(() =>
      expect(theGesturesKeptAlive()).toEqual([`POST /api/exchanges/${EXCHANGE}/cancellation`]),
    )
    expect(await requestsToTheApi()).toEqual([
      ['POST', `/api/exchanges/${EXCHANGE}/cancellation`, { canceller: 'contact' }],
    ])
  })

  it('shows a cancelled exchange struck through, with who called it off', async () => {
    await renderTheDetail(aPlannedExchange({ status: 'cancelled', canceller: 'contact', _links: { self } }))

    expect(screen.getByText('Visio, Annulé')).toHaveClass('line-through')
    expect(screen.getByRole('time')).toHaveClass('line-through')
    expect(screen.getByText('Annulé par le contact')).toBeInTheDocument()
  })

  it('shows an exchange done neither struck through nor cancelled by anybody', async () => {
    await renderTheDetail(
      aPlannedExchange({ status: 'done', occurredAt: ITS_TIME_HAS_COME, _links: { self } }),
    )

    expect(screen.getByText('Visio, À mon initiative')).not.toHaveClass('line-through')
    expect(screen.getByRole('time')).not.toHaveClass('line-through')
    expect(screen.queryByText(/^Annulé par/)).not.toBeInTheDocument()
  })

  it('plans what follows with the contact it was with', async () => {
    const user = await renderTheReport(aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME }))

    await user.click(await screen.findByRole('button', { name: 'Planifier la suite' }))
    await chooseTheShortcut(user, 'Demain', 'Quand')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await expect.poll(planningSent).toMatchObject({ path: `/api/contacts/${ADA}/upcoming-exchanges` })
    expect(await screen.findByRole('button', { name: 'Supprimer' })).toBeInTheDocument()
  })

  it('warns, planning what follows, that the contact’s school zone is on holiday on the day proposed', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2027-02-08T08:00'))
    const user = await renderTheReport(aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME }), true, [
      { postalCode: '75015', city: 'Paris', country: 'FR' },
    ])

    await user.click(await screen.findByRole('button', { name: 'Planifier la suite' }))

    expect(
      await screen.findByText('Paris est en zone C, en vacances d’hiver ce jour-là.'),
    ).toBeInTheDocument()
  })

  it('plans what follows with the organization itself it was with', async () => {
    const user = await renderTheReport(
      aPlannedExchange({
        occurredAt: ITS_TIME_HAS_COME,
        interlocutor: { kind: 'organization', id: ACME, name: 'ACME', presence: null },
      }),
    )

    await user.click(await screen.findByRole('button', { name: 'Planifier la suite' }))
    await chooseTheShortcut(user, 'Demain', 'Quand')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await expect.poll(planningSent).toMatchObject({
      path: `/api/organizations/${ACME}/upcoming-exchanges`,
      body: { personId: null, exchange: { channel: 'videoCall' } },
    })
  })

  it('proposes nothing to follow with a forgotten contact', async () => {
    await renderTheReport(
      aPlannedExchange({
        occurredAt: ITS_TIME_HAS_COME,
        interlocutor: { kind: 'person', id: ADA, name: null, presence: 'forgotten' },
        _links: { self, ...handling },
      }),
    )

    expect(await screen.findByRole('button', { name: 'Supprimer' })).toBeInTheDocument()
    await theAnswersRead()
    expect(screen.queryByText(/Planifier la suite/)).not.toBeInTheDocument()
  })

  it('proposes nothing to follow when the interlocutor’s upcoming exchanges offer no planning', async () => {
    await renderTheReport(aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME }), false)

    expect(await screen.findByRole('button', { name: 'Supprimer' })).toBeInTheDocument()
    await theAnswersRead()
    expect(screen.queryByText(/Planifier la suite/)).not.toBeInTheDocument()
  })

  it('joins the files chosen with its report', async () => {
    const done = aPlannedExchange({ status: 'done', _links: { self, attachFile } })
    theApi.mockImplementation(async (request, init) => {
      if (!(request instanceof Request)) {
        return new Response(null, { status: 204 })
      }
      const path = new URL(request.url).pathname
      return path === '/api/uploads'
        ? Response.json({
            upload: 'an-upload',
            url: 'https://storage.test/upload',
            fields: {},
            heaviest: 10_000_000,
          })
        : Response.json(done, init)
    })
    const user = await renderTheDetail(
      aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME, _links: { self, ...handling, attachFile } }),
    )

    await user.click(screen.getByRole('button', { name: 'Fait' }))
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
    await user.upload(
      screen.getByLabelText('choisissez-les'),
      new File(['devis'], 'devis.pdf', { type: 'application/pdf' }),
    )
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await expect.poll(joinedToTheExchange).toEqual({ upload: 'an-upload', name: 'devis.pdf' })
  })

  it('joins the files chosen with its report, then plans what follows with the contact it was with', async () => {
    const planned = aPlannedExchange({
      occurredAt: ITS_TIME_HAS_COME,
      _links: { self, ...handling, attachFile, interlocutor },
    })
    const done = aPlannedExchange({ status: 'done', _links: { self, attachFile } })
    theApi.mockImplementation(async (input) => {
      if (!(input instanceof Request)) {
        return new Response(null, { status: 204 })
      }
      const path = new URL(input.url).pathname
      if (path === '/api/uploads') {
        return Response.json({
          upload: 'an-upload',
          url: 'https://storage.test/upload',
          fields: {},
          heaviest: 10_000_000,
        })
      }
      if (input.method === 'GET' && path.endsWith('/upcoming-exchanges')) {
        return Response.json(theUpcomingExchangesAt(path, true))
      }
      if (path.endsWith('/upcoming-exchanges')) {
        return Response.json({ items: [], _links: { self } }, { status: 201 })
      }
      return Response.json(done)
    })
    const user = await renderTheDetail(planned)

    await user.click(screen.getByRole('button', { name: 'Fait' }))
    await user.upload(
      screen.getByLabelText('choisissez-les'),
      new File(['devis'], 'devis.pdf', { type: 'application/pdf' }),
    )
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
    await user.click(await screen.findByRole('button', { name: 'Planifier la suite' }))
    await chooseTheShortcut(user, 'Demain', 'Quand')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await expect.poll(joinedToTheExchange).toEqual({ upload: 'an-upload', name: 'devis.pdf' })
    await expect.poll(planningSent).toMatchObject({
      path: `/api/contacts/${ADA}/upcoming-exchanges`,
      body: { channel: 'videoCall' },
    })
  })

  it('offers no files in the report of an exchange that offers to attach none', async () => {
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME }))

    await user.click(screen.getByRole('button', { name: 'Fait' }))

    expect(screen.getByLabelText(/Ce qui s’est dit/)).toBeInTheDocument()
    expect(screen.queryByLabelText('choisissez-les')).not.toBeInTheDocument()
  })

  it('writes the report of an exchange without agenda from nothing', async () => {
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME, text: null }))

    await user.click(screen.getByRole('button', { name: 'Fait' }))

    expect(screen.getByLabelText(/Ce qui s’est dit/)).toHaveValue('')
  })

  it('shows the refusal of the API on the moment of the report', async () => {
    theApi.mockResolvedValue(
      Response.json(
        {
          type: 'about:blank',
          title: 'A logged exchange cannot be in the future',
          status: 422,
          violations: [
            {
              propertyPath: 'occurredAt',
              title: 'A logged exchange cannot be in the future',
              reason: 'exchangeInTheFuture',
            },
          ],
        },
        { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME }))

    await user.click(screen.getByRole('button', { name: 'Fait' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('Un échange ne peut pas être dans le futur.')).toBeInTheDocument()
    expect(screen.queryByText(/Planifier la suite/)).not.toBeInTheDocument()
  })

  it('reports the moment it really took place, chosen in the sales date picker with no shortcut', async () => {
    const exchange = aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME })
    theApiAnswersTheReport(exchange)
    const user = await renderTheDetail(exchange)

    await user.click(screen.getByRole('button', { name: 'Fait' }))
    await user.click(screen.getByLabelText('Moment'))
    expect(screen.queryByRole('group', { name: 'Raccourcis' })).not.toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'lundi 9 novembre 2026' }))
    await user.click(screen.getByRole('button', { name: '15h00' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText(/Planifier la suite avec ce même interlocuteur/)).toBeInTheDocument()
    expect(await requestsToTheApi()).toEqual([
      [
        'POST',
        `/api/exchanges/${EXCHANGE}/done`,
        { occurredAt: '2026-11-09T15:00:00.000Z', text: 'Démonstration' },
      ],
    ])
  })

  it('refuses a report in the future, sending nothing', async () => {
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME }))

    await user.click(screen.getByRole('button', { name: 'Fait' }))
    await user.click(screen.getByLabelText('Moment'))
    await user.click(screen.getByRole('button', { name: 'jeudi 19 novembre 2026' }))
    await user.click(screen.getByRole('button', { name: '16h00' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('Un échange ne peut pas être dans le futur.')).toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
  })

  it('goes back to the exchange when the report or the move is left', async () => {
    const user = await renderTheDetail(aPlannedExchange({ occurredAt: ITS_TIME_HAS_COME }))

    const sheet = screen.getByRole('dialog', { name: 'Échange' })

    await user.click(within(sheet).getByRole('button', { name: 'Fait' }))
    await user.click(within(sheet).getByRole('button', { name: 'Annuler' }))
    await user.click(within(sheet).getByRole('button', { name: 'Déplacer' }))
    await user.click(within(sheet).getByRole('button', { name: 'Annuler' }))

    expect(screen.getByRole('button', { name: 'Fait' })).toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
  })

  it('moves it by a shortcut, then goes back to the exchange', async () => {
    theApi.mockImplementation(async () => Response.json(aPlannedExchange({})))
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
    await chooseTheShortcut(user, '+1 semaine', 'Quand')
    expect(screen.getByLabelText('Quand')).toHaveTextContent('mer. 25 nov. · 9h00')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByRole('button', { name: 'Déplacer' })).toBeInTheDocument()
    expect(await requestsToTheApi()).toHaveLength(1)
  })

  it('refuses a move into the past, sending nothing', async () => {
    theApi.mockImplementation(async () => Response.json({ items: [] }))
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))
    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: 'lundi 16 novembre 2026' }))
    await user.click(screen.getByRole('button', { name: '9h00' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('Un échange planifié est dans le futur.')).toBeInTheDocument()
    expect(await requestsToTheApi()).toEqual([])
  })

  it('tells the refusal of the API when the exchange no longer moves', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true, now: new Date(BEFORE_ITS_MOMENT) })
    theApi.mockResolvedValue(
      Response.json(
        {
          type: 'about:blank',
          title: 'Only an upcoming exchange can change',
          status: 409,
          reason: 'notUpcoming',
        },
        { status: 409, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Déplacer' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(/Cet échange n’est plus à venir/)
  })

  it('asks first, saying it stays struck through, offering who called it off, and keeps it on « Garder l’échange »', async () => {
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Annuler l’échange' }))
    const dialog = await screen.findByRole('dialog', { name: /Annuler cet échange/ })
    expect(dialog).toHaveAccessibleDescription('Il restera barré dans la timeline.')
    expect(
      within(within(dialog).getByRole('group', { name: /^Qui annule/ }))
        .getAllByRole('radio')
        .map((choice) => choice.closest('label')?.textContent),
    ).toEqual(['Ne pas préciser', 'Moi', 'Le contact'])
    await user.click(within(dialog).getByRole('button', { name: 'Garder l’échange' }))

    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: /Annuler cet échange/ })).not.toBeInTheDocument(),
    )
    expect(theApi).not.toHaveBeenCalled()
  })

  it('cancels it on Enter, without saying who called it off, the focus on « Annuler l’échange » as it asks', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(Response.json(aPlannedExchange({ status: 'cancelled', _links: { self } })))
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Annuler l’échange' }))
    await screen.findByRole('dialog', { name: /Annuler cet échange/ })
    await user.keyboard('{Enter}')
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(await requestsToTheApi()).toEqual([
      ['POST', `/api/exchanges/${EXCHANGE}/cancellation`, { canceller: null }],
    ])
  })

  it('cancels it without saying who called it off, the choice by default, the dialog closed', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(Response.json(aPlannedExchange({ status: 'cancelled', _links: { self } })))
    const user = await renderTheDetail(aPlannedExchange({}))

    await user.click(screen.getByRole('button', { name: 'Annuler l’échange' }))
    const dialog = await screen.findByRole('dialog', { name: /Annuler cet échange/ })
    expect(within(dialog).getByLabelText('Ne pas préciser')).toBeChecked()
    await user.click(within(dialog).getByRole('button', { name: 'Annuler l’échange' }))
    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: /Annuler cet échange/ })).not.toBeInTheDocument(),
    )
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(await requestsToTheApi()).toEqual([
      ['POST', `/api/exchanges/${EXCHANGE}/cancellation`, { canceller: null }],
    ])
  })
})

/** ACME at each place given, as the API lists a contact's organizations. */
const organizationsAt = (places: ProspectPlace[]) => ({
  items: places.map((place) => ({
    id: ACME,
    name: 'ACME',
    logo: null,
    ...place,
    _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
  })),
})

/** Leaves the page the time to act on the answers it was given. */
const theAnswersRead = () => new Promise((resolve) => setTimeout(resolve, 50))

/** The planning that the API received, among the readings of the exchanges it overlaps. */
async function planningSent() {
  const planning = (await requestsToTheApi()).find(
    ([method, path]) => method === 'POST' && path.endsWith('/upcoming-exchanges'),
  )
  return planning && { path: planning[1], body: planning[2] }
}

/** The interlocutor's upcoming exchanges, which offer to plan one with them, or not. */
const theUpcomingExchangesAt = (path: string, offerPlanning: boolean) => ({
  items: [],
  _links: {
    self: { href: path, method: 'GET' },
    ...(offerPlanning && { planExchange: { href: path, method: 'POST' } }),
  },
})

/** Where the API serves the upcoming exchanges with the contact or the organization itself. */
const upcomingExchangesWith = ({ kind, id }: ExchangeDetail['interlocutor']) =>
  kind === 'person' ? `/api/contacts/${id}/upcoming-exchanges` : `/api/organizations/${id}/upcoming-exchanges`

/** The API answers the gesture, the interlocutor's upcoming exchanges, then a planning. */
function theApiAnswersTheReport(exchange: ExchangeDetail, offerPlanning = true) {
  const withTheInterlocutor = upcomingExchangesWith(exchange.interlocutor)
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const path = new URL(request.url).pathname
    if (path.endsWith('/done')) {
      return Response.json({
        ...exchange,
        status: 'done',
        _links: { self, eraseExchange: { href: self.href, method: 'DELETE' } },
      })
    }
    if (request.method === 'GET' && path.endsWith('/upcoming-exchanges')) {
      return Response.json(theUpcomingExchangesAt(path, offerPlanning && path === withTheInterlocutor))
    }
    return Response.json({ items: [], _links: { self } }, { status: 201 })
  })
}

/** Saves the exchange's report as it was planned. */
async function renderTheReport(
  exchange: ExchangeDetail,
  offerPlanning = true,
  placesOfAda: ProspectPlace[] = [],
) {
  theApiAnswersTheReport(exchange, offerPlanning)
  const user = await renderTheDetail(exchange, placesOfAda)
  await user.click(screen.getByRole('button', { name: 'Fait' }))
  await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

  return user
}
