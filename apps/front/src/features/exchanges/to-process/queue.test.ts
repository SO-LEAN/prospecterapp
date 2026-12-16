import { describe, expect, it } from 'vitest'
import type { ContactsToAttach, ExchangesToProcess, ExchangeToProcess, ToDoToProcess } from './queries'
import { queueOf } from './queue'

let lastId = 0
const nextId = () => `0190a1c0-0000-7000-8000-${String(++lastId).padStart(12, '0')}`

/** A call planned at `occurredAt`, whose end has passed. */
const aCall = (occurredAt: Date): ExchangeToProcess => {
  const id = nextId()
  return {
    exchange: {
      id,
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
      _links: { self: { href: `/api/exchanges/${id}`, method: 'GET' } },
    },
    interlocutor: { kind: 'person', id: nextId(), name: 'Ada Lovelace', presence: 'present' },
  }
}

/** A to-do due on `dueOn`, at `dueAt` when given. */
const aToDo = (dueOn: string, dueAt: string | null, daysOverdue: number): ToDoToProcess => {
  const id = nextId()
  return {
    toDo: {
      id,
      text: 'Envoyer mon CV',
      dueOn,
      dueAt,
      doneAt: null,
      heldBy: { name: { firstName: 'Michel', lastName: 'Maier' } },
      contact: null,
      _links: { self: { href: `/api/to-dos/${id}`, method: 'GET' } },
    },
    daysOverdue,
  }
}

const aContactToAttach = (): ContactsToAttach[number] => {
  const id = nextId()
  return {
    id,
    name: { firstName: 'Grace', lastName: 'Hopper' },
    email: 'grace@acme.fr',
    lastMeetingAt: new Date(2026, 10, 12, 9).toISOString(),
    erasableFrom: new Date(2026, 11, 12).toISOString(),
    _links: { self: { href: `/api/contacts/${id}`, method: 'GET' } },
  }
}

const toProcess = (
  items: ExchangeToProcess[],
  toDos: ToDoToProcess[] = [],
  contactsToAttach: ContactsToAttach = [],
): ExchangesToProcess => ({
  items,
  toDos,
  contactsToAttach,
  toFollowUp: 0,
  sleepingOpportunities: 0,
  _links: { self: { href: '/api/me/exchanges-to-process', method: 'GET' } },
})

const keysOf = (queue: ReturnType<typeof queueOf>) => queue.map((line) => line.key)

describe('the queue of what is to process', () => {
  it('puts a to-do late by four days before a call ended yesterday', () => {
    const call = aCall(new Date(2026, 10, 12, 14, 30))
    const late = aToDo('2026-11-09', null, 4)

    expect(keysOf(queueOf(toProcess([call], [late])))).toEqual([late.toDo.id, call.exchange.id])
  })

  it("orders today's to-dos and exchanges by hour, a to-do without an hour first", () => {
    const atNine = aCall(new Date(2026, 10, 13, 9, 0))
    const atEleven = aToDo('2026-11-13', '11:00', 0)
    const atEight = aToDo('2026-11-13', '08:00', 0)
    const allDay = aToDo('2026-11-13', null, 0)

    expect(keysOf(queueOf(toProcess([atNine], [atEleven, atEight, allDay])))).toEqual([
      allDay.toDo.id,
      atEight.toDo.id,
      atNine.exchange.id,
      atEleven.toDo.id,
    ])
  })

  it('puts the contacts to attach after the exchanges and the to-dos, in the order the API gives them', () => {
    const call = aCall(new Date(2026, 10, 12, 14, 30))
    const toDo = aToDo('2026-11-13', '11:00', 0)
    const grace = aContactToAttach()
    const ada = aContactToAttach()

    expect(keysOf(queueOf(toProcess([call], [toDo], [grace, ada])))).toEqual([
      call.exchange.id,
      toDo.toDo.id,
      grace.id,
      ada.id,
    ])
  })
})
