import { api } from '@/shared/api/client'
import { readerTimeZone } from '@/shared/lib/time-zone'

export const myBookingPageQuery = () =>
  api.queryOptions('get', '/api/me/booking-page', { params: { query: { timeZone: readerTimeZone() } } })

export const publicBookingPageQuery = (code: string) =>
  api.queryOptions('get', '/api/booking-pages/{code}', { params: { path: { code } } })
