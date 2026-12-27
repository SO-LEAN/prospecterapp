import type { QueryClient } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { readerTimeZone } from '@/shared/lib/time-zone'
import { addDays, neighbourOf, type Period, periodOf, queryOf, type View } from './dates'

export type Calendar = components['schemas']['CalendarResource']
export type CalendarExchange = Calendar['items'][number]
export type CalendarToDo = Calendar['toDos'][number]

/** The days around the shown one are read ahead, so going to the next day is instant. */
const DAYS_READ_AHEAD = 3

export const calendarQuery = (period: Period) =>
  api.queryOptions('get', '/api/me/calendar', {
    params: { query: { ...queryOf(period), timeZone: readerTimeZone() } },
  })

export function readTheNeighbourAhead(queryClient: QueryClient, view: View, day: Date, step: 1 | -1) {
  void queryClient.prefetchQuery(calendarQuery(periodOf(view, neighbourOf(view, day, step))))
}

export function readTheDaysAroundAhead(queryClient: QueryClient, day: Date) {
  for (let distance = 1; distance <= DAYS_READ_AHEAD; distance++) {
    void queryClient.prefetchQuery(calendarQuery(periodOf('day', addDays(day, distance))))
    void queryClient.prefetchQuery(calendarQuery(periodOf('day', addDays(day, -distance))))
  }
}
