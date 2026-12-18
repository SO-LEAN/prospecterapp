import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { ComponentProps } from 'react'
import { Toaster, toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { myAccountIs } from '@/test/my-account'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import type { ToDo } from '../queries'
import { ToDoInTheFeed } from './to-do-in-the-feed'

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

/** A to-do that another member of the account holds: my account is Ada Lovelace's. */
const aToDo = (toDo: Partial<ToDo> = {}): ToDo => ({
  id: ID,
  text: 'Envoyer le CV',
  dueOn: '2026-11-20',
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

async function showTheLine(toDo: ToDo, props: Omit<ComponentProps<typeof ToDoInTheFeed>, 'toDo'> = {}) {
  const queryClient = new QueryClient()
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <ToDoInTheFeed toDo={toDo} {...props} />
      <Toaster />
    </QueryClientProvider>,
  )
}

const sent = () =>
  theApi.mock.calls.map(([request]) => [
    (request as Request).method,
    new URL((request as Request).url).pathname,
  ])

const theLine = () => screen.getByText('Envoyer le CV').closest('[data-to-do]') as HTMLElement

/** Sonner removes a closed toast after its own timer. Once the test is over, that timer would find no window. */
afterEach(async () => {
  act(() => {
    toast.dismiss()
  })
  await waitFor(() => expect(document.querySelector('[data-sonner-toast]')).toBeNull())
  theApi.mockReset()
})

describe('a to-do in a record’s feed', () => {
  it('reads like an exchange: its tile, its day in bold and its hour below, its text as title, its contact in grey', async () => {
    await showTheLine(aToDo({ heldBy: { name: { firstName: 'Ada', lastName: 'Lovelace' }, email: null } }))

    expect(theLine()).toHaveTextContent(/^ven\. 20 nov\. 11h00Envoyer le CVNicolas Bonnet/)
    expect(theLine().firstElementChild).toContainElement(screen.getByRole('checkbox'))
    expect(screen.getByText('ven. 20 nov.')).toHaveClass('font-semibold')
    expect(screen.getByText('11h00')).toHaveClass('text-muted-foreground')
    expect(screen.getByText('Envoyer le CV')).toHaveClass('font-medium')
    expect(screen.getByText('Nicolas Bonnet')).toHaveClass('text-muted-foreground')
    expect(screen.queryByText(/Tenue par/)).not.toBeInTheDocument()
    expect(theLine()).not.toHaveClass('border')
  })

  it('shows its day alone when it has no hour', async () => {
    await showTheLine(aToDo({ dueAt: null }))

    expect(theLine()).toHaveTextContent(/^ven\. 20 nov\.\s?Envoyer le CV/)
  })

  it('names a contact known by their last name alone', async () => {
    await showTheLine(aToDo({ contact: { id: 'c', name: { firstName: null, lastName: 'Bonnet' } } }))

    expect(screen.getByText(/Bonnet/).textContent).toBe('Bonnet · Tenue par Michel Maier')
  })

  it('has no grey line when it names neither a contact nor another member', async () => {
    await showTheLine(
      aToDo({ contact: null, heldBy: { name: { firstName: 'Ada', lastName: 'Lovelace' }, email: null } }),
    )

    expect(theLine().querySelectorAll('p'), 'its title alone').toHaveLength(1)
  })

  it('names in its grey line the other member who holds it', async () => {
    await showTheLine(aToDo())

    expect(screen.getByText(/^Nicolas Bonnet/)).toHaveTextContent(/^Nicolas Bonnet · Tenue par Michel Maier$/)
  })

  it('says beside its title, in an amber badge, that it is due today', async () => {
    await showTheLine(aToDo({ dueOn: '2026-11-18', dueAt: '18:00' }))

    const title = screen.getByText('Envoyer le CV').parentElement as HTMLElement
    expect(title).toHaveTextContent(/^Envoyer le CVaujourd’hui$/)
    expect(screen.getByText('aujourd’hui')).toHaveClass('bg-event-todo-soft', 'border-event-todo/40')
  })

  it('says nothing of today on a to-do due another day', async () => {
    await showTheLine(aToDo({ dueOn: '2026-11-19' }))

    expect(screen.queryByText('aujourd’hui')).not.toBeInTheDocument()
  })

  it('says nothing of today once it is done', async () => {
    await showTheLine(aToDo({ dueOn: '2026-11-18', doneAt: '2026-11-18T08:00:00+00:00' }))

    expect(screen.queryByText('aujourd’hui')).not.toBeInTheDocument()
  })

  it('says « En retard » beside its title once its day has passed, its tile set apart by a red edge', async () => {
    await showTheLine(aToDo({ dueOn: '2026-11-17', dueAt: null }))

    const title = screen.getByText('Envoyer le CV').parentElement as HTMLElement
    expect(title).toHaveTextContent(/^Envoyer le CVEn retard$/)
    expect(theLine()).toHaveAttribute('data-late')
    expect(screen.getByRole('checkbox')).toHaveClass('border-l-4', 'border-l-destructive')
  })

  it('is ticked off by its tile, by that request alone, its text struck through, its line folding away', async () => {
    theApi.mockReturnValueOnce(new Promise(() => {}))
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('checkbox', { name: /^Cocher.+Envoyer le CV/ }))

    expect(sent()).toEqual([['POST', `/api/to-dos/${ID}/done`]])
    expect(screen.getByText('Envoyer le CV')).toHaveClass('line-through')
    expect(theLine().closest('[data-fold]')).toHaveClass('grid-rows-[0fr]')
  })

  it('shows a to-do already done in a filled tile, ticked, its text struck through, without folding it away', async () => {
    await showTheLine(
      aToDo({ doneAt: '2026-11-17T10:00:00+00:00', _links: { self: link(`/api/to-dos/${ID}`) } }),
    )

    expect(screen.getByRole('checkbox', { name: /^Décocher/ })).toBeChecked()
    expect(screen.getByRole('checkbox')).toHaveClass('checked:bg-event-todo')
    expect(screen.getByText('Envoyer le CV')).toHaveClass('line-through')
    expect(theLine().closest('[data-fold]')).not.toHaveClass('grid-rows-[0fr]')
  })

  it('tells the page once ticked off, its toast offering « Annuler »', async () => {
    theApi.mockResolvedValue(
      Response.json(
        aToDo({
          doneAt: '2026-11-18T09:00:00+00:00',
          _links: { self: link(`/api/to-dos/${ID}`), untick: link(`/api/to-dos/${ID}/done`, 'DELETE') },
        }),
      ),
    )
    const onTickedOff = vi.fn()
    await showTheLine(aToDo(), { onTickedOff })

    await userEvent.click(screen.getByRole('checkbox', { name: /^Cocher/ }))

    const told = (await screen.findByText('Envoyer le CV : fait')).closest(
      '[data-sonner-toast]',
    ) as HTMLElement
    expect(within(told).getByRole('button', { name: 'Annuler' })).toBeInTheDocument()
    expect(onTickedOff).toHaveBeenCalledOnce()
  })

  it('does not name the contact again on the contact’s own card', async () => {
    await showTheLine(aToDo(), { withoutItsContact: true })

    expect(screen.getByText(/Tenue par/)).toHaveTextContent(/^Tenue par Michel Maier$/)
  })

  it('offers « Reporter » and its menu on hover and on keyboard focus, as its links allow', async () => {
    await showTheLine(aToDo({ _links: { ...aToDo()._links, erase: link(`/api/to-dos/${ID}`, 'DELETE') } }))

    const gestures = screen.getByRole('button', { name: 'Reporter' }).parentElement as HTMLElement
    expect(gestures).toHaveClass(
      'opacity-0',
      'group-hover/line:opacity-100',
      'group-focus-within/line:opacity-100',
    )
    expect(gestures).toContainElement(screen.getByRole('button', { name: /^Actions sur.+Envoyer le CV/ }))
  })

  it('opens its revision from « Reporter »', async () => {
    theApi.mockResolvedValue(Response.json({ items: [] }))
    await showTheLine(aToDo())

    await userEvent.click(screen.getByRole('button', { name: 'Reporter' }))

    expect(await screen.findByRole('dialog', { name: 'Modifier l’action à faire' })).toBeInTheDocument()
  })

  it('is erased from its menu, by that request alone', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    await showTheLine(aToDo({ _links: { ...aToDo()._links, erase: link(`/api/to-dos/${ID}`, 'DELETE') } }))

    await userEvent.click(screen.getByRole('button', { name: /^Actions sur.+Envoyer le CV/ }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Supprimer' }))

    await waitFor(() => expect(sent()).toEqual([['DELETE', `/api/to-dos/${ID}`]]))
  })

  it('offers neither « Reporter » nor its menu without their links', async () => {
    await showTheLine(aToDo({ _links: { self: link(`/api/to-dos/${ID}`) } }))

    expect(screen.queryByRole('button', { name: 'Reporter' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /^Actions sur/ })).not.toBeInTheDocument()
  })
})
