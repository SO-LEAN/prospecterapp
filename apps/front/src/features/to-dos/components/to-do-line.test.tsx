import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Toaster, toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { GESTURES_COLUMN, LINE_COLUMNS, TITLE_COLUMN } from '@/shared/ui/line-columns'
import { LineWithKeys } from '@/shared/ui/line-keys'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { UNDO_TOAST_DURATION_MS } from '@/shared/ui/undo-toast'
import { onAPhone } from '@/test/a-screen'
import { myAccountIs } from '@/test/my-account'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { chooseTheShortcut } from '@/test/sales-date-picker'
import type { ToDo } from '../queries'
import { ToDoLine } from './to-do-line'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ID = '0190a1c0-0000-7000-8000-000000000001'
const link = (href: string, method = 'GET') => ({ href, method })

const aToDo = (toDo: Partial<ToDo> = {}): ToDo => ({
  id: ID,
  text: 'Envoyer le CV à Nicolas Bonnet',
  dueOn: '2026-11-18',
  dueAt: '11:00',
  doneAt: null,
  heldBy: { name: { firstName: 'Michel', lastName: 'Maier' }, email: null },
  contact: { id: 'c', name: { firstName: 'Nicolas', lastName: 'Bonnet' } },
  _links: {
    self: link(`/api/to-dos/${ID}`),
    revise: link(`/api/to-dos/${ID}`, 'PATCH'),
    tickOff: link(`/api/to-dos/${ID}/done`, 'POST'),
  },
  ...toDo,
})

async function showTheLine(
  toDo: ToDo,
  daysOverdue = 0,
  onALineWithKeys?: { answering: boolean },
  onLeave = () => () => undefined,
) {
  const queryClient = new QueryClient()
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  const line = <ToDoLine toDo={toDo} daysOverdue={daysOverdue} onLeave={onLeave} />
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <TooltipProvider>
        {onALineWithKeys ? <LineWithKeys answering={onALineWithKeys.answering}>{line}</LineWithKeys> : line}
      </TooltipProvider>
      <Toaster />
    </QueryClientProvider>,
  )
}

/** The to-do once ticked off, which the API answers. It carries the link that unticks it, unless told otherwise. */
const done = (toDo: ToDo, untickable = true): ToDo => ({
  ...toDo,
  doneAt: '2026-11-18T10:00:00+00:00',
  _links: {
    self: link(`/api/to-dos/${ID}`),
    ...(untickable && { untick: link(`/api/to-dos/${ID}/done`, 'DELETE') }),
  },
})

const sent = () =>
  theApi.mock.calls.map(([request]) => [
    (request as Request).method,
    new URL((request as Request).url).pathname,
  ])

/** The toast that names the to-do ticked off. */
const theToast = async () =>
  (await screen.findByText('Envoyer le CV à Nicolas Bonnet : fait')).closest(
    '[data-sonner-toast]',
  ) as HTMLElement

const theLine = () =>
  screen.getByText('Envoyer le CV à Nicolas Bonnet').closest('[data-to-do]') as HTMLElement

/** What folds the line away once it is ticked off. */
const theFold = () => theLine().closest('[data-fold]')

/** Sonner removes a closed toast after its own timer. Once the test is over, that timer would find no window. */
afterEach(async () => {
  act(() => {
    toast.dismiss()
  })
  await waitFor(() => expect(document.querySelector('[data-sonner-toast]')).toBeNull())
  theApi.mockReset()
})

describe('a to-do in « À traiter »', () => {
  it('shows its due day and hour in their column, its text and its contact, then its gestures, without a badge', async () => {
    await showTheLine(aToDo())

    expect(theLine()).toHaveTextContent(
      /^mer\. 18 nov\. 11h00Envoyer le CV à Nicolas BonnetNicolas Bonnet Fait/,
    )
    expect(within(theLine()).getByText('mer. 18 nov.').closest('time')).toHaveAttribute(
      'dateTime',
      '2026-11-18T11:00',
    )
    expect(theLine()).not.toHaveAttribute('data-late')
  })

  it('names no one for a to-do for the organization itself', async () => {
    await showTheLine(aToDo({ contact: null }))

    expect(theLine()).toHaveTextContent(/^mer\. 18 nov\. 11h00Envoyer le CV à Nicolas Bonnet Fait/)
  })

  it('says how many days late it is, in red under its day, without a badge, set apart by a stripe that shifts nothing', async () => {
    await showTheLine(aToDo({ dueOn: '2026-11-09', dueAt: null }), 4)

    expect(theLine()).toHaveTextContent(
      /^lun\. 9 nov\. il y a 4 jEnvoyer le CV à Nicolas BonnetNicolas Bonnet Fait/,
    )
    const day = within(theLine()).getByText('lun. 9 nov.').closest('time')
    expect(day).toHaveAttribute('dateTime', '2026-11-09')
    expect(within(day as HTMLElement).getByText('il y a 4 j')).toHaveClass('text-destructive')
    expect(theLine()).toHaveAttribute('data-late')
    expect(theLine()).toHaveClass('shadow-[inset_4px_0_0_var(--color-warning)]')
    expect(theLine()).not.toHaveClass('border-l-4')
  })

  it('has its pill as its one box, round, where an exchange has its tile', async () => {
    await showTheLine(aToDo())

    const box = within(theLine()).getByRole('checkbox')
    expect(box).toHaveAccessibleName(/^Marquer «\sEnvoyer le CV à Nicolas Bonnet\s» comme fait$/)
    expect(box).toHaveClass('size-6.5', 'rounded-full')
    expect(theLine().querySelector('[data-tile]')).toBeNull()
  })

  it('is ticked off in place by its pill, and a toast names it done, offering to take the tick back', async () => {
    theApi.mockResolvedValue(Response.json(done(aToDo())))
    await showTheLine(aToDo())

    await userEvent.click(
      screen.getByRole('checkbox', { name: /^Marquer «\sEnvoyer le CV à Nicolas Bonnet\s» comme fait$/ }),
    )

    expect(sent()).toEqual([['POST', `/api/to-dos/${ID}/done`]])
    const told = await theToast()
    expect(within(told).getByRole('button', { name: 'Annuler' })).toBeInTheDocument()
  })

  it('is ticked off by « Fait », that request alone, and a toast says it is done', async () => {
    theApi.mockResolvedValue(Response.json(done(aToDo())))
    await showTheLine(aToDo())

    await userEvent.click(within(theLine()).getByRole('button', { name: 'Fait' }))

    expect(sent()).toEqual([['POST', `/api/to-dos/${ID}/done`]])
    expect(await theToast()).toBeInTheDocument()
  })

  it('offers « Fait » once only, while its tick is on its way', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    await showTheLine(aToDo())

    await userEvent.click(within(theLine()).getByRole('button', { name: 'Fait' }))

    expect(within(theLine()).getByRole('button', { name: 'Fait' })).toBeDisabled()
  })

  it('lays its title and its gestures out in an exchange’s columns, its layout set by classes jsdom does not compute', async () => {
    await showTheLine(aToDo())

    const text = screen.getByText('Envoyer le CV à Nicolas Bonnet').parentElement as HTMLElement
    const gestures = theLine().querySelector('[data-column="done"]')?.parentElement
      ?.parentElement as HTMLElement
    expect(theLine()).toHaveClass(...LINE_COLUMNS.split(' '))
    expect(text).toHaveClass(...TITLE_COLUMN.split(' '))
    expect(gestures).toHaveClass(...GESTURES_COLUMN.split(' '))
  })

  it('puts each gesture in its column: « Fait », « Reporter », an empty column where an exchange offers « Manqué », then « Supprimer »', async () => {
    await showTheLine(aToDo({ _links: { ...aToDo()._links, erase: link(`/api/to-dos/${ID}`, 'DELETE') } }))

    expect(
      [...theLine().querySelectorAll('[data-column]')].map((column) => [
        column.getAttribute('data-column'),
        column.textContent?.trim(),
      ]),
    ).toEqual([
      ['done', 'Fait'],
      ['move', 'Reporter'],
      ['missed', ''],
      ['last', 'Supprimer'],
    ])
    expect(within(theLine()).getByRole('button', { name: /^Supprimer/ })).toHaveAccessibleName(
      /^Supprimer «\sEnvoyer le CV à Nicolas Bonnet\s»$/,
    )
  })

  it('offers no « Fait » when the to-do does not carry the link that ticks it off', async () => {
    await showTheLine(aToDo({ _links: { self: link(`/api/to-dos/${ID}`) } }))

    expect(within(theLine()).queryByRole('button', { name: 'Fait' })).not.toBeInTheDocument()
  })

  it('is struck through, then folds, while its tick is on its way', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('checkbox', { name: /^Marquer/ }))

    expect(screen.getByText('Envoyer le CV à Nicolas Bonnet')).toHaveClass('line-through')
    expect(theFold()).toHaveClass('grid-rows-[0fr]')
  })

  it('only fades out once ticked, when the system asks for reduced motion', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('checkbox', { name: /^Marquer/ }))

    expect(theFold()).toHaveClass('opacity-0', 'motion-reduce:grid-rows-[1fr]')
  })

  it('is unticked by « Annuler » in its toast, by that request alone', async () => {
    theApi
      .mockResolvedValueOnce(Response.json(done(aToDo())))
      .mockResolvedValueOnce(new Response(null, { status: 204 }))
    await showTheLine(aToDo())
    await userEvent.click(screen.getByRole('checkbox', { name: /^Marquer/ }))

    await userEvent.click(within(await theToast()).getByRole('button', { name: 'Annuler' }))

    await waitFor(() =>
      expect(sent()).toEqual([
        ['POST', `/api/to-dos/${ID}/done`],
        ['DELETE', `/api/to-dos/${ID}/done`],
      ]),
    )
  })

  it('offers no « Annuler » when the done to-do does not carry the link that unticks it', async () => {
    theApi.mockResolvedValue(Response.json(done(aToDo(), false)))
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('checkbox', { name: /^Marquer/ }))

    expect(within(await theToast()).queryByRole('button', { name: 'Annuler' })).not.toBeInTheDocument()
  })

  it('is postponed to tomorrow by « Reporter », its revision the one gesture sent', async () => {
    theApi.mockImplementation(async (request) =>
      (request as Request).method === 'GET'
        ? Response.json({ items: [] })
        : Response.json(aToDo({ dueOn: '2026-11-19' })),
    )
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('button', { name: 'Reporter' }))
    const revision = await screen.findByRole('dialog')
    await chooseTheShortcut(userEvent, 'Demain', 'Pour le')
    await userEvent.click(within(revision).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(sent().filter(([method]) => method !== 'GET')).toEqual([['PATCH', `/api/to-dos/${ID}`]])
    const revised = theApi.mock.calls
      .map(([request]) => request as Request)
      .find(({ method }) => method === 'PATCH')
    expect(await revised?.json()).toEqual({
      text: 'Envoyer le CV à Nicolas Bonnet',
      dueOn: '2026-11-19',
      dueAt: '11:00',
    })
  })

  it('offers no « Reporter » when the to-do does not carry the link that revises it', async () => {
    const { revise: _, ...links } = aToDo()._links
    await showTheLine(aToDo({ _links: links }))

    expect(screen.getByRole('checkbox', { name: /^Marquer/ })).toBeEnabled()
    expect(screen.queryByRole('button', { name: 'Reporter' })).not.toBeInTheDocument()
  })

  const anErasableToDo = () =>
    aToDo({ _links: { ...aToDo()._links, erase: link(`/api/to-dos/${ID}`, 'DELETE') } })

  it('names the keys of « Fait », « Reporter » and « Supprimer » on a line that answers keys, without showing them in the buttons', async () => {
    await showTheLine(anErasableToDo(), 0, { answering: true })

    expect(
      within(theLine())
        .getAllByRole('button', { name: /^(Fait|Reporter|Supprimer)/ })
        .map((button) => [button.textContent?.trim(), button.getAttribute('aria-keyshortcuts')]),
    ).toEqual([
      ['Fait', 'F'],
      ['Reporter', 'R'],
      ['Supprimer', 'Delete'],
    ])
  })

  it.each([
    [/^Fait$/, 'FaitF'],
    [/^Reporter$/, 'ReporterR'],
    [/^Supprimer/, 'SupprimerSuppr'],
  ])('shows the key of %s in its tooltip on a line that answers keys', async (gesture, tooltip) => {
    await showTheLine(anErasableToDo(), 0, { answering: true })

    await userEvent.hover(within(theLine()).getByRole('button', { name: gesture }))

    expect(await screen.findByRole('tooltip')).toHaveTextContent(new RegExp(`^${tooltip}$`))
  })

  it('neither shows nor names a key on a line that does not answer keys now', async () => {
    await showTheLine(aToDo(), 0, { answering: false })

    await userEvent.hover(within(theLine()).getByRole('button', { name: /^Fait$/ }))

    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
    expect(theLine().querySelector('kbd')).toBeNull()
    expect(theLine().querySelector('[aria-keyshortcuts]')).toBeNull()
  })

  it('shows no key outside a list that answers keys', async () => {
    await showTheLine(aToDo())

    expect(theLine().querySelector('kbd')).toBeNull()
    expect(theLine().querySelector('[aria-keyshortcuts]')).toBeNull()
  })

  it('shows a to-do already done ticked and struck through, without folding it away', async () => {
    await showTheLine(done(aToDo()))

    expect(screen.getByRole('checkbox', { name: /^Décocher/ })).toBeChecked()
    expect(screen.getByText('Envoyer le CV à Nicolas Bonnet')).toHaveClass('line-through')
    expect(theFold()).toHaveClass('grid-rows-[1fr]')
    expect(theFold()).not.toHaveClass('grid-rows-[0fr]')
  })

  it('offers no erasing when the to-do does not carry the link that erases it', async () => {
    await showTheLine(aToDo())

    expect(screen.getByRole('button', { name: 'Fait' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Envoyer le CV à Nicolas Bonnet/ })).not.toBeInTheDocument()
  })
})

describe('erasing a to-do in « À traiter »', () => {
  const erasable = () => aToDo({ _links: { ...aToDo()._links, erase: link(`/api/to-dos/${ID}`, 'DELETE') } })
  const theBin = () =>
    screen.getByRole('button', { name: /^Supprimer «\sEnvoyer le CV à Nicolas Bonnet\s»$/ })
  const theConfirmation = () =>
    screen.findByRole('dialog', { name: /^Supprimer «\sEnvoyer le CV à Nicolas Bonnet\s»\s\?$/ })

  /** Presses « Supprimer », then confirms with Enter. */
  async function eraseIt(user: ReturnType<typeof userEvent.setup>) {
    await user.click(theBin())
    await theConfirmation()
    await user.keyboard('{Enter}')
  }
  /** How long sonner lets a toast leave before it takes it out of the page. */
  const TOAST_LEAVING = 400
  const theErasedToast = async () =>
    (await screen.findByText('Action supprimée')).closest('[data-sonner-toast]') as HTMLElement

  /** Lets time run so that the toasts close. The user waits for them. */
  function letTimeRun() {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    return userEvent.setup({ advanceTimers: (delay) => vi.advanceTimersByTime(delay) })
  }

  /** A reload, a closed tab or another address: the browser tells the page it leaves, and its toasts then leave. */
  async function thePageLeaves() {
    act(() => {
      window.dispatchEvent(new PageTransitionEvent('pagehide'))
    })
    await act(() => vi.advanceTimersByTimeAsync(TOAST_LEAVING))
    await act(() => vi.advanceTimersByTimeAsync(TOAST_LEAVING))
  }

  afterEach(() => {
    vi.useRealTimers()
  })

  it('asks first, naming the to-do, and leaves it in place until confirmed', async () => {
    const onLeave = vi.fn(() => () => undefined)
    await showTheLine(erasable(), 0, undefined, onLeave)

    await userEvent.click(theBin())

    const confirmation = await theConfirmation()
    expect(confirmation).toHaveAccessibleDescription('Elle disparaîtra de vos actions à faire.')
    expect(within(confirmation).getByRole('button', { name: 'Supprimer l’action' })).toHaveFocus()
    expect(onLeave).not.toHaveBeenCalled()
    expect(sent()).toEqual([])
  })

  it('keeps the to-do when the member gives up with Escape', async () => {
    const onLeave = vi.fn(() => () => undefined)
    await showTheLine(erasable(), 0, undefined, onLeave)

    await userEvent.click(theBin())
    await theConfirmation()
    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(onLeave).not.toHaveBeenCalled()
    expect(sent()).toEqual([])
  })

  it('takes the line away once confirmed with Enter, and erases it once its toast closes', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    const user = letTimeRun()
    const onLeave = vi.fn(() => () => undefined)
    await showTheLine(erasable(), 0, undefined, onLeave)

    await eraseIt(user)

    expect(onLeave).toHaveBeenCalledOnce()
    expect(within(await theErasedToast()).getByRole('button', { name: 'Annuler' })).toBeInTheDocument()
    expect(sent()).toEqual([])
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))
    await waitFor(() => expect(sent()).toEqual([['DELETE', `/api/to-dos/${ID}`]]))
  })

  it('erases it at once when the page leaves before its toast closes, by a request that outlives the page', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    const user = letTimeRun()
    await showTheLine(erasable(), 0, undefined, () => () => undefined)

    await eraseIt(user)
    await theErasedToast()
    await thePageLeaves()

    await waitFor(() => expect(sent()).toEqual([['DELETE', `/api/to-dos/${ID}`]]))
    expect(theApi.mock.calls.map(([request]) => (request as Request).keepalive)).toEqual([true])
  })

  it('puts the line back on « Annuler », the to-do never erased', async () => {
    const user = letTimeRun()
    const back = vi.fn()
    await showTheLine(erasable(), 0, undefined, () => back)

    await eraseIt(user)
    await user.click(within(await theErasedToast()).getByRole('button', { name: 'Annuler' }))
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    expect(back).toHaveBeenCalledOnce()
    expect(sent()).toEqual([])
  })

  it('puts the line back when the API refuses the erasing', async () => {
    theApi.mockResolvedValue(
      Response.json(
        { title: 'Refused' },
        { status: 409, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const user = letTimeRun()
    const back = vi.fn()
    await showTheLine(erasable(), 0, undefined, () => back)

    await eraseIt(user)
    await act(() => vi.advanceTimersByTimeAsync(UNDO_TOAST_DURATION_MS))

    await waitFor(() => expect(back).toHaveBeenCalledOnce())
    expect(sent()).toEqual([['DELETE', `/api/to-dos/${ID}`]])
  })

  describe('on a phone', () => {
    onAPhone()

    const theMenu = async () => {
      await userEvent.click(
        screen.getByRole('button', { name: /^Actions sur «\sEnvoyer le CV à Nicolas Bonnet\s»$/ }),
      )
      return screen.findByRole('menu')
    }

    it('keeps its pill and « Fait » at hand, and puts « Reporter » and « Supprimer » in its menu', async () => {
      await showTheLine(erasable())

      expect(within(theLine()).getAllByRole('checkbox')).toHaveLength(1)
      expect(
        within(theLine())
          .getAllByRole('button')
          .map((button) => button.textContent?.trim()),
      ).toEqual(['Fait', ''])
      expect(
        within(await theMenu())
          .getAllByRole('menuitem')
          .map((item) => item.textContent?.trim()),
      ).toEqual(['Reporter', 'Supprimer'])
    })

    it('opens its revision from its menu', async () => {
      theApi.mockResolvedValue(Response.json({ items: [] }))
      await showTheLine(erasable())

      await userEvent.click(within(await theMenu()).getByRole('menuitem', { name: 'Reporter' }))

      expect(await screen.findByRole('dialog')).toBeInTheDocument()
    })

    it('takes the line away from its menu once confirmed, erased once its toast closes', async () => {
      theApi.mockResolvedValue(new Response(null, { status: 204 }))
      const onLeave = vi.fn(() => () => undefined)
      await showTheLine(erasable(), 0, undefined, onLeave)

      await userEvent.click(within(await theMenu()).getByRole('menuitem', { name: 'Supprimer' }))
      expect(onLeave).not.toHaveBeenCalled()
      await userEvent.keyboard('{Enter}')

      expect(onLeave).toHaveBeenCalledOnce()
      expect(await theErasedToast()).toBeInTheDocument()
      expect(sent()).toEqual([])
    })
  })
})
