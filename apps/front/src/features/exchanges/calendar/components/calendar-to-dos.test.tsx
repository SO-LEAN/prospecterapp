import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { parseDay, periodOf, type View } from '../dates'
import type { LegendEntry } from '../legend'
import { type Calendar, type CalendarExchange, type CalendarToDo, calendarQuery } from '../queries'
import { CalendarPage } from './calendar-page'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const NOW = new Date(2026, 10, 13, 10, 0)
const TODAY = parseDay('2026-11-13')
const CALENDAR_LINKS = { self: { href: '/api/me/calendar', method: 'GET' } }

let identity = 0
const aToDo = (text: string, dueOn: string, toDo: Partial<CalendarToDo> = {}): CalendarToDo => {
  const id = `0190a1c0-0000-7000-8000-${String(++identity).padStart(12, '0')}`
  return {
    id,
    text,
    dueOn,
    dueAt: null,
    doneAt: null,
    heldBy: { name: { firstName: 'Ada', lastName: 'Lovelace' } },
    contact: null,
    _links: {
      self: { href: `/api/to-dos/${id}`, method: 'GET' },
      revise: { href: `/api/to-dos/${id}`, method: 'PATCH' },
      tickOff: { href: `/api/to-dos/${id}/done`, method: 'POST' },
    },
    ...toDo,
  }
}

const aPlannedCall = (occurredAt: Date): CalendarExchange => ({
  exchange: {
    id: '0190a1c0-0000-7000-8000-00000000e000',
    channel: 'call',
    direction: 'outbound',
    occurredAt: occurredAt.toISOString(),
    status: 'planned',
    durationInMinutes: 30,
    textFlagged: false,
    textToRedact: false,
    toRedact: false,
    organizationIds: [],
    attachmentCount: 0,
    contactToAttach: false,
    bookedByLink: false,
    createdByAnAI: false,
    _links: { self: { href: '/api/exchanges/0190a1c0-0000-7000-8000-00000000e000', method: 'GET' } },
  },
  interlocutor: {
    kind: 'person',
    id: '0190a1c0-0000-7000-8000-00000000a000',
    name: 'Ada Lovelace',
    presence: 'present',
  },
})

/** The box that the route gives each to-do, because a feature never imports another. */
const theBoxOf = (toDo: CalendarToDo) => (
  <input type="checkbox" aria-label={`La case de ${toDo.text}`} defaultChecked={Boolean(toDo.doneAt)} />
)

async function showTheCalendar(view: View, calendar: Partial<Calendar>, hidden: LegendEntry[] = []) {
  const reviseToDo = vi.fn()
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  mySalesCalendarIs(queryClient)
  queryClient.setQueryData(calendarQuery(periodOf(view, TODAY)).queryKey, {
    items: [],
    toDos: [],
    late: [],
    _links: CALENDAR_LINKS,
    ...calendar,
  })
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <CalendarPage
        view={view}
        day={TODAY}
        onShow={vi.fn()}
        onShowToday={vi.fn()}
        hidden={hidden}
        onFilter={vi.fn()}
        interlocutorSearch={() => null}
        toDoBox={theBoxOf}
        reviseToDo={reviseToDo}
      />
    </QueryClientProvider>,
  )
  return reviseToDo
}

/** The pill that draws a to-do: its amber edge, or its soft fill once done. */
const thePillOf = (text: string) => screen.getByText(text).closest('[data-slot="to-do-pill"]')

/** What a browser carries from the dragged to-do to where it is dropped. */
function aDrag() {
  const carried = new Map<string, string>()
  return {
    get types() {
      return [...carried.keys()]
    },
    setData: (type: string, value: string) => carried.set(type, value),
    getData: (type: string) => carried.get(type) ?? '',
  }
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(NOW)
  theApi.mockImplementation(async () => Response.json({}))
})

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

describe('the to-dos of my calendar', () => {
  it('stand in the band of their day without an hour, at their hour with one', async () => {
    await showTheCalendar('week', {
      toDos: [
        aToDo('Envoyer mon CV', '2026-11-14'),
        aToDo('Appeler la RH', '2026-11-14', { dueAt: '10:00' }),
      ],
    })

    const band = screen.getByRole('list', { name: 'Toute la journée du samedi 14 novembre 2026' })
    expect(within(band).getByText('Envoyer mon CV')).toBeInTheDocument()
    expect(within(band).queryByText('Appeler la RH')).not.toBeInTheDocument()
    const hours = screen.getByRole('list', { name: 'samedi 14 novembre 2026, week-end' })
    expect(within(hours).getByText('Appeler la RH')).toBeInTheDocument()
    expect(within(hours).getByText('10h00')).toBeInTheDocument()
  })

  it('write their hour without a leading zero', async () => {
    await showTheCalendar('week', { toDos: [aToDo('Appeler la RH', '2026-11-14', { dueAt: '08:30' })] })

    expect(screen.getByText('8h30')).toBeInTheDocument()
  })

  it('end a text too long for their pill with an ellipsis, the whole text in its tooltip', async () => {
    const text = 'Envoyer le dossier de candidature complet à la responsable du recrutement'
    await showTheCalendar('month', { toDos: [aToDo(text, '2026-11-12')] })

    expect(screen.getByText(text)).toHaveClass('truncate')
    expect(screen.getByText(text)).toHaveAttribute('title', text)
  })

  it('come first in the list of a day of the month, the late ones said', async () => {
    const late = aToDo('Envoyer mon CV', '2026-11-16', { dueAt: '08:30' })
    await showTheCalendar('month', {
      toDos: [late, aToDo('Relancer ACME', '2026-11-16'), aToDo('Préparer le salon', '2026-11-16')],
      items: [aPlannedCall(new Date(2026, 10, 16, 14, 0))],
      late: [late.id],
    })

    await userEvent.click(screen.getByRole('button', { name: /1 de plus/ }))

    expect(
      within(screen.getByRole('dialog', { name: 'Lundi 16 novembre 2026' }))
        .getAllByRole('listitem')
        .map((entry) => entry.textContent),
    ).toEqual(['8h30Envoyer mon CVEn retard', 'Relancer ACME', 'Préparer le salon', '14h00Ada Lovelace'])
  })

  it('take the amber edge while to do, with the box the page gives them', async () => {
    await showTheCalendar('month', { toDos: [aToDo('Envoyer mon CV', '2026-11-12')] })

    expect(thePillOf('Envoyer mon CV')).toHaveClass('border-event-todo')
    expect(thePillOf('Envoyer mon CV')).toContainElement(
      screen.getByRole('checkbox', { name: 'La case de Envoyer mon CV' }),
    )
  })

  it('stay done, filled, struck through, with the box the page gives them', async () => {
    await showTheCalendar('month', {
      toDos: [aToDo('Envoyer mon CV', '2026-11-12', { doneAt: '2026-11-12T09:00:00+01:00' })],
    })

    expect(screen.getByRole('checkbox', { name: 'La case de Envoyer mon CV' })).toBeChecked()
    expect(thePillOf('Envoyer mon CV')).toHaveClass('bg-event-todo-soft', 'line-through')
  })

  it('flag what is late by an icon and its words, never the colour alone', async () => {
    const late = aToDo('Envoyer mon CV', '2026-11-12')
    const call = aPlannedCall(new Date(2026, 10, 12, 14, 0))
    await showTheCalendar('agenda', {
      toDos: [late, aToDo('Relancer', '2026-11-14')],
      items: [call],
      late: [late.id, call.exchange.id],
    })

    expect(screen.getByText('Envoyer mon CV').closest('[data-late]')).toHaveTextContent('En retard')
    expect(thePillOf('Envoyer mon CV')).toHaveClass('border-l-destructive')
    expect(screen.getByText('En retard', { selector: 'span' })).toHaveClass('font-medium')
    expect(screen.getByText('Relancer').closest('[data-late]')).toBeNull()
    expect(screen.getByRole('button', { name: '14h00, Appel avec Ada Lovelace, En retard' })).toHaveAttribute(
      'data-late',
    )
  })

  it('say they are late to screen readers alone where there is no room', async () => {
    const late = aToDo('Envoyer mon CV', '2026-11-12')
    await showTheCalendar('month', { toDos: [late], late: [late.id] })

    expect(screen.getByText('En retard', { selector: 'span' })).toHaveClass('sr-only')
  })

  it('pulse once only, and not at all when the motion is reduced', async () => {
    const late = aToDo('Envoyer mon CV', '2026-11-12')
    await showTheCalendar('month', { toDos: [late], late: [late.id] })

    expect(screen.getByText('Envoyer mon CV').closest('[data-late]')).toHaveClass('min-w-0', 'rounded-md')

    expect(screen.getByText('Envoyer mon CV').closest('[data-late]')).toHaveClass(
      'motion-safe:animate-late-once',
    )
  })

  it('are dropped on another day, their hour kept', async () => {
    const toDo = aToDo('Appeler la RH', '2026-11-14', { dueAt: '10:00' })
    const reviseToDo = await showTheCalendar('month', { toDos: [toDo] })
    const drag = aDrag()

    fireEvent.dragStart(screen.getByText('Appeler la RH'), { dataTransfer: drag })
    fireEvent.dragOver(screen.getByRole('listitem', { name: 'lundi 16 novembre 2026' }), {
      dataTransfer: drag,
    })
    fireEvent.drop(screen.getByRole('listitem', { name: 'lundi 16 novembre 2026' }), { dataTransfer: drag })

    expect(reviseToDo).toHaveBeenCalledWith(toDo._links.revise, {
      text: 'Appeler la RH',
      dueOn: '2026-11-16',
      dueAt: '10:00',
    })
  })

  it('stay on their day when dropped there', async () => {
    const toDo = aToDo('Appeler la RH', '2026-11-14')
    const reviseToDo = await showTheCalendar('month', { toDos: [toDo] })
    const drag = aDrag()

    fireEvent.dragStart(screen.getByText('Appeler la RH'), { dataTransfer: drag })
    fireEvent.drop(screen.getByRole('listitem', { name: 'samedi 14 novembre 2026, week-end' }), {
      dataTransfer: drag,
    })

    expect(reviseToDo).not.toHaveBeenCalled()
  })

  it('leave the calendar while the legend hides them', async () => {
    await showTheCalendar(
      'agenda',
      {
        toDos: [aToDo('Envoyer mon CV', '2026-11-13')],
        items: [aPlannedCall(new Date(2026, 10, 16, 14, 0))],
      },
      ['toDo'],
    )

    expect(screen.queryByText('Envoyer mon CV')).not.toBeInTheDocument()
    expect(screen.getByText('Ada Lovelace')).toBeInTheDocument()
  })
})
