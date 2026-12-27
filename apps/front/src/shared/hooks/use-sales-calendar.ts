import { type QueryClient, useQueries } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import type { components } from '@/shared/api/schema'
import { type SalesCalendar, salesCalendarOf } from '@/shared/lib/sales-calendar'

type SalesCalendarAnswer = components['schemas']['SalesCalendarResource']

export function useSalesCalendar(around: Date): SalesCalendar {
  return useQueries({ queries: salesCalendarQueriesAround(around), combine: joined })
}

/** A year the API fails to answer leaves only the weekends: the page shows anyway. */
export const readMySalesCalendarAround = (queryClient: QueryClient, around: Date) =>
  Promise.all(
    salesCalendarQueriesAround(around).map((query) =>
      ensureSharedQueryData(queryClient, { ...query, retry: false }).catch(() => undefined),
    ),
  )

/** A year's calendar does not change while the member works: it is read once, even when the API failed to answer it. */
const salesCalendarQueriesAround = (around: Date) =>
  yearsAround(around).map((year) => ({
    ...api.queryOptions('get', '/api/me/sales-calendar', { params: { query: { year } } }),
    staleTime: Number.POSITIVE_INFINITY,
    retryOnMount: false,
  }))

const yearsAround = (day: Date) => [day.getFullYear() - 1, day.getFullYear(), day.getFullYear() + 1]

/** TanStack Query keeps the joined calendar between renders only while this function stays the same. */
const joined = (answers: readonly { data?: SalesCalendarAnswer }[]) =>
  salesCalendarOf(answers.flatMap(({ data }) => (data ? [data] : [])))
