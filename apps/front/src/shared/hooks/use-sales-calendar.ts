import { type QueryClient, useQueries } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import type { components } from '@/shared/api/schema'
import { type SalesCalendar, salesCalendarOf } from '@/shared/lib/sales-calendar'

type SalesCalendarAnswer = components['schemas']['SalesCalendarResource']

/**
 * My account's sales calendar around a day: the year before it, its year and the year after it. A screen then looks up
 * the days at its edges and those it steps to, across a new year. Until the API answers, it knows no day. A year's
 * calendar does not change while the member works: it is read once.
 */
export function useSalesCalendar(around: Date): SalesCalendar {
  return useQueries({ queries: salesCalendarQueriesAround(around), combine: joined })
}

/**
 * Reads my account's sales calendar around a day before a page shows, so that the page and its forms know the public
 * holidays from their first render. A year the API fails to answer leaves only the weekends: the page shows anyway.
 */
export const readMySalesCalendarAround = (queryClient: QueryClient, around: Date) =>
  Promise.all(
    salesCalendarQueriesAround(around).map((query) =>
      ensureSharedQueryData(queryClient, { ...query, retry: false }).catch(() => undefined),
    ),
  )

const salesCalendarQueriesAround = (around: Date) =>
  yearsAround(around).map((year) => ({
    ...api.queryOptions('get', '/api/me/sales-calendar', { params: { query: { year } } }),
    staleTime: Number.POSITIVE_INFINITY,
  }))

const yearsAround = (day: Date) => [day.getFullYear() - 1, day.getFullYear(), day.getFullYear() + 1]

/** Declared once: TanStack Query keeps the joined calendar between renders only while this function stays the same. */
const joined = (answers: readonly { data?: SalesCalendarAnswer }[]) =>
  salesCalendarOf(answers.flatMap(({ data }) => (data ? [data] : [])))
