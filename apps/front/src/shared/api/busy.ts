import { useQueries } from '@tanstack/react-query'
import type { Busy } from '@/shared/lib/time-slots'
import { api } from './client'

/** The API answers for 8 hours at most: a day is read in three windows. */
const WINDOW_HOURS = 8
const MINUTES_IN_AN_HOUR = 60
const WINDOWS_A_DAY = 3

/** The reads of the exchanges I planned on a day ("2026-11-26"), from midnight on the browser's clock. */
export const busyQueriesOn = (day: string) =>
  Array.from({ length: WINDOWS_A_DAY }, (_, window) =>
    api.queryOptions('get', '/api/me/planned-exchanges', {
      params: {
        query: {
          startsAt: new Date(`${day}T${String(window * WINDOW_HOURS).padStart(2, '0')}:00`).toISOString(),
          durationInMinutes: WINDOW_HOURS * MINUTES_IN_AN_HOUR,
        },
      },
    }),
  )

/** The exchanges I planned on a day, or undefined until the API has told them all. */
export function useBusyOn(day: string): Busy[] | undefined {
  return useQueries({
    queries: day ? busyQueriesOn(day) : [],
    combine: (reads) =>
      day && reads.every((read) => read.data)
        ? reads.flatMap((read) =>
            (read.data?.items ?? []).map(({ exchange }) => ({
              startsAt: exchange.occurredAt,
              durationInMinutes: exchange.durationInMinutes ?? 0,
            })),
          )
        : undefined,
  })
}
