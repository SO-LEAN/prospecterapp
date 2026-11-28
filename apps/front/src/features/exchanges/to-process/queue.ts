import type { ContactsToAttach, ExchangesToProcess, ExchangeToProcess, ToDoToProcess } from './queries'

/** One line of « À traiter »: an exchange to handle, a to-do to do or a contact to attach. */
export type QueueLine =
  | { kind: 'exchange'; key: string; item: ExchangeToProcess }
  | { kind: 'toDo'; key: string; toDo: ToDoToProcess }
  | { kind: 'contactToAttach'; key: string; contact: ContactsToAttach[number] }

type Timed = QueueLine & { moment: number }

const START_OF_THE_DAY = '00:00'

/** A to-do's moment in the browser's time zone: its day, at its hour when it has one, or else at its start. */
const momentOfToDo = ({ dueOn, dueAt }: ToDoToProcess['toDo']) =>
  Date.parse(`${dueOn}T${dueAt ?? START_OF_THE_DAY}`)

const byMoment = (one: Timed, other: Timed) => one.moment - other.moment

/**
 * Everything to process in one queue. The exchanges and the to-dos come by moment: the late ones first, the oldest
 * first, then today's by hour. The contacts to attach follow, in the API's order: the first to be erased first.
 */
export function queueOf({ items, toDos, contactsToAttach }: ExchangesToProcess): QueueLine[] {
  const exchanges = items.map(
    (item): Timed => ({
      kind: 'exchange',
      key: item.exchange.id,
      item,
      moment: Date.parse(item.exchange.occurredAt),
    }),
  )
  const toDosToDo = toDos.map(
    (toDo): Timed => ({ kind: 'toDo', key: toDo.toDo.id, toDo, moment: momentOfToDo(toDo.toDo) }),
  )
  const contacts = contactsToAttach.map(
    (contact): QueueLine => ({ kind: 'contactToAttach', key: contact.id, contact }),
  )

  return [...[...exchanges, ...toDosToDo].toSorted(byMoment), ...contacts]
}
