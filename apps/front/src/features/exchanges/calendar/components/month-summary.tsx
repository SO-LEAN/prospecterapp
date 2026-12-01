import { useTranslation } from 'react-i18next'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { publicHolidaysOnWorkdaysIn } from '@/shared/lib/sales-calendar'
import type { Calendar } from '../queries'

type Props = {
  /** The month the calendar's answer sums up, or none in a week or a day. */
  summed: Calendar['month']
  /** The shown month's first day. */
  month: Date
  calendar: HolidayCalendar
}

/**
 * "11 échanges · 2 à venir · 1 jour férié": the shown month's exchanges and those to come, as the calendar's answer
 * counts them, and the public holidays that fall on a working day. The front holds the public holidays until the core holds
 * the sales calendar, so it reads their number from its own table.
 */
export function MonthSummary({ summed, month, calendar }: Props) {
  const { t } = useTranslation()
  if (!summed) return null

  return (
    <p className="ml-auto text-muted-foreground text-xs">
      {[
        t('calendar.summary.exchanges', { count: summed.exchanges }),
        t('calendar.summary.upcoming', { count: summed.upcoming }),
        t('calendar.summary.publicHolidays', { count: publicHolidaysOnWorkdaysIn(month, calendar) }),
      ].join(' · ')}
    </p>
  )
}
