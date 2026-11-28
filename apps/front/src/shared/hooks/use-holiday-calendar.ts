import { useQuery } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { holidayCalendarOf } from '@/shared/lib/sales-calendar'

/** The public holidays of my account's region, read from its address. The national ones until the account is read. */
export function useHolidayCalendar(): HolidayCalendar {
  const { data } = useQuery({
    ...api.queryOptions('get', '/api/me'),
    select: (account) => holidayCalendarOf(account.organization.address),
  })

  return data ?? 'national'
}
