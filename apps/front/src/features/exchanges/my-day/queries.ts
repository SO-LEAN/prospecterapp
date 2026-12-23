import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { periodOf, queryOf } from '../calendar/dates'

export type MyDay = components['schemas']['MyDayResource']
export type DayExchange = MyDay['today'][number]

/** In the browser's time zone. */
export const myDayQuery = (day: Date) =>
  api.queryOptions('get', '/api/me/day', { params: { query: queryOf(periodOf('day', day)) } })

/** Its own key keeps it out of the reads that a gesture asks for at once. */
export const myDayToRemindQuery = (day: Date) =>
  api.queryOptions(
    'get',
    '/api/me/day',
    { params: { query: queryOf(periodOf('day', day)) } },
    { enabled: false, staleTime: 0 },
  )
