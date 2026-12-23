import type { ContactsToAttach, ExchangesToProcess, ExchangeToProcess, ToDoToProcess } from './queries'

export type QueueLine =
  | { kind: 'exchange'; key: string; item: ExchangeToProcess }
  | { kind: 'toDo'; key: string; toDo: ToDoToProcess }
  | { kind: 'contactToAttach'; key: string; contact: ContactsToAttach[number] }

type Timed = QueueLine & { moment: number }

const START_OF_THE_DAY = '00:00'

/** In the browser's time zone. A to-do without an hour stands at its day's start. */
const momentOfToDo = ({ dueOn, dueAt }: ToDoToProcess['toDo']) =>
  Date.parse(`${dueOn}T${dueAt ?? START_OF_THE_DAY}`)

const byMoment = (one: Timed, other: Timed) => one.moment - other.moment

/**
 * The exchanges and the to-dos come by moment, the oldest first. The contacts to attach follow, in the API's order:
 * the first to be erased first.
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
