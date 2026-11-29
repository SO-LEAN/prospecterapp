import { useQuery } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { holidayCalendarOf } from '@/shared/lib/sales-calendar'

/**
 * The public holidays of my account's region, read from its address. Until the account is read, they are the national
 * ones. The app shell has read my account already: a date picker that opens does not read it again.
 */
export function useHolidayCalendar(): HolidayCalendar {
  const { data } = useQuery({
    ...api.queryOptions('get', '/api/me'),
    staleTime: Number.POSITIVE_INFINITY,
    select: (account) => holidayCalendarOf(account.organization.address),
  })

  return data ?? 'national'
}
