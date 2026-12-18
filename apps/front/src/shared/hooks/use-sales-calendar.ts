import { useQueries } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import { type SalesCalendar, salesCalendarOf } from '@/shared/lib/sales-calendar'

/**
 * My account's sales calendar around a day: the year before it, its year and the year after it. A screen then looks up
 * the days at its edges and those it steps to, across a new year. Until the API answers, it knows no day. A year's
 * calendar does not change while the member works: it is read once.
 */
export function useSalesCalendar(around: Date): SalesCalendar {
  return useQueries({
    queries: yearsAround(around).map((year) => ({
      ...api.queryOptions('get', '/api/me/sales-calendar', { params: { query: { year } } }),
      staleTime: Number.POSITIVE_INFINITY,
    })),
    combine: (answers) => salesCalendarOf(answers.flatMap(({ data }) => (data ? [data] : []))),
  })
}

const yearsAround = (day: Date) => [day.getFullYear() - 1, day.getFullYear(), day.getFullYear() + 1]
