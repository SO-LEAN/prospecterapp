import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { withMySalesCalendar } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { THE_MOMENT_OF_THE_TESTS } from '@/test/the-moment-of-the-tests'
import type { ToDoList } from '../queries'
import { ToDoForTheOrganization } from './to-do-for-the-organization'
import type { Recipients } from './to-do-form'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const SAFRAN = '0190a1c0-0000-7000-8000-0000000000bb'
const NICOLAS = '0190a1c0-0000-7000-8000-0000000000aa'
const TO_DOS = `/api/organizations/${SAFRAN}/to-dos`
const RECIPIENTS: Recipients = {
  organization: 'Safran SA',
  contacts: [
    {
      id: NICOLAS,
      name: 'Nicolas Bonnet',
      noteToDo: { href: `/api/contacts/${NICOLAS}/to-dos`, method: 'POST' },
    },
  ],
}

const aList = (mayNote: boolean): ToDoList => ({
  toDos: [],
  _links: {
    self: { href: TO_DOS, method: 'GET' },
    ...(mayNote && { noteToDo: { href: TO_DOS, method: 'POST' } }),
  },
})

/** The organization's to-dos answer as given. A new to-do is noted. */
function theApiAnswers(list: Response) {
  theApi.mockImplementation(async (input) =>
    (input as Request).method === 'POST' ? Response.json({}, { status: 201 }) : list.clone(),
  )
}

const theNotes = () =>
  theApi.mock.calls.map(([input]) => input as Request).filter((request) => request.method === 'POST')

const tomorrow = () => {
  const day = new Date(THE_MOMENT_OF_THE_TESTS)
  day.setDate(day.getDate() + 1)
  return [day.getFullYear(), day.getMonth() + 1, day.getDate()]
    .map((part) => String(part).padStart(2, '0'))
    .join('-')
}

async function openFor(onClose = () => {}) {
  await renderInARouter(
    <QueryClientProvider
      client={withMySalesCalendar(new QueryClient({ defaultOptions: { queries: { retry: false } } }))}
    >
      <ToDoForTheOrganization
        organization={{ id: SAFRAN, name: 'Safran SA' }}
        recipients={RECIPIENTS}
        onClose={onClose}
      />
    </QueryClientProvider>,
  )
  return screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
}

afterEach(() => theApi.mockReset())

describe('ToDoForTheOrganization', () => {
  it('notes a to-do for the organization, then closes', async () => {
    theApiAnswers(Response.json(aList(true)))
    const onClose = vi.fn()
    const dialog = await openFor(onClose)

    await userEvent.type(await within(dialog).findByLabelText('Ce qu’il y a à faire'), 'Envoyer le CV{Enter}')

    await waitFor(() => expect(onClose).toHaveBeenCalledOnce())
    const notes = theNotes()
    expect(notes.map((request) => new URL(request.url).pathname)).toEqual([TO_DOS])
    expect(await notes[0]?.json()).toEqual({ text: 'Envoyer le CV', dueOn: tomorrow(), dueAt: null })
  })

  it('refuses nothing while it reads the organization’s to-dos', async () => {
    theApiAnswers(Response.json(aList(true)))
    const dialog = await openFor()

    expect(within(dialog).queryByText(/Vous ne pouvez pas/)).not.toBeInTheDocument()
    expect(await within(dialog).findByLabelText('Ce qu’il y a à faire')).toBeInTheDocument()
  })

  it.each([
    ['its to-dos offer no noting', () => Response.json(aList(false))],
    [
      'its to-dos are not for the member',
      () =>
        Response.json(
          { status: 403, title: 'Forbidden' },
          { status: 403, headers: { 'Content-Type': 'application/problem+json' } },
        ),
    ],
  ])('says when %s, and closes on « Retour »', async (_case, answer) => {
    theApiAnswers(answer())
    const onClose = vi.fn()
    const dialog = await openFor(onClose)

    expect(
      await within(dialog).findByText('Vous ne pouvez pas noter d’action à faire pour Safran SA.'),
    ).toBeInTheDocument()
    expect(within(dialog).queryByLabelText('Ce qu’il y a à faire')).not.toBeInTheDocument()
    await userEvent.click(within(dialog).getByRole('button', { name: 'Retour' }))

    expect(onClose).toHaveBeenCalledOnce()
  })

  it('closes on Escape', async () => {
    theApiAnswers(Response.json(aList(true)))
    const onClose = vi.fn()
    await openFor(onClose)

    await userEvent.keyboard('{Escape}')

    expect(onClose).toHaveBeenCalledOnce()
  })
})
