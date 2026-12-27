import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Toaster, toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { ToProcessCount } from '@/features/exchanges/to-process/components/to-process-count'
import { formatCalendarDay } from '@/shared/lib/format'
import { ON_THE_RULE } from '@/shared/ui/feed-section'
import { myAccountIs } from '@/test/my-account'
import { mySalesCalendarIs, withMySalesCalendar } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { chooseTheShortcut } from '@/test/sales-date-picker'
import { THE_MOMENT_OF_THE_TESTS } from '@/test/the-moment-of-the-tests'
import type { ToDo, ToDoInput, ToDoList } from '../queries'
import type { Recipients } from './to-do-form'
import { ContactToDosSection, OrganizationToDosSection, ToDosSection } from './to-dos-section'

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

const aToDo = (toDo: Partial<ToDo>): ToDo => ({
  id: ID,
  text: 'Envoyer mon CV',
  dueOn: '2099-11-14',
  dueAt: null,
  doneAt: null,
  heldBy: { name: { firstName: 'Michel', lastName: 'Maier' }, email: null },
  contact: null,
  _links: {
    self: link(`/api/to-dos/${toDo.id ?? ID}`),
    revise: link(`/api/to-dos/${toDo.id ?? ID}`, 'PATCH'),
    tickOff: link(`/api/to-dos/${toDo.id ?? ID}/done`, 'POST'),
    erase: link(`/api/to-dos/${toDo.id ?? ID}`, 'DELETE'),
  },
  ...toDo,
})

const listOf = (toDos: ToDo[], mayNote = true): ToDoList => ({
  toDos,
  _links: {
    self: link('/api/contacts/x/to-dos'),
    ...(mayNote && { noteToDo: link('/api/contacts/x/to-dos', 'POST') }),
  },
})

async function renderTheList(
  list: ToDoList,
  onNote: (body: ToDoInput, contactId: string | null) => Promise<unknown> = async () => undefined,
  withTheirContact = false,
  onTickedOff?: (toDo: ToDo) => void,
  queryClient = new QueryClient(),
  recipients?: Recipients,
) {
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <ToDosSection
        list={list}
        onNote={onNote}
        withTheirContact={withTheirContact}
        onTickedOff={onTickedOff}
        recipients={recipients}
      />
      <Toaster />
    </QueryClientProvider>,
  )
}

const inDays = (days: number) => {
  const day = new Date(THE_MOMENT_OF_THE_TESTS)
  day.setDate(day.getDate() + days)
  return day
}

const NICOLAS = '0190a1c0-0000-7000-8000-0000000000aa'
const SAFRAN: Recipients = {
  organization: 'Safran SA',
  contacts: [
    {
      id: NICOLAS,
      name: 'Nicolas Bonnet',
      noteToDo: { href: `/api/contacts/${NICOLAS}/to-dos`, method: 'POST' },
    },
  ],
}

const dayOf = (date: Date) =>
  [date.getFullYear(), date.getMonth() + 1, date.getDate()]
    .map((part) => String(part).padStart(2, '0'))
    .join('-')

/** Sonner removes a closed toast after its own timer. Once the test is over, that timer would find no window. */
afterEach(async () => {
  act(() => {
    toast.dismiss()
  })
  await waitFor(() => expect(document.querySelector('[data-sonner-toast]')).toBeNull())
  vi.restoreAllMocks()
  theApi.mockReset()
})

describe('ToDosSection', () => {
  it('shows what is to do on the feed’s timeline, read like an exchange, those done folded under their count', async () => {
    await renderTheList(
      listOf([
        aToDo({ id: 'a', text: 'Envoyer mon CV', dueOn: '2099-11-14', dueAt: '08:30' }),
        aToDo({ id: 'b', text: 'Préparer la démo', doneAt: '2026-11-13T09:00:00+00:00' }),
      ]),
    )

    const [toDo] = within(screen.getByRole('list', { name: 'À faire' })).getAllByRole('listitem')
    expect(toDo).toHaveTextContent(/^sam\. 14 nov\. 2099 8h30Envoyer mon CVTenue par Michel MaierReporter/)
    expect(screen.getByRole('list', { name: 'À faire' })).not.toHaveClass('space-y-2')
    expect(screen.getByText('1 faite')).toHaveClass(ON_THE_RULE)
    expect(screen.getByRole('checkbox', { name: 'Décocher « Préparer la démo »' })).toBeChecked()
    expect(screen.queryByText('Aucune action à faire')).not.toBeInTheDocument()
  })

  it('folds no done to-do while none is done', async () => {
    await renderTheList(listOf([aToDo({})]))

    expect(screen.queryByText(/faite/)).not.toBeInTheDocument()
  })

  it('says « En retard » on a to-do past its day', async () => {
    await renderTheList(listOf([aToDo({ dueOn: '2020-01-02' })]))

    const overdue = screen.getByRole('listitem').querySelector('[data-to-do]')
    expect(overdue).toHaveTextContent(/2\sjanv\.\s2020.*En retard/)
    expect(overdue).toHaveAttribute('data-late')
  })

  it('names the contact of a to-do on the card of an organization', async () => {
    await renderTheList(
      listOf([aToDo({ contact: { id: 'p', name: { firstName: 'Ada', lastName: 'Lovelace' } } })]),
      undefined,
      true,
    )

    expect(screen.getByRole('listitem')).toHaveTextContent('Ada Lovelace')
  })

  it('says there is nothing to do, the button adding one beside its title, no form shown', async () => {
    await renderTheList(listOf([]))

    expect(screen.getByText('Aucune action à faire')).toHaveClass(ON_THE_RULE)
    expect(screen.getAllByRole('button', { name: 'Ajouter' })).toHaveLength(1)
    expect(screen.queryByLabelText('Ce qu’il y a à faire')).not.toBeInTheDocument()
  })

  it('adds a to-do from the button beside its title, in a dialog the text focused, due on the day of a shortcut, by Enter', async () => {
    const onNote = vi.fn(async () => undefined)
    await renderTheList(listOf([aToDo({})]), onNote)
    expect(screen.queryByLabelText('Ce qu’il y a à faire')).not.toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
    const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    const text = within(dialog).getByLabelText('Ce qu’il y a à faire')
    expect(text).toHaveFocus()
    expect(within(dialog).getByLabelText('Pour le')).toHaveTextContent(formatCalendarDay(dayOf(inDays(1))))
    await userEvent.type(text, 'Relancer pour le devis')
    await chooseTheShortcut(userEvent, 'Aujourd’hui', 'Pour le')
    await userEvent.type(text, '{Enter}')

    expect(onNote).toHaveBeenCalledWith(
      { text: 'Relancer pour le devis', dueOn: dayOf(inDays(0)), dueAt: null },
      null,
    )
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
  })

  it('closes the dialog on Escape, adding nothing', async () => {
    const onNote = vi.fn(async () => undefined)
    await renderTheList(listOf([]), onNote)

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
    await userEvent.type(await screen.findByLabelText('Ce qu’il y a à faire'), 'Relancer')
    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(onNote).not.toHaveBeenCalled()
  })

  it('closes the dialog on « Annuler », adding nothing', async () => {
    const onNote = vi.fn(async () => undefined)
    await renderTheList(listOf([]), onNote)

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
    await userEvent.type(await screen.findByLabelText('Ce qu’il y a à faire'), 'Relancer')
    await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Annuler' }))

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(onNote).not.toHaveBeenCalled()
  })

  it('says in the dialog what a new to-do holds', async () => {
    await renderTheList(listOf([]))

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))

    expect(
      await screen.findByRole('dialog', { name: 'Nouvelle action à faire' }),
    ).toHaveAccessibleDescription('Ce qu’il y a à faire, pour quel jour, et à quelle heure si elle compte.')
  })

  it('refuses a to-do without a text', async () => {
    const onNote = vi.fn(async () => undefined)
    await renderTheList(listOf([]), onNote)

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
    await userEvent.click(within(await screen.findByRole('dialog')).getByRole('button', { name: 'Ajouter' }))

    expect(onNote).not.toHaveBeenCalled()
    expect(screen.getByText('Ce champ est obligatoire.')).toBeInTheDocument()
  })

  it('adds one and notes another, the dialog kept open, emptied, focused for the next one, noted as shown', async () => {
    const onNote = vi.fn(async () => undefined)
    await renderTheList(listOf([]), onNote)
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
    const dialog = await screen.findByRole('dialog')
    const text = () => within(dialog).getByLabelText('Ce qu’il y a à faire')
    const due = () => within(dialog).getByLabelText('Pour le')
    const addAnother = () => within(dialog).getByRole('button', { name: 'Ajouter et en noter une autre' })

    await userEvent.type(text(), 'Envoyer mon CV')
    await userEvent.click(due())
    await userEvent.click(await screen.findByRole('button', { name: '8h30' }))
    await userEvent.click(addAnother())
    expect(onNote).toHaveBeenLastCalledWith(
      { text: 'Envoyer mon CV', dueOn: dayOf(inDays(1)), dueAt: '08:30' },
      null,
    )
    expect(screen.getByRole('dialog')).toBeInTheDocument()
    expect(text()).toHaveValue('')
    expect(due().textContent).toBe(formatCalendarDay(dayOf(inDays(1))))
    expect(text()).toHaveFocus()

    await userEvent.type(text(), 'Relancer par e-mail')
    await chooseTheShortcut(userEvent, '+1 semaine', 'Pour le')
    await userEvent.click(addAnother())
    expect(onNote).toHaveBeenLastCalledWith(
      expect.objectContaining({ text: 'Relancer par e-mail', dueOn: dayOf(inDays(7)) }),
      null,
    )
    expect(due().textContent).toBe(formatCalendarDay(dayOf(inDays(1))))

    await userEvent.type(text(), 'Envoyer la plaquette{Enter}')
    expect(screen.queryByText('Ce champ est obligatoire.')).not.toBeInTheDocument()
    expect(onNote).toHaveBeenLastCalledWith(
      { text: 'Envoyer la plaquette', dueOn: dayOf(inDays(1)), dueAt: null },
      null,
    )
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
  })

  it('offers the organization, first and by default, then each of its contacts', async () => {
    await renderTheList(listOf([]), undefined, true, undefined, undefined, SAFRAN)

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))

    const recipients = within(await screen.findByRole('dialog')).getByRole('group', { name: 'Pour' })
    expect(
      within(recipients)
        .getAllByRole('radio')
        .map((radio) => radio.closest('label')?.textContent),
    ).toEqual(['Safran SA', 'Nicolas Bonnet'])
    expect(within(recipients).getByRole('radio', { name: 'Safran SA' })).toBeChecked()
  })

  it('notes it for the organization by default', async () => {
    const onNote = vi.fn(async () => undefined)
    await renderTheList(listOf([]), onNote, true, undefined, undefined, SAFRAN)

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
    await userEvent.type(
      within(await screen.findByRole('dialog')).getByLabelText('Ce qu’il y a à faire'),
      'Préparer la proposition{Enter}',
    )

    expect(onNote).toHaveBeenCalledOnce()
    expect(onNote).toHaveBeenCalledWith(
      { text: 'Préparer la proposition', dueOn: dayOf(inDays(1)), dueAt: null },
      null,
    )
  })

  it('notes it for the contact chosen, once', async () => {
    const onNote = vi.fn(async () => undefined)
    await renderTheList(listOf([]), onNote, true, undefined, undefined, SAFRAN)

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
    const dialog = await screen.findByRole('dialog')
    await userEvent.click(within(dialog).getByRole('radio', { name: 'Nicolas Bonnet' }))
    await userEvent.type(within(dialog).getByLabelText('Ce qu’il y a à faire'), 'Envoyer le CV')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Ajouter' }))

    expect(onNote).toHaveBeenCalledOnce()
    expect(onNote).toHaveBeenCalledWith(
      { text: 'Envoyer le CV', dueOn: dayOf(inDays(1)), dueAt: null },
      NICOLAS,
    )
  })

  it('adds one for the contact chosen and notes another, the next one for the organization again', async () => {
    const onNote = vi.fn(async () => undefined)
    await renderTheList(listOf([]), onNote, true, undefined, undefined, SAFRAN)
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
    const dialog = await screen.findByRole('dialog')

    await userEvent.click(within(dialog).getByRole('radio', { name: 'Nicolas Bonnet' }))
    await userEvent.type(within(dialog).getByLabelText('Ce qu’il y a à faire'), 'Envoyer le CV')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Ajouter et en noter une autre' }))

    expect(onNote).toHaveBeenLastCalledWith(expect.objectContaining({ text: 'Envoyer le CV' }), NICOLAS)
    expect(within(dialog).getByRole('radio', { name: 'Safran SA' })).toBeChecked()
  })

  it('offers no choice of whom it is for to an organization without contacts', async () => {
    await renderTheList(listOf([]), undefined, true, undefined, undefined, {
      organization: 'Solo SARL',
      contacts: [],
    })

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))

    expect(within(await screen.findByRole('dialog')).queryByRole('radio')).not.toBeInTheDocument()
  })

  it('offers no choice of whom it is for without recipients', async () => {
    await renderTheList(listOf([]))

    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))

    expect(within(await screen.findByRole('dialog')).queryByRole('radio')).not.toBeInTheDocument()
  })

  it('offers neither the adding nor the menu without their links', async () => {
    await renderTheList(listOf([aToDo({ _links: { self: link(`/api/to-dos/${ID}`) } })], false))

    expect(screen.queryByRole('button', { name: 'Ajouter' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Actions sur/ })).not.toBeInTheDocument()
    expect(screen.getByRole('checkbox', { name: 'Cocher « Envoyer mon CV »' })).toBeDisabled()
  })

  it('ticks a to-do off, the lists, the calendar and what is to process read again, then tells the page, for it to propose noting the exchange', async () => {
    const toDo = aToDo({})
    theApi.mockResolvedValue(Response.json({ ...toDo, doneAt: '2026-11-13T10:00:00+00:00' }))
    const queryClient = new QueryClient()
    const invalidated = vi.spyOn(queryClient, 'invalidateQueries')
    const onTickedOff = vi.fn()
    await renderTheList(listOf([toDo]), undefined, false, onTickedOff, queryClient)

    await userEvent.click(screen.getByRole('checkbox', { name: 'Cocher « Envoyer mon CV »' }))

    expect(onTickedOff).toHaveBeenCalledWith(toDo)
    const request = theApi.mock.calls[0]?.[0] as Request
    expect([request.method, new URL(request.url).pathname]).toEqual(['POST', `/api/to-dos/${ID}/done`])
    expect(invalidated.mock.calls.map(([filters]) => filters?.queryKey)).toEqual([
      ['get', '/api/contacts/{id}/to-dos'],
      ['get', '/api/organizations/{id}/to-dos'],
      ['get', '/api/me/to-dos'],
      ['get', '/api/me/calendar'],
      ['get', '/api/me/exchanges-to-process'],
    ])
  })

  it('ticks a to-do off on a card as everywhere, its toast offering to take the tick back', async () => {
    const toDo = aToDo({})
    const onTickedOff = vi.fn()
    theApi.mockResolvedValue(
      Response.json({ ...toDo, doneAt: '2026-11-13T10:00:00+00:00', _links: { untick: link('', 'DELETE') } }),
    )
    await renderTheList(listOf([toDo]), undefined, false, onTickedOff)

    await userEvent.click(screen.getByRole('checkbox', { name: /^Cocher/ }))

    await waitFor(() => expect(onTickedOff).toHaveBeenCalledWith(toDo))
    const told = (await screen.findByText('Envoyer mon CV : fait')).closest(
      '[data-sonner-toast]',
    ) as HTMLElement
    expect(within(told).getByRole('button', { name: 'Annuler' })).toBeInTheDocument()
  })

  it('revises a to-do from « Reporter », from what it was', async () => {
    theApi.mockResolvedValue(Response.json(aToDo({ text: 'Envoyer mon CV à jour' })))
    await renderTheList(listOf([aToDo({})]))

    await userEvent.click(screen.getByRole('button', { name: 'Reporter' }))
    const revision = await screen.findByRole('dialog')
    const text = within(revision).getByLabelText('Ce qu’il y a à faire')
    expect(text).toHaveValue('Envoyer mon CV')
    await userEvent.clear(text)
    await userEvent.type(text, 'Envoyer mon CV à jour')
    await userEvent.click(within(revision).getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    const request = theApi.mock.calls[0]?.[0] as Request
    expect([request.method, new URL(request.url).pathname]).toEqual(['PATCH', `/api/to-dos/${ID}`])
    expect(await request.json()).toMatchObject({ text: 'Envoyer mon CV à jour', dueOn: '2099-11-14' })
  })

  it('erases a to-do from its menu', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    await renderTheList(listOf([aToDo({})]))

    await userEvent.click(screen.getByRole('button', { name: 'Actions sur « Envoyer mon CV »' }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Supprimer' }))

    const request = theApi.mock.calls[0]?.[0] as Request
    expect([request.method, new URL(request.url).pathname]).toEqual(['DELETE', `/api/to-dos/${ID}`])
  })
})

describe('ContactToDosSection', () => {
  const CONTACT = '0190a1c0-0000-7000-8000-0000000000cc'

  const NOTHING_TO_PROCESS = { items: [], toDos: [], contactsToAttach: [] }
  const answerLater = () => new Promise((answered) => setTimeout(answered, 50))

  /**
   * The API, before the tick and once its lists are read again. The ticked to-do leaves « À faire » for the done ones,
   * and « À traiter », which the app's menu counts, answers after the contact's list.
   */
  const theApiBeforeAndAfterTheTick = (toDo: ToDo) => {
    let ticked = false
    const done = { ...toDo, doneAt: '2026-11-13T10:00:00+00:00' }
    theApi.mockImplementation(async (input) => {
      const request = input as Request
      if (request.method === 'POST') {
        ticked = true
        return Response.json(done)
      }
      if (new URL(request.url).pathname !== '/api/me/exchanges-to-process') {
        return Response.json(listOf([ticked ? done : toDo]))
      }
      if (ticked) await answerLater()
      return Response.json(NOTHING_TO_PROCESS)
    })
  }

  it('shows its to-dos as the « À faire » section of the contact’s activity, with the gesture that adds one', async () => {
    theApi.mockResolvedValue(Response.json(listOf([aToDo({ text: 'Envoyer le CV' })])))

    await renderInARouter(
      <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
        <ContactToDosSection contactId={CONTACT} />
      </QueryClientProvider>,
    )

    const section = await screen.findByRole('region', { name: 'À faire' })
    expect(within(section).getByRole('heading', { name: 'À faire' })).toBeInTheDocument()
    expect(within(section).getByRole('listitem')).toHaveTextContent('Envoyer le CV')
    expect(within(section).getByRole('button', { name: 'Ajouter' })).toBeInTheDocument()
    expect(section.closest('[data-slot="card"]')).toBeNull()
  })

  it("notes a to-do for the contact where their to-dos' link points", async () => {
    const CONTACT_TO_DOS = `/api/contacts/${CONTACT}/to-dos`
    theApi.mockImplementation(async (input) =>
      (input as Request).method === 'POST'
        ? Response.json(aToDo({}), { status: 201 })
        : Response.json({
            toDos: [],
            _links: { self: link(CONTACT_TO_DOS), noteToDo: link(CONTACT_TO_DOS, 'POST') },
          }),
    )
    await renderInARouter(
      <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
        <ContactToDosSection contactId={CONTACT} />
      </QueryClientProvider>,
    )

    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter' }))
    await userEvent.type(
      within(await screen.findByRole('dialog')).getByLabelText('Ce qu’il y a à faire'),
      'Envoyer le CV{Enter}',
    )

    await waitFor(() =>
      expect(
        theApi.mock.calls
          .map(([input]) => input as Request)
          .filter((request) => request.method === 'POST')
          .map((request) => new URL(request.url).pathname),
      ).toEqual([CONTACT_TO_DOS]),
    )
  })

  it('tells the page the to-do is ticked off, though the list read again has taken its line away', async () => {
    const toDo = aToDo({})
    theApiBeforeAndAfterTheTick(toDo)
    const onTickedOff = vi.fn()
    await renderInARouter(
      <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
        <ToProcessCount />
        <ContactToDosSection contactId={CONTACT} onTickedOff={onTickedOff} />
      </QueryClientProvider>,
    )

    await userEvent.click(await screen.findByRole('checkbox', { name: 'Cocher « Envoyer mon CV »' }))

    await waitFor(() => expect(screen.getByText('1 faite')).toBeInTheDocument())
    await waitFor(() => expect(onTickedOff).toHaveBeenCalledWith(toDo))
  })
})

describe('OrganizationToDosSection', () => {
  const ORGANIZATION = '0190a1c0-0000-7000-8000-0000000000bb'

  const ORGANIZATION_TO_DOS = `/api/organizations/${ORGANIZATION}/to-dos`
  const theOrganizationsList: ToDoList = {
    toDos: [],
    _links: { self: link(ORGANIZATION_TO_DOS), noteToDo: link(ORGANIZATION_TO_DOS, 'POST') },
  }

  const theListThenTheNewToDo = () =>
    theApi.mockImplementation(async (input) =>
      (input as Request).method === 'POST'
        ? Response.json(aToDo({}), { status: 201 })
        : Response.json(theOrganizationsList),
    )

  const theNotes = () =>
    theApi.mock.calls.map(([input]) => input as Request).filter((request) => request.method === 'POST')

  async function noteFrom(recipient: string, recipients: Recipients = SAFRAN) {
    await renderInARouter(
      <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
        <OrganizationToDosSection organizationId={ORGANIZATION} recipients={recipients} />
        <Toaster />
      </QueryClientProvider>,
    )
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter' }))
    const dialog = await screen.findByRole('dialog')
    await userEvent.click(within(dialog).getByRole('radio', { name: recipient }))
    await userEvent.type(within(dialog).getByLabelText('Ce qu’il y a à faire'), 'Envoyer le CV{Enter}')
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
  }

  it('shows its to-dos as the « À faire » section of the organization’s activity, with the gesture that adds one', async () => {
    theApi.mockResolvedValue(Response.json(listOf([aToDo({ text: 'Envoyer le CV' })])))

    await renderInARouter(
      <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
        <OrganizationToDosSection organizationId={ORGANIZATION} recipients={SAFRAN} />
      </QueryClientProvider>,
    )

    const section = await screen.findByRole('region', { name: 'À faire' })
    expect(within(section).getByRole('heading', { name: 'À faire' })).toBeInTheDocument()
    expect(within(section).getByRole('listitem')).toHaveTextContent('Envoyer le CV')
    expect(within(section).getByRole('button', { name: 'Ajouter' })).toBeInTheDocument()
    expect(section).not.toHaveTextContent('Aucune action à faire')
    expect(section.closest('[data-slot="card"]')).toBeNull()
    expect(within(section).getByRole('heading', { name: 'À faire' })).toHaveClass(ON_THE_RULE)
  })

  async function renderTheSection(list: ToDoList) {
    theApi.mockResolvedValue(Response.json(list))
    await renderInARouter(
      <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
        <OrganizationToDosSection organizationId={ORGANIZATION} recipients={SAFRAN} />
      </QueryClientProvider>,
    )
    return screen.findByRole('region', { name: 'À faire' })
  }

  it('names the contact each to-do is for', async () => {
    const section = await renderTheSection(
      listOf([aToDo({ contact: { id: NICOLAS, name: { firstName: 'Nicolas', lastName: 'Bonnet' } } })]),
    )

    expect(within(section).getByRole('listitem')).toHaveTextContent('Nicolas Bonnet')
  })

  it('says nothing is to do while the organization has no to-do', async () => {
    const section = await renderTheSection(listOf([]))

    expect(section).toHaveTextContent('Aucune action à faire')
  })

  it('says nothing is to do once every to-do is done, its done ones folded under their count', async () => {
    const section = await renderTheSection(listOf([aToDo({ doneAt: '2026-11-20T09:00:00+00:00' })]))

    expect(section).toHaveTextContent('Aucune action à faire')
    expect(within(section).getByText('1 faite')).toBeInTheDocument()
    expect(within(section).getByRole('list', { name: 'Faites', hidden: true })).toHaveTextContent(
      'Envoyer mon CV',
    )
  })

  it('offers no « Ajouter » when the list does not link the noting of a to-do', async () => {
    const section = await renderTheSection(listOf([], false))

    expect(within(section).queryByRole('button', { name: 'Ajouter' })).not.toBeInTheDocument()
  })

  it('notes the to-do of the organization by default, by one request', async () => {
    theListThenTheNewToDo()

    await noteFrom('Safran SA')

    const notes = theNotes()
    expect(notes.map((request) => new URL(request.url).pathname)).toEqual([
      `/api/organizations/${ORGANIZATION}/to-dos`,
    ])
    expect(await notes[0]?.json()).toEqual({ text: 'Envoyer le CV', dueOn: dayOf(inDays(1)), dueAt: null })
  })

  it('notes the to-do of the contact chosen, by one request', async () => {
    theListThenTheNewToDo()

    await noteFrom('Nicolas Bonnet')

    const notes = theNotes()
    expect(notes.map((request) => new URL(request.url).pathname)).toEqual([`/api/contacts/${NICOLAS}/to-dos`])
    expect(await notes[0]?.json()).toEqual({ text: 'Envoyer le CV', dueOn: dayOf(inDays(1)), dueAt: null })
  })

  it("notes the to-do of the contact chosen among several, where that contact's link points", async () => {
    const CLAIRE = '0190a1c0-0000-7000-8000-0000000000dd'
    theListThenTheNewToDo()

    await noteFrom('Claire Dubois', {
      ...SAFRAN,
      contacts: [
        ...SAFRAN.contacts,
        {
          id: CLAIRE,
          name: 'Claire Dubois',
          noteToDo: { href: `/api/contacts/${CLAIRE}/to-dos`, method: 'POST' },
        },
      ],
    })

    expect(theNotes().map((request) => new URL(request.url).pathname)).toEqual([
      `/api/contacts/${CLAIRE}/to-dos`,
    ])
  })
})
