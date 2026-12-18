import { MutationCache, QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { queryClient as theAppQueryClient } from '@/app/query-client'
import { LineWithKeys } from '@/shared/ui/line-keys'
import { Toaster } from '@/shared/ui/sonner'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { UNDO_TOAST_DURATION_MS } from '@/shared/ui/undo-toast'
import { onAPhone } from '@/test/a-screen'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import type { Exchange } from '../queries'
import { ExchangeGestureColumns, ExchangeGestures } from './exchange-gestures'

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

const LINKS = {
  self: { href: `/api/exchanges/${EXCHANGE}`, method: 'GET' },
  move: { href: `/api/exchanges/${EXCHANGE}/moment`, method: 'PATCH' },
  markDone: { href: `/api/exchanges/${EXCHANGE}/done`, method: 'POST' },
  markMissed: { href: `/api/exchanges/${EXCHANGE}/missed`, method: 'POST' },
  cancel: { href: `/api/exchanges/${EXCHANGE}/cancellation`, method: 'POST' },
} satisfies Exchange['_links']

function showTheGestures(
  links: Exchange['_links'],
  onOpen = vi.fn(),
  onLeave?: () => () => void,
  onALineWithKeys?: { answering: boolean },
) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false } },
    mutationCache: new MutationCache(theAppQueryClient.getMutationCache().config),
  })
  mySalesCalendarIs(queryClient)
  const gestures = (
    <ExchangeGestures exchange={{ id: EXCHANGE, _links: links }} onOpen={onOpen} onLeave={onLeave} />
  )
  render(
    <QueryClientProvider client={queryClient}>
      <TooltipProvider>
        {onALineWithKeys ? (
          <LineWithKeys answering={onALineWithKeys.answering}>{gestures}</LineWithKeys>
        ) : (
          gestures
        )}
      </TooltipProvider>
      <Toaster />
    </QueryClientProvider>,
  )
  return onOpen
}

const theGestures = () => screen.queryAllByRole('button').map((button) => button.textContent?.trim())

/** Each command the API received, by its method and its path. */
const theCommandsSent = () =>
  theApi.mock.calls
    .map(([request]) => request as Request)
    .filter((request) => request.method !== 'GET')
    .map((request) => `${request.method} ${new URL(request.url).pathname}`)

/** Each command the API received by a request that outlives its page, by its method and its path. */
const theCommandsKeptAlive = () =>
  theApi.mock.calls
    .map(([request]) => request as Request)
    .filter((request) => request.method !== 'GET' && request.keepalive)
    .map((request) => `${request.method} ${new URL(request.url).pathname}`)

/** The body of the last command the API received. */
const theBodySent = () =>
  (
    theApi.mock.calls
      .map(([request]) => request as Request)
      .findLast((request) => request.method !== 'GET') as Request
  ).json()

/** The question asked before an exchange is cancelled. */
const theCancellation = () => screen.findByRole('dialog', { name: /^Annuler cet échange/ })

type User = ReturnType<typeof userEvent.setup>

/** Presses the gesture's button. « Annulé » then asks, and Enter confirms. */
async function press(user: User, gesture: string) {
  await user.click(screen.getByRole('button', { name: gesture }))
  if (gesture === 'Annulé') await confirmTheCancellation(user)
}

async function confirmTheCancellation(user: User) {
  await theCancellation()
  await user.keyboard('{Enter}')
}

/** Lets time run so that the toasts close. The user waits for them. */
function letTimeRun() {
  vi.useFakeTimers({ shouldAdvanceTime: true })
  return userEvent.setup({ advanceTimers: (delay) => vi.advanceTimersByTime(delay) })
}

beforeEach(() => {
  theApi.mockImplementation(async () => Response.json({}))
})

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

describe('the gestures of an exchange’s line', () => {
  it('offers marking it done, missed, cancelled and moving it when its links offer them', () => {
    showTheGestures(LINKS)

    expect(theGestures()).toEqual(['Fait', 'Manqué', 'Annulé', 'Déplacer'])
  })

  it('offers only the gestures its links offer', () => {
    showTheGestures({ self: LINKS.self, move: LINKS.move })

    expect(theGestures()).toEqual(['Déplacer'])
  })

  it('opens its detail on its report to mark it done', async () => {
    const onOpen = showTheGestures(LINKS)

    await userEvent.click(screen.getByRole('button', { name: 'Fait' }))

    expect(onOpen).toHaveBeenCalledExactlyOnceWith('report')
  })

  it('opens its detail on its move to move it', async () => {
    const onOpen = showTheGestures(LINKS)

    await userEvent.click(screen.getByRole('button', { name: 'Déplacer' }))

    expect(onOpen).toHaveBeenCalledExactlyOnceWith('move')
  })

  it('marks it missed by one command, once its toast no longer takes it back, the line taken away meanwhile', async () => {
    const user = letTimeRun()
    const onLeave = vi.fn(() => () => undefined)
    showTheGestures(LINKS, vi.fn(), onLeave)

    await user.click(screen.getByRole('button', { name: 'Manqué' }))

    expect(await screen.findByText('Échange marqué manqué')).toBeInTheDocument()
    expect(onLeave).toHaveBeenCalledOnce()
    expect(theCommandsSent()).toEqual([])
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    await waitFor(() => expect(theCommandsSent()).toEqual([`POST /api/exchanges/${EXCHANGE}/missed`]))
  })

  it('asks first, and who called it off, leaving the line in place until confirmed', async () => {
    const onLeave = vi.fn(() => () => undefined)
    showTheGestures(LINKS, vi.fn(), onLeave)

    await userEvent.click(screen.getByRole('button', { name: 'Annulé' }))

    const cancellation = await theCancellation()
    expect(within(cancellation).getByRole('group', { name: /^Qui annule/ })).toBeInTheDocument()
    expect(within(cancellation).getByRole('button', { name: 'Annuler l’échange' })).toHaveFocus()
    expect(onLeave).not.toHaveBeenCalled()
    expect(theCommandsSent()).toEqual([])
  })

  it('keeps the exchange when the member gives up with Escape', async () => {
    const onLeave = vi.fn(() => () => undefined)
    showTheGestures(LINKS, vi.fn(), onLeave)

    await userEvent.click(screen.getByRole('button', { name: 'Annulé' }))
    await theCancellation()
    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(onLeave).not.toHaveBeenCalled()
  })

  it('cancels it saying who called it off, when the member says so', async () => {
    const user = letTimeRun()
    showTheGestures(LINKS, vi.fn(), () => () => undefined)

    await user.click(screen.getByRole('button', { name: 'Annulé' }))
    await user.click(within(await theCancellation()).getByLabelText('Le contact'))
    await user.click(within(await theCancellation()).getByRole('button', { name: 'Annuler l’échange' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    await waitFor(() => expect(theCommandsSent()).toEqual([`POST /api/exchanges/${EXCHANGE}/cancellation`]))
    expect(await theBodySent()).toEqual({ canceller: 'contact' })
  })

  it('cancels it by one command without saying who called it off, once confirmed and once its toast no longer takes it back', async () => {
    const user = letTimeRun()
    const onLeave = vi.fn(() => () => undefined)
    showTheGestures(LINKS, vi.fn(), onLeave)

    await press(user, 'Annulé')

    expect(await screen.findByText('Échange annulé')).toBeInTheDocument()
    expect(onLeave).toHaveBeenCalledOnce()
    expect(theCommandsSent()).toEqual([])
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    await waitFor(() => expect(theCommandsSent()).toEqual([`POST /api/exchanges/${EXCHANGE}/cancellation`]))
    expect(await theBodySent()).toEqual({ canceller: null })
  })

  it.each([
    ['Manqué', 'missed'],
    ['Annulé', 'cancellation'],
  ])('puts the line back when the API refuses it %s', async (gesture, command) => {
    theApi.mockImplementation(async (input) =>
      new URL((input as Request).url).pathname.endsWith(command)
        ? Response.json(
            { title: 'Refused' },
            { status: 409, headers: { 'Content-Type': 'application/problem+json' } },
          )
        : Response.json({}),
    )
    const user = letTimeRun()
    const back = vi.fn()
    showTheGestures(LINKS, vi.fn(), () => back)

    await press(user, gesture)
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    await waitFor(() => expect(back).toHaveBeenCalledOnce())
  })

  it.each([
    ['Manqué', 'missed'],
    ['Annulé', 'cancellation'],
  ])(
    'sends %s at once when the page leaves before its toast closes, by a request that outlives the page',
    async (gesture, command) => {
      const user = letTimeRun()
      showTheGestures(LINKS, vi.fn(), () => () => undefined)

      await press(user, gesture)
      act(() => {
        window.dispatchEvent(new PageTransitionEvent('pagehide'))
      })

      await waitFor(() =>
        expect(theCommandsKeptAlive()).toEqual([`POST /api/exchanges/${EXCHANGE}/${command}`]),
      )
    },
  )

  it('puts the line back when its toast takes the gesture back', async () => {
    const user = letTimeRun()
    const back = vi.fn()
    showTheGestures(LINKS, vi.fn(), () => back)

    await user.click(screen.getByRole('button', { name: 'Manqué' }))
    const toasts = await screen.findAllByText('Échange marqué manqué')
    const toast = toasts[0]?.closest('[data-sonner-toast]') as HTMLElement
    await user.click(within(toast).getByRole('button', { name: 'Annuler' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(back).toHaveBeenCalledOnce()
    expect(theCommandsSent()).toEqual([])
  })
  it('names the key of each gesture that has one, on a line that answers keys, without showing it in the button', () => {
    showTheGestures(LINKS, vi.fn(), undefined, { answering: true })

    expect(
      screen
        .getAllByRole('button')
        .map((button) => [button.textContent?.trim(), button.getAttribute('aria-keyshortcuts')]),
    ).toEqual([
      ['Fait', 'F'],
      ['Manqué', 'M'],
      ['Annulé', 'X'],
      ['Déplacer', 'R'],
    ])
  })

  it.each([
    ['Fait', 'FaitF'],
    ['Manqué', 'ManquéM'],
    ['Annulé', 'AnnuléX'],
    ['Déplacer', 'DéplacerR'],
  ])('shows « %s »’s key in its tooltip, on a line that answers keys', async (gesture, tooltip) => {
    showTheGestures(LINKS, vi.fn(), undefined, { answering: true })

    await userEvent.hover(screen.getByRole('button', { name: gesture }))

    expect(await screen.findByRole('tooltip')).toHaveTextContent(new RegExp(`^${tooltip}$`))
  })

  it('neither shows nor names a key on a line that does not answer keys now', async () => {
    showTheGestures(LINKS, vi.fn(), undefined, { answering: false })

    await userEvent.hover(screen.getByRole('button', { name: 'Fait' }))

    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
    expect(document.querySelector('kbd')).toBeNull()
    expect(document.querySelector('[aria-keyshortcuts]')).toBeNull()
  })

  it('shows no key on a line outside a list that answers keys', () => {
    showTheGestures(LINKS)

    expect(document.querySelector('kbd')).toBeNull()
    expect(document.querySelector('[aria-keyshortcuts]')).toBeNull()
  })
})

function showTheGesturesInColumns(links: Exchange['_links']) {
  const onOpen = vi.fn()
  const onLeave = vi.fn(() => () => undefined)
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false } },
    mutationCache: new MutationCache(theAppQueryClient.getMutationCache().config),
  })
  mySalesCalendarIs(queryClient)
  render(
    <QueryClientProvider client={queryClient}>
      <ExchangeGestureColumns exchange={{ id: EXCHANGE, _links: links }} onOpen={onOpen} onLeave={onLeave} />
      <Toaster />
    </QueryClientProvider>,
  )
  return { onOpen, onLeave }
}

const theColumns = () =>
  [...document.querySelectorAll('[data-column]')].map((column) => [
    column.getAttribute('data-column'),
    column.textContent?.trim(),
  ])

describe('the gestures of an exchange’s line in « À traiter »', () => {
  it('puts each gesture in its column: « Fait », « Déplacer », « Manqué », then « Annulé »', () => {
    showTheGesturesInColumns(LINKS)

    expect(theColumns()).toEqual([
      ['done', 'Fait'],
      ['move', 'Déplacer'],
      ['missed', 'Manqué'],
      ['last', 'Annulé'],
    ])
  })

  describe('on a phone', () => {
    onAPhone()

    it('keeps « Fait » at hand, and puts « Déplacer », « Manqué » and « Annulé » in the line’s menu', async () => {
      showTheGesturesInColumns(LINKS)

      expect(
        screen.getAllByRole('button').map((button) => button.textContent?.trim() || button.ariaLabel),
      ).toEqual(['Fait', 'Autres gestes'])
      await userEvent.click(screen.getByRole('button', { name: 'Autres gestes' }))
      expect(
        within(await screen.findByRole('menu'))
          .getAllByRole('menuitem')
          .map((item) => item.textContent?.trim()),
      ).toEqual(['Déplacer', 'Manqué', 'Annulé'])
    })

    it('opens its detail on its move from the menu', async () => {
      const { onOpen } = showTheGesturesInColumns(LINKS)

      await userEvent.click(screen.getByRole('button', { name: 'Autres gestes' }))
      await userEvent.click(await screen.findByRole('menuitem', { name: 'Déplacer' }))

      expect(onOpen).toHaveBeenCalledExactlyOnceWith('move')
    })

    it.each([
      ['Manqué', 'Échange marqué manqué', 'missed'],
      ['Annulé', 'Échange annulé', 'cancellation'],
    ])(
      'takes the line away on « %s » from the menu, sent once its toast no longer takes it back',
      async (gesture, told, command) => {
        const user = letTimeRun()
        const { onLeave } = showTheGesturesInColumns(LINKS)

        await user.click(screen.getByRole('button', { name: 'Autres gestes' }))
        await user.click(await screen.findByRole('menuitem', { name: gesture }))
        if (gesture === 'Annulé') await confirmTheCancellation(user)

        expect(await screen.findAllByText(told)).not.toHaveLength(0)
        expect(onLeave).toHaveBeenCalledOnce()
        expect(theCommandsSent()).toEqual([])
        await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
        await waitFor(() => expect(theCommandsSent()).toEqual([`POST /api/exchanges/${EXCHANGE}/${command}`]))
      },
    )
  })
})
