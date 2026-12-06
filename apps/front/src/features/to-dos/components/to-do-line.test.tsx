import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Toaster, toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { LineWithKeys } from '@/shared/ui/line-keys'
import { myAccountIs } from '@/test/my-account'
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

async function showTheLine(toDo: ToDo, daysOverdue = 0, onALineWithKeys?: { answering: boolean }) {
  const queryClient = new QueryClient()
  myAccountIs(queryClient)
  const line = <ToDoLine toDo={toDo} daysOverdue={daysOverdue} />
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      {onALineWithKeys ? <LineWithKeys answering={onALineWithKeys.answering}>{line}</LineWithKeys> : line}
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
  it('shows its due day and hour in their column, its text and its contact, then a pill saying it is for today', async () => {
    await showTheLine(aToDo())

    expect(theLine()).toHaveTextContent(
      /^mer\. 18 nov\. 11h00Envoyer le CV à Nicolas BonnetNicolas BonnetPour aujourd’hui/,
    )
    expect(within(theLine()).getByText('mer. 18 nov.').closest('time')).toHaveAttribute(
      'dateTime',
      '2026-11-18T11:00',
    )
    expect(theLine()).not.toHaveAttribute('data-late')
  })

  it('names no one for a to-do for the organization itself', async () => {
    await showTheLine(aToDo({ contact: null }))

    expect(theLine()).toHaveTextContent(/^mer\. 18 nov\. 11h00Envoyer le CV à Nicolas BonnetPour aujourd’hui/)
  })

  it('says since when it is late, set apart by a stripe', async () => {
    await showTheLine(aToDo({ dueOn: '2026-11-09', dueAt: null }), 4)

    expect(theLine()).toHaveTextContent(
      /^lun\. 9 nov\.Envoyer le CV à Nicolas BonnetNicolas BonnetEn retard de 4 jours/,
    )
    expect(within(theLine()).getByText('lun. 9 nov.').closest('time')).toHaveAttribute(
      'dateTime',
      '2026-11-09',
    )
    expect(theLine()).toHaveAttribute('data-late')
    expect(theLine()).toHaveClass('border-l-4')
  })

  it('is ticked off in place, and a toast names it done, offering to take the tick back', async () => {
    theApi.mockResolvedValue(Response.json(done(aToDo())))
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('checkbox', { name: /^Cocher.+Envoyer le CV à Nicolas Bonnet/ }))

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

  it('moves its pill and its gestures under its text on a phone, its layout set by classes jsdom does not compute', async () => {
    await showTheLine(aToDo())

    const text = screen.getByText('Envoyer le CV à Nicolas Bonnet').parentElement as HTMLElement
    const gestures = within(theLine()).getByRole('button', { name: 'Fait' }).parentElement as HTMLElement
    expect(theLine()).toHaveClass('flex-wrap')
    expect(text).toHaveClass('min-w-0', 'flex-1', 'basis-40')
    expect(gestures).toHaveClass('ms-auto', 'flex', 'flex-wrap', 'items-center', 'justify-end')
    expect(gestures).toContainElement(screen.getByText('Pour aujourd’hui'))
    expect(gestures).toContainElement(within(theLine()).getByRole('button', { name: 'Reporter' }))
  })

  it('offers no « Fait » when the to-do does not carry the link that ticks it off', async () => {
    await showTheLine(aToDo({ _links: { self: link(`/api/to-dos/${ID}`) } }))

    expect(within(theLine()).queryByRole('button', { name: 'Fait' })).not.toBeInTheDocument()
  })

  it('is struck through, then folds, while its tick is on its way', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('checkbox', { name: /^Cocher/ }))

    expect(screen.getByText('Envoyer le CV à Nicolas Bonnet')).toHaveClass('line-through')
    expect(theFold()).toHaveClass('grid-rows-[0fr]')
  })

  it('only fades out once ticked, when the system asks for reduced motion', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('checkbox', { name: /^Cocher/ }))

    expect(theFold()).toHaveClass('opacity-0', 'motion-reduce:grid-rows-[1fr]')
  })

  it('is unticked by « Annuler » in its toast, by that request alone', async () => {
    theApi
      .mockResolvedValueOnce(Response.json(done(aToDo())))
      .mockResolvedValueOnce(new Response(null, { status: 204 }))
    await showTheLine(aToDo())
    await userEvent.click(screen.getByRole('checkbox', { name: /^Cocher/ }))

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

    await userEvent.click(screen.getByRole('checkbox', { name: /^Cocher/ }))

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

    expect(screen.getByRole('checkbox', { name: /^Cocher/ })).toBeEnabled()
    expect(screen.queryByRole('button', { name: 'Reporter' })).not.toBeInTheDocument()
  })

  it('names the keys of « Fait » and « Reporter » on a line that answers keys', async () => {
    await showTheLine(aToDo(), 0, { answering: true })

    expect(
      within(theLine())
        .getAllByRole('button', { name: /^(Fait|Reporter)$/ })
        .map((button) => [button.textContent?.trim(), button.getAttribute('aria-keyshortcuts')]),
    ).toEqual([
      ['Fait F', 'F'],
      ['Reporter R', 'R'],
    ])
  })

  it('keeps the keys’ place, hidden and unnamed, on a line that does not answer keys now', async () => {
    await showTheLine(aToDo(), 0, { answering: false })

    expect(
      within(theLine())
        .getAllByRole('button', { name: /^(Fait|Reporter)$/ })
        .map((button) => [button.getAttribute('aria-keyshortcuts'), button.querySelector('kbd')?.className]),
    ).toEqual([
      [null, expect.stringContaining('invisible')],
      [null, expect.stringContaining('invisible')],
    ])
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

  it('erases the to-do from its menu, by that request alone', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    await showTheLine(aToDo({ _links: { ...aToDo()._links, erase: link(`/api/to-dos/${ID}`, 'DELETE') } }))

    await userEvent.click(
      screen.getByRole('button', { name: /^Actions sur «\sEnvoyer le CV à Nicolas Bonnet\s»$/ }),
    )
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Supprimer' }))

    await waitFor(() => expect(sent()).toEqual([['DELETE', `/api/to-dos/${ID}`]]))
  })

  it('offers no erasing when the to-do does not carry the link that erases it', async () => {
    await showTheLine(aToDo())

    expect(screen.getByRole('button', { name: 'Fait' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Envoyer le CV à Nicolas Bonnet/ })).not.toBeInTheDocument()
  })
})
