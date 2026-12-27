import { MutationCache, QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, fireEvent, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { type ReactNode, Suspense } from 'react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { queryClient as theAppQueryClient } from '@/app/query-client'
import { useKeysReadBy } from '@/shared/hooks/use-shortcuts'
import { CardWithKeys } from '@/shared/ui/card-with-keys'
import { Toaster } from '@/shared/ui/sonner'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { UNDO_TOAST_DURATION_MS } from '@/shared/ui/undo-toast'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { OpenedExchange } from '../../components/opened-exchange'
import type { ExchangeDetail } from '../../queries'
import {
  type ExchangesToProcess,
  type ExchangeToProcess,
  exchangesToProcessQuery,
  type ToDoToProcess,
} from '../queries'
import { ExchangesToProcessCard } from './exchanges-to-process-card'
import { ToProcessCount } from './to-process-count'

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

/** Friday 13 November 2026, 10:00 in the browser's time zone. */
const NOW = new Date(2026, 10, 13, 10, 0)
const ADA = '0190a1c0-0000-7000-8000-00000000a000'
const ACME = '0190a1c0-0000-7000-8000-00000000ac00'
const TO_PROCESS = '/api/me/exchanges-to-process'

let lastId = 0
const nextId = () => `0190a1c0-0000-7000-8000-${String(++lastId).padStart(12, '0')}`

/** An ended exchange planned with ACME's Ada Lovelace, handled from the list as the API offers it. */
function ended(channel: ExchangeToProcess['exchange']['channel'], occurredAt: Date): ExchangeToProcess {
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
      _links: {
        self: { href: `/api/exchanges/${id}`, method: 'GET' },
        move: { href: `/api/exchanges/${id}/moment`, method: 'PATCH' },
        markDone: { href: `/api/exchanges/${id}/done`, method: 'POST' },
        markMissed: { href: `/api/exchanges/${id}/missed`, method: 'POST' },
        cancel: { href: `/api/exchanges/${id}/cancellation`, method: 'POST' },
      },
    },
    interlocutor: { kind: 'person', id: ADA, name: 'Ada Lovelace', presence: 'present' },
    organization: {
      id: ACME,
      name: 'ACME',
      _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
    },
  }
}

const theDetail = (item: ExchangeToProcess): ExchangeDetail => ({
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
  _links: { ...item.exchange._links, interlocutor: { href: `/api/contacts/${ADA}`, method: 'GET' } },
})

const toProcess = (
  items: ExchangeToProcess[],
  toDos: ExchangesToProcess['toDos'] = [],
  contactsToAttach: ExchangesToProcess['contactsToAttach'] = [],
): ExchangesToProcess => ({
  items,
  toDos,
  contactsToAttach,
  toFollowUp: 0,
  sleepingOpportunities: 0,
  _links: { self: { href: TO_PROCESS, method: 'GET' } },
})

/** Ada Lovelace's upcoming exchanges, which offer to plan what follows with her. */
const UPCOMING_WITH_ADA = `/api/contacts/${ADA}/upcoming-exchanges`

/** Each exchange's detail, or another answer, by its path. The list read again, as `readAgain` gives it. An empty timeline for anything else. */
function theApiAnswers(details: Record<string, object> = {}, readAgain: ExchangeToProcess[] = []) {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL((input as Request).url)
    if (pathname === TO_PROCESS) return Response.json(toProcess(readAgain))
    return Response.json(details[pathname] ?? { items: [], _links: {} })
  })
}

const sent = (method: string) =>
  theApi.mock.calls
    .map(([request]) => request as Request)
    .filter((request) => request.method === method)
    .map((request) => new URL(request.url).pathname)

/** Grace Hopper, who had a meeting with me and waits to be attached. */
function aContactToAttach(): ExchangesToProcess['contactsToAttach'][number] {
  return {
    id: ADA,
    name: { firstName: 'Grace', lastName: 'Hopper' },
    email: 'grace@acme.fr',
    lastMeetingAt: NOW.toISOString(),
    erasableFrom: new Date(2026, 11, 13).toISOString(),
    _links: { self: { href: `/api/contacts/${ADA}`, method: 'GET' } },
  }
}

/** A to-do of mine for Ada Lovelace, to tick off, `daysOverdue` days after its day, at `dueAt` when given. */
function aToDoToProcess(
  text: string,
  dueOn: string,
  daysOverdue: number,
  dueAt: string | null = null,
): ToDoToProcess {
  const id = nextId()
  return {
    toDo: {
      id,
      text,
      dueOn,
      dueAt,
      doneAt: null,
      heldBy: { name: { firstName: 'Grace', lastName: 'Hopper' } },
      contact: { id: ADA, name: { firstName: 'Ada', lastName: 'Lovelace' } },
      _links: {
        self: { href: `/api/to-dos/${id}`, method: 'GET' },
        tickOff: { href: `/api/to-dos/${id}/done`, method: 'POST' },
      },
    },
    daysOverdue,
  }
}

function aQueryClientWith(
  items: ExchangeToProcess[],
  toDos: ToDoToProcess[] = [],
  contactsToAttach: ExchangesToProcess['contactsToAttach'] = [],
) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY, retry: false } },
    mutationCache: new MutationCache(theAppQueryClient.getMutationCache().config),
  })
  mySalesCalendarIs(queryClient)
  queryClient.setQueryData(exchangesToProcessQuery().queryKey, toProcess(items, toDos, contactsToAttach))
  return queryClient
}

async function showTheCard(
  items: ExchangeToProcess[],
  toDos: ToDoToProcess[] = [],
  contactsToAttach: ExchangesToProcess['contactsToAttach'] = [],
  beside: ReactNode = null,
) {
  const queryClient = aQueryClientWith(items, toDos, contactsToAttach)
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <TooltipProvider>
        {beside}
        <Suspense>
          <ExchangesToProcessCard
            toDoLine={({ toDo, daysOverdue }, onTickedOff, onLeave) => (
              <>
                <button type="button" aria-label={`Supprimer ${toDo.text}`} onClick={() => left(onLeave())} />
                <button
                  type="button"
                  aria-keyshortcuts="F"
                  onClick={() => {
                    pressed('Fait', toDo.id)
                    onTickedOff()
                  }}
                >
                  {`${toDo.text}, en retard de ${daysOverdue}`}
                </button>
                <button
                  type="button"
                  aria-keyshortcuts="R"
                  aria-label="Reporter"
                  onClick={() => pressed('Reporter', toDo.id)}
                />
              </>
            )}
            contactToAttachLine={(contact) => <p>{`${contact.name.firstName} à rattacher`}</p>}
            addAToDo={<button type="button">Ajouter une action</button>}
          />
        </Suspense>
      </TooltipProvider>
      <OpenedExchange contactSummary={(id) => <p>{`Résumé du contact ${id}`}</p>} />
      <Toaster />
    </QueryClientProvider>,
  )
  return queryClient
}

/** Another card on the page whose components read keys, as the day's agenda does. */
function AnotherCardWithKeys() {
  return (
    <CardWithKeys>
      <ReadsKeys />
      <button type="button">Dans une autre carte</button>
    </CardWithKeys>
  )
}

function ReadsKeys() {
  useKeysReadBy(
    () => undefined,
    () => undefined,
  )
  return null
}

/** Lets time run so that the toasts close. The user waits for them. */
function letTimeRun() {
  vi.useFakeTimers({ shouldAdvanceTime: true })
  vi.setSystemTime(NOW)
  return userEvent.setup({ advanceTimers: (delay) => vi.advanceTimersByTime(delay) })
}

/** Each gesture pressed on a to-do's line, with the to-do's id. */
const pressed = vi.fn<(gesture: 'Fait' | 'Reporter', id: string) => void>()

/** Each to-do's line that left, by the function that puts it back. */
const left = vi.fn<(back: () => void) => void>()

const theCard = () => screen.getByText('À traiter').closest('[data-slot="card"]') as HTMLElement

/** The queue's lines the card shows, without its key list. */
const theLinesShown = () => within(screen.getByRole('list', { name: 'À traiter' })).getAllByRole('listitem')

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(NOW)
  theApiAnswers()
})

afterEach(() => {
  vi.useRealTimers()
  vi.restoreAllMocks()
  theApi.mockReset()
  pressed.mockReset()
  left.mockReset()
})

describe('the exchanges to process on the dashboard', () => {
  it('lists the planned exchanges whose end has passed, the oldest first, with their moment, channel and contact', async () => {
    await showTheCard([
      ended('videoCall', new Date(2026, 10, 10, 14, 0)),
      ended('call', new Date(2026, 10, 13, 9, 0)),
    ])

    const lines = theLinesShown()
    expect(lines.map((line) => line.textContent)).toEqual([
      expect.stringMatching(/mar\. 10 nov\. 14h00.*Visio.*Ada Lovelace.*ACME/),
      expect.stringMatching(/ven\. 13 nov\. 9h00.*Appel.*Ada Lovelace.*ACME/),
    ])
    expect(
      within(lines[0] as HTMLElement)
        .getAllByRole('button')
        .map((button) => button.textContent?.trim()),
    ).toEqual(expect.arrayContaining(['Fait', 'Manqué', 'Annulé', 'Déplacer']))
  })

  it('shows the five most urgent lines, and counts them all', async () => {
    await showTheCard(
      Array.from({ length: 12 }, (_, day) => ended('call', new Date(2026, 10, 1 + day, 9, 0))),
    )

    expect(theLinesShown().map((line) => line.textContent)).toEqual([
      expect.stringMatching(/^dim\. 1 nov\. 9h00/),
      expect.stringMatching(/^lun\. 2 nov\. 9h00/),
      expect.stringMatching(/^mar\. 3 nov\. 9h00/),
      expect.stringMatching(/^mer\. 4 nov\. 9h00/),
      expect.stringMatching(/^jeu\. 5 nov\. 9h00/),
    ])
    expect(within(theCard()).getByText('12 éléments à traiter')).toHaveClass('sr-only')
  })

  it('unfolds the whole queue on « Voir tout (12) », and folds it back on « Réduire »', async () => {
    await showTheCard(
      Array.from({ length: 12 }, (_, day) => ended('call', new Date(2026, 10, 1 + day, 9, 0))),
    )

    await userEvent.click(within(theCard()).getByRole('button', { name: 'Voir tout (12)' }))
    expect(theLinesShown()).toHaveLength(12)

    await userEvent.click(within(theCard()).getByRole('button', { name: 'Réduire' }))
    expect(theLinesShown()).toHaveLength(5)
    expect(within(theCard()).getByRole('button', { name: 'Voir tout (12)' })).toBeInTheDocument()
  })

  it('offers no « Voir tout » while the five lines show everything', async () => {
    await showTheCard(Array.from({ length: 5 }, (_, day) => ended('call', new Date(2026, 10, 1 + day, 9, 0))))

    expect(within(theCard()).queryByRole('button', { name: /^Voir tout/ })).not.toBeInTheDocument()
  })

  it('puts each line on a row the list divides, without a frame of its own', async () => {
    await showTheCard(
      [ended('call', new Date(2026, 10, 13, 9, 0))],
      [aToDoToProcess('Relancer', '2026-11-09', 4)],
    )

    const list = screen.getByRole('list', { name: 'À traiter' })
    expect(list).toHaveClass('divide-y')
    const theCall = within(list)
      .getAllByRole('listitem')
      .find((line) => line.textContent?.includes('Appel'))
    expect(theCall).not.toHaveClass('border')
  })

  it('puts an exchange’s gestures in their columns: « Fait », « Déplacer », « Manqué », then « Annulé »', async () => {
    await showTheCard([ended('call', new Date(2026, 10, 13, 9, 0))])

    expect(
      [...theCard().querySelectorAll('[data-column]')].map((column) => [
        column.getAttribute('data-column'),
        column.textContent?.trim(),
      ]),
    ).toEqual([
      ['done', 'Fait'],
      ['move', 'Déplacer'],
      ['missed', 'Manqué'],
      ['last', 'Annulé'],
    ])
  })

  it('stays in place when nothing is to process, says so and offers to add a to-do', async () => {
    await showTheCard([])

    expect(within(theCard()).getByText('Tout est traité.')).toBeInTheDocument()
    expect(within(theCard()).getByRole('button', { name: 'Ajouter une action' })).toBeInTheDocument()
    expect(within(theCard()).queryByRole('list')).not.toBeInTheDocument()
    expect(theCard().querySelector('[data-slot="badge"]')).toBeNull()
    expect(theCard()).not.toHaveClass('border-warning')
  })

  it('marks one done from its report', async () => {
    const call = ended('call', new Date(2026, 10, 13, 9, 0))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}`]: theDetail(call) })
    await showTheCard([call])

    await userEvent.click(screen.getByRole('button', { name: 'Fait' }))

    expect(await within(await screen.findByRole('dialog')).findByText('Compte rendu')).toBeInTheDocument()
  })

  it('opens one on a click on its line', async () => {
    const call = ended('call', new Date(2026, 10, 13, 9, 0))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}`]: theDetail(call) })
    await showTheCard([call])

    await userEvent.click(screen.getByRole('button', { name: /Ada Lovelace/ }))

    expect(await screen.findByRole('dialog')).toBeInTheDocument()
    expect(within(screen.getByRole('dialog')).queryByText('Compte rendu')).not.toBeInTheDocument()
  })

  it('moves one from the form of its move', async () => {
    const call = ended('call', new Date(2026, 10, 13, 9, 0))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}`]: theDetail(call) })
    await showTheCard([call])

    await userEvent.click(screen.getByRole('button', { name: 'Déplacer' }))

    expect(
      await within(await screen.findByRole('dialog')).findByText('Déplacer l’échange'),
    ).toBeInTheDocument()
  })

  it('takes a line away at once when marked missed, the gesture sent once its toast no longer takes it back', async () => {
    const user = letTimeRun()
    const call = ended('call', new Date(2026, 10, 13, 9, 0))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}/missed`]: theDetail(call) })
    await showTheCard([call])

    await user.click(screen.getByRole('button', { name: 'Manqué' }))

    expect(await screen.findByText('Échange marqué manqué')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Ada Lovelace/ })).not.toBeInTheDocument()
    expect(sent('POST')).toEqual([])
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    await waitFor(() => expect(sent('POST')).toEqual([`/api/exchanges/${call.exchange.id}/missed`]))
  })

  it('cancels one once its toast no longer takes it back', async () => {
    const user = letTimeRun()
    const call = ended('call', new Date(2026, 10, 13, 9, 0))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}/cancellation`]: theDetail(call) })
    await showTheCard([call])

    await user.click(screen.getByRole('button', { name: 'Annulé' }))
    await screen.findByRole('dialog', { name: /^Annuler cet échange/ })
    await user.keyboard('{Enter}')

    expect(await screen.findByText('Échange annulé')).toBeInTheDocument()
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    await waitFor(() => expect(sent('POST')).toEqual([`/api/exchanges/${call.exchange.id}/cancellation`]))
  })

  it('gives a line back when its toast takes the gesture back', async () => {
    const user = letTimeRun()
    await showTheCard([ended('call', new Date(2026, 10, 13, 9, 0))])

    await user.click(screen.getByRole('button', { name: 'Manqué' }))
    /** The earlier tests' toasts are still leaving the toaster that all the tests share. The newest comes first. */
    const toasts = await screen.findAllByText('Échange marqué manqué')
    const toast = toasts[0]?.closest('[data-sonner-toast]') as HTMLElement
    await user.click(within(toast).getByRole('button', { name: 'Annuler' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(screen.getByRole('button', { name: /Ada Lovelace/ })).toBeInTheDocument()
    expect(sent('POST')).toEqual([])
  })

  it('gives a line back when its gesture is refused', async () => {
    const user = letTimeRun()
    const call = ended('call', new Date(2026, 10, 13, 9, 0))
    theApi.mockImplementation(async () =>
      Response.json(
        { type: 'about:blank', title: 'Refused', status: 409, reason: 'notPossibleInItsState' },
        { status: 409, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    await showTheCard([call])

    await user.click(screen.getByRole('button', { name: 'Manqué' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    await waitFor(() => expect(sent('POST')).toEqual([`/api/exchanges/${call.exchange.id}/missed`]))
    expect(await screen.findByRole('button', { name: /Ada Lovelace/ })).toBeInTheDocument()
  })

  it('tells that everything is up to date once the last one is processed', async () => {
    const user = letTimeRun()
    const call = ended('call', new Date(2026, 10, 13, 9, 0))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}/missed`]: theDetail(call) }, [])
    await showTheCard([call])

    await user.click(screen.getByRole('button', { name: 'Manqué' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(await screen.findByText('Tout est à jour 🎉')).toBeInTheDocument()
    await waitFor(() => expect(within(theCard()).getByText('Tout est traité.')).toBeInTheDocument())
  })
})

describe('the queue of what is to process', () => {
  it('lists everything in one queue: the late ones first, the oldest first, then today by hour, then the contacts', async () => {
    await showTheCard(
      [ended('call', new Date(2026, 10, 12, 14, 30))],
      [
        aToDoToProcess('Envoyer mon CV', '2026-11-13', 0, '11:00'),
        aToDoToProcess('Relancer', '2026-11-09', 4),
      ],
      [aContactToAttach()],
    )

    const lines = theLinesShown()
    expect(lines.map((line) => line.textContent)).toEqual([
      'Relancer, en retard de 4',
      expect.stringMatching(/jeu\. 12 nov\. 14h30.*Appel.*Ada Lovelace/),
      'Envoyer mon CV, en retard de 0',
      'Grace à rattacher',
    ])
  })

  it('counts what is to process beside its title', async () => {
    await showTheCard(
      [ended('call', new Date(2026, 10, 12, 14, 30))],
      [aToDoToProcess('Relancer', '2026-11-09', 4)],
      [aContactToAttach()],
    )

    const title = theCard().querySelector('[data-slot="card-title"]') as HTMLElement
    expect(within(title).getByText('3')).toHaveAttribute('aria-hidden', 'true')
    expect(within(title).getByText('3 éléments à traiter')).toHaveClass('sr-only')
  })

  it('counts one less at once when a line leaves', async () => {
    const user = letTimeRun()
    await showTheCard(
      [ended('call', new Date(2026, 10, 12, 14, 30))],
      [aToDoToProcess('Relancer', '2026-11-09', 4)],
    )

    await user.click(screen.getByRole('button', { name: 'Manqué' }))

    expect(within(theCard()).getByText('1 élément à traiter')).toHaveClass('sr-only')
  })

  it('takes a to-do’s line away at once when it leaves, counting one less, and gives it back when told', async () => {
    await showTheCard(
      [ended('call', new Date(2026, 10, 12, 14, 30))],
      [aToDoToProcess('Relancer', '2026-11-09', 4)],
    )

    await userEvent.click(screen.getByRole('button', { name: 'Supprimer Relancer' }))

    expect(screen.queryByRole('button', { name: /^Relancer/ })).not.toBeInTheDocument()
    expect(within(theCard()).getByText('1 élément à traiter')).toHaveClass('sr-only')
    act(() => left.mock.calls[0]?.[0]())
    expect(screen.getByRole('button', { name: /^Relancer/ })).toBeInTheDocument()
    expect(within(theCard()).getByText('2 éléments à traiter')).toHaveClass('sr-only')
  })

  it('folds a leaving line away, so that the lines below move up at once, and unfolds it when it comes back', async () => {
    await showTheCard(
      [ended('call', new Date(2026, 10, 12, 14, 30))],
      [aToDoToProcess('Relancer', '2026-11-09', 4)],
    )
    const theToDosLine = () =>
      screen.getByRole('button', { name: /^Relancer/, hidden: true }).closest('li') as HTMLElement

    await userEvent.click(screen.getByRole('button', { name: 'Supprimer Relancer' }))

    expect(theToDosLine()).toHaveClass('grid', 'grid-rows-[0fr]', 'opacity-0')
    expect(theToDosLine().firstElementChild).toHaveClass('min-h-0', 'overflow-hidden')
    expect(theToDosLine()).not.toHaveClass('fill-mode-forwards')
    act(() => left.mock.calls[0]?.[0]())
    expect(theToDosLine()).toHaveClass('grid', 'grid-rows-[1fr]')
    expect(theToDosLine()).not.toHaveClass('opacity-0')
  })

  it('brings the sixth line in at once when a gesture takes one of the five away', async () => {
    const user = letTimeRun()
    await showTheCard(Array.from({ length: 6 }, (_, day) => ended('call', new Date(2026, 10, 1 + day, 9, 0))))

    await user.click(within(theCard()).getAllByRole('button', { name: 'Manqué' })[0] as HTMLElement)

    expect(theLinesShown().map((line) => line.textContent?.slice(0, 12))).toEqual([
      'lun. 2 nov. ',
      'mar. 3 nov. ',
      'mer. 4 nov. ',
      'jeu. 5 nov. ',
      'ven. 6 nov. ',
    ])
  })

  it('takes a call away and counts one less once it is marked done from its report', async () => {
    const call = ended('call', new Date(2026, 10, 12, 14, 30))
    const other = ended('videoCall', new Date(2026, 10, 13, 9, 0))
    theApiAnswers(
      {
        [`/api/exchanges/${call.exchange.id}`]: theDetail(call),
        [`/api/exchanges/${call.exchange.id}/done`]: theDetail(call),
        [UPCOMING_WITH_ADA]: {
          items: [],
          _links: {
            self: { href: UPCOMING_WITH_ADA, method: 'GET' },
            planExchange: { href: UPCOMING_WITH_ADA, method: 'POST' },
          },
        },
      },
      [other],
    )
    await showTheCard([call, other])

    await userEvent.click(within(theCard()).getAllByRole('button', { name: 'Fait' })[0] as HTMLElement)
    await userEvent.click(
      await within(await screen.findByRole('dialog')).findByRole('button', { name: 'Enregistrer' }),
    )
    await within(screen.getByRole('dialog')).findByText(/Planifier la suite avec ce même interlocuteur/)
    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(theLinesShown()).toHaveLength(1))
    expect(within(theCard()).getByText('1 élément à traiter')).toHaveClass('sr-only')
    expect(sent('POST')).toEqual([`/api/exchanges/${call.exchange.id}/done`])
  })
})

describe('the queue from the keyboard', () => {
  const theLines = theLinesShown
  const theActiveLines = () => theLines().filter((line) => line.getAttribute('aria-current') === 'true')

  /** An ended call, then a to-do due today. */
  const aCallThenAToDo = () =>
    showTheCard(
      [ended('call', new Date(2026, 10, 12, 14, 30))],
      [aToDoToProcess('Relancer', '2026-11-13', 0)],
    )

  it('makes the first line active as the card opens, outlined', async () => {
    await aCallThenAToDo()

    expect(theActiveLines()).toEqual([theLines()[0]])
    expect(theLines()[0]).toHaveClass('ring-2', 'ring-ring')
  })

  it('recalls in its header only the keys that move from line to line', async () => {
    await aCallThenAToDo()

    const reminder = within(theCard()).getByRole('list', { name: 'Touches de la carte' })
    expect(
      within(reminder)
        .getAllByRole('listitem')
        .map((group) => group.textContent),
    ).toEqual(['JKnaviguer'])
  })

  it('stops recalling its keys once a single line is left', async () => {
    await showTheCard([
      ended('call', new Date(2026, 10, 12, 14, 30)),
      ended('videoCall', new Date(2026, 10, 13, 9, 0)),
    ])

    await userEvent.keyboard('m')

    expect(within(theCard()).getByLabelText('Touches de la carte')).toHaveClass('invisible')
  })

  it('recalls no key in its header with a single line, and keeps the reminder’s place', async () => {
    await showTheCard([ended('call', new Date(2026, 10, 12, 14, 30))])

    const hidden = within(theCard()).getByLabelText('Touches de la carte')
    expect(hidden).toHaveAttribute('aria-hidden', 'true')
    expect(hidden).toHaveClass('invisible')
  })

  /** The key each button of a line answers. */
  const theKeysOf = (line: HTMLElement | undefined) =>
    within(line as HTMLElement)
      .getAllByRole('button', { name: /^(Fait|Manqué|Annulé|Déplacer)$/ })
      .map((button) => button.getAttribute('aria-keyshortcuts'))

  const twoCalls = () =>
    showTheCard([
      ended('call', new Date(2026, 10, 12, 14, 30)),
      ended('videoCall', new Date(2026, 10, 13, 9, 0)),
    ])

  it('names the keys of the active line’s buttons only', async () => {
    await twoCalls()

    expect(theKeysOf(theLines()[0])).toEqual(['F', 'R', 'M', 'X'])
    expect(theKeysOf(theLines()[1])).toEqual([null, null, null, null])
  })

  it('shows « Fait »’s key in its tooltip on the active line', async () => {
    await twoCalls()

    await userEvent.hover(within(theLines()[0] as HTMLElement).getByRole('button', { name: 'Fait' }))

    expect(await screen.findByRole('tooltip')).toHaveTextContent(/^FaitF$/)
  })

  it('names no key once another card is active', async () => {
    await showTheCard([ended('call', new Date(2026, 10, 12, 14, 30))], [], [], <AnotherCardWithKeys />)

    await userEvent.click(screen.getByRole('button', { name: 'Dans une autre carte' }))

    expect(theKeysOf(theLines()[0])).toEqual([null, null, null, null])
  })

  /** Three to-dos due today, each pressed by its own gestures. */
  const threeToDos = () => [
    aToDoToProcess('Relancer', '2026-11-13', 0, '08:00'),
    aToDoToProcess('Envoyer mon CV', '2026-11-13', 0, '09:00'),
    aToDoToProcess('Appel avec Avila', '2026-11-13', 0, '10:00'),
  ]

  const thePointerMovesOn = (line: HTMLElement | undefined, at: { clientX: number; clientY: number }) =>
    fireEvent.pointerMove(line as HTMLElement, at)

  it('makes the line the pointer moves on active, which then answers the keys', async () => {
    const toDos = threeToDos()
    await showTheCard([], toDos)

    thePointerMovesOn(theLines()[2], { clientX: 10, clientY: 90 })
    await userEvent.keyboard('f')

    expect(theActiveLines()).toEqual([theLines()[2]])
    expect(pressed.mock.calls).toEqual([['Fait', toDos[2]?.toDo.id]])
  })

  it('keeps the active line while the list scrolls under a pointer that does not move', async () => {
    await showTheCard([], threeToDos())
    thePointerMovesOn(theLines()[0], { clientX: 10, clientY: 10 })

    thePointerMovesOn(theLines()[1], { clientX: 10, clientY: 10 })

    expect(theActiveLines()).toEqual([theLines()[0]])
  })

  it('follows the pointer as it moves from line to line, even straight down', async () => {
    await showTheCard([], threeToDos())
    thePointerMovesOn(theLines()[0], { clientX: 10, clientY: 10 })

    thePointerMovesOn(theLines()[2], { clientX: 10, clientY: 90 })

    expect(theActiveLines()).toEqual([theLines()[2]])
  })

  it('makes the line pressed active, by a touch that moved no pointer first', async () => {
    await showTheCard([], threeToDos())

    fireEvent.pointerDown(theLines()[2] as HTMLElement)

    expect(theActiveLines()).toEqual([theLines()[2]])
  })

  it('makes the line that receives the focus active', async () => {
    await showTheCard([], threeToDos())

    act(() =>
      within(theLines()[1] as HTMLElement)
        .getByRole('button', { name: 'Reporter' })
        .focus(),
    )

    expect(theActiveLines()).toEqual([theLines()[1]])
  })

  it('follows the last gesture: J moves on from the line the pointer chose', async () => {
    await showTheCard([], threeToDos())
    thePointerMovesOn(theLines()[1], { clientX: 10, clientY: 50 })

    await userEvent.keyboard('j')

    expect(theActiveLines()).toEqual([theLines()[2]])
  })

  it('keeps the same line active when the list, read again, inserts a line above it', async () => {
    const toDos = threeToDos()
    const queryClient = await showTheCard([], toDos)
    await userEvent.keyboard('j')

    act(() =>
      queryClient.setQueryData(
        exchangesToProcessQuery().queryKey,
        toProcess([ended('call', new Date(2026, 10, 12, 14, 30))], toDos),
      ),
    )

    await waitFor(() => expect(theLines()).toHaveLength(4))
    expect(theActiveLines()).toEqual([theLines()[2]])
    expect(theLines()[2]).toHaveTextContent('Envoyer mon CV')
  })

  it('moves to the next line on J, and back on K', async () => {
    await aCallThenAToDo()

    await userEvent.keyboard('j')
    expect(theActiveLines()).toEqual([theLines()[1]])
    expect(theLines()[1]).toHaveClass('rounded-lg', 'ring-2', 'ring-ring')
    expect(theLines()[0]).not.toHaveClass('ring-2')

    await userEvent.keyboard('k')
    expect(theActiveLines()).toEqual([theLines()[0]])
  })

  it('stays on the last line on J, and on the first on K', async () => {
    await aCallThenAToDo()

    await userEvent.keyboard('jjj')
    expect(theActiveLines()).toEqual([theLines()[1]])

    await userEvent.keyboard('kkk')
    expect(theActiveLines()).toEqual([theLines()[0]])
  })

  it('stays on the fifth line on J, the last one shown', async () => {
    await showTheCard(Array.from({ length: 6 }, (_, day) => ended('call', new Date(2026, 10, 1 + day, 9, 0))))

    await userEvent.keyboard('jjjjj')

    expect(theActiveLines()).toEqual([theLines()[4]])
  })

  it('opens the active call on its report on F', async () => {
    const call = ended('call', new Date(2026, 10, 12, 14, 30))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}`]: theDetail(call) })
    await showTheCard([call])

    await userEvent.keyboard('f')

    expect(await within(await screen.findByRole('dialog')).findByText('Compte rendu')).toBeInTheDocument()
    expect(sent('POST')).toEqual([])
  })

  it('marks the active call missed on M, by one command once its toast no longer takes it back', async () => {
    const user = letTimeRun()
    const call = ended('call', new Date(2026, 10, 12, 14, 30))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}/missed`]: theDetail(call) })
    await showTheCard([call])

    await user.keyboard('m')

    expect(screen.queryByRole('button', { name: /Ada Lovelace/ })).not.toBeInTheDocument()
    expect(sent('POST')).toEqual([])
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    await waitFor(() => expect(sent('POST')).toEqual([`/api/exchanges/${call.exchange.id}/missed`]))
  })

  it('cancels the active call on X once confirmed with Enter, without saying who, by one command once its toast closes', async () => {
    const user = letTimeRun()
    const call = ended('call', new Date(2026, 10, 12, 14, 30))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}/cancellation`]: theDetail(call) })
    await showTheCard([call])

    await user.keyboard('x')
    await screen.findByRole('dialog', { name: /^Annuler cet échange/ })
    expect(theCard().querySelector('li[aria-hidden="true"]')).toBeNull()
    await user.keyboard('{Enter}')

    expect(screen.queryByRole('button', { name: /Ada Lovelace/ })).not.toBeInTheDocument()
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    await waitFor(() => expect(sent('POST')).toEqual([`/api/exchanges/${call.exchange.id}/cancellation`]))
  })

  it('opens the active call on its move on R', async () => {
    const call = ended('call', new Date(2026, 10, 12, 14, 30))
    theApiAnswers({ [`/api/exchanges/${call.exchange.id}`]: theDetail(call) })
    await showTheCard([call])

    await userEvent.keyboard('r')

    expect(
      await within(await screen.findByRole('dialog')).findByText('Déplacer l’échange'),
    ).toBeInTheDocument()
    expect(sent('PATCH')).toEqual([])
  })

  it('presses the active to-do’s « Fait » on F', async () => {
    const toDo = aToDoToProcess('Relancer', '2026-11-13', 0)
    await showTheCard([ended('call', new Date(2026, 10, 12, 14, 30))], [toDo])

    await userEvent.keyboard('jf')

    expect(pressed.mock.calls).toEqual([['Fait', toDo.toDo.id]])
  })

  it('presses the active to-do’s « Reporter » on R', async () => {
    const toDo = aToDoToProcess('Relancer', '2026-11-13', 0)
    await showTheCard([ended('call', new Date(2026, 10, 12, 14, 30))], [toDo])

    await userEvent.keyboard('jr')

    expect(pressed.mock.calls).toEqual([['Reporter', toDo.toDo.id]])
  })

  it('does nothing on a gesture’s key that the active line does not offer', async () => {
    const user = letTimeRun()
    const call = ended('call', new Date(2026, 10, 12, 14, 30))
    const { markMissed: _, ...links } = call.exchange._links
    await showTheCard([{ ...call, exchange: { ...call.exchange, _links: links } }])

    await user.keyboard('m')
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(within(theCard()).queryByRole('button', { name: 'Manqué' })).not.toBeInTheDocument()
    expect(theLines()[0]).not.toHaveAttribute('aria-hidden')
    expect(sent('POST')).toEqual([])
  })

  it('does nothing on a gesture’s key once nothing is left to process', async () => {
    await showTheCard([])

    await userEvent.keyboard('f')

    expect(sent('POST')).toEqual([])
  })

  it('makes the next line active once a gesture takes the active one away', async () => {
    const user = letTimeRun()
    await aCallThenAToDo()

    await user.keyboard('m')

    expect(theActiveLines()).toEqual([theLines()[0]])
    expect(theLines()[0]).toHaveTextContent('Relancer')
  })

  it('makes the line before active once a gesture takes the last one away', async () => {
    const user = letTimeRun()
    await showTheCard([
      ended('call', new Date(2026, 10, 12, 14, 30)),
      ended('videoCall', new Date(2026, 10, 13, 9, 0)),
    ])

    await user.keyboard('jm')

    expect(theActiveLines()).toEqual([theLines()[0]])
    expect(theLines()[0]).toHaveTextContent('Appel')
  })
})

describe('the count of the exchanges to process in the menu', () => {
  async function showTheCount(items: ExchangeToProcess[], toDos: ToDoToProcess[] = []) {
    await renderInARouter(
      <QueryClientProvider client={aQueryClientWith(items, toDos)}>
        <ToProcessCount />
      </QueryClientProvider>,
    )
  }

  it('counts the contacts to attach among what is left to process (ADR 0146)', async () => {
    await renderInARouter(
      <QueryClientProvider client={aQueryClientWith([], [], [aContactToAttach()])}>
        <ToProcessCount />
      </QueryClientProvider>,
    )

    expect(screen.getByText('1 élément à traiter')).toHaveClass('sr-only')
  })

  it('tells how many are left to process', async () => {
    await showTheCount([
      ended('call', new Date(2026, 10, 13, 8, 0)),
      ended('call', new Date(2026, 10, 13, 9, 0)),
    ])

    expect(screen.getByText('2')).toBeInTheDocument()
    expect(screen.getByText('2 éléments à traiter')).toHaveClass('sr-only')
  })

  it('counts the to-dos too', async () => {
    await showTheCount(
      [ended('call', new Date(2026, 10, 13, 8, 0))],
      [aToDoToProcess('Relancer', '2026-11-13', 0)],
    )

    expect(screen.getByText('2 éléments à traiter')).toHaveClass('sr-only')
  })

  it('tells nothing when none is left', async () => {
    await showTheCount([])

    expect(screen.queryByText(/à traiter/)).not.toBeInTheDocument()
  })

  it('reads them again every five minutes', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    vi.setSystemTime(NOW)
    theApiAnswers({}, [ended('call', new Date(2026, 10, 13, 8, 0))])
    await showTheCount([])

    await act(() => vi.advanceTimersByTimeAsync(5 * 60_000))

    expect(await screen.findByText('1 élément à traiter')).toBeInTheDocument()
  })
})
