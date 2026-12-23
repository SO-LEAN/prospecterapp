import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { readerTimeZone } from '@/shared/lib/time-zone'

export type ExchangesToProcess = components['schemas']['ExchangesToProcessResource']
export type ExchangeToProcess = ExchangesToProcess['items'][number]
export type ToDoToProcess = ExchangesToProcess['toDos'][number]
export type ContactsToAttach = ExchangesToProcess['contactsToAttach']

/** An exchange whose end passes while the page stays open shows up without a gesture. */
const READ_AGAIN_EVERY_MS = 5 * 60_000

/** The exchanges the oldest first, then the to-dos the most overdue first. */
export const exchangesToProcessQuery = () =>
  api.queryOptions(
    'get',
    '/api/me/exchanges-to-process',
    { params: { query: { timeZone: readerTimeZone() } } },
    { refetchInterval: READ_AGAIN_EVERY_MS },
  )

/** The contacts to attach count too (ADR 0146). */
export const countOf = (toProcess: ExchangesToProcess) =>
  toProcess.items.length + toProcess.toDos.length + toProcess.contactsToAttach.length
