import { useTranslation } from 'react-i18next'
import { publicHolidaysOnWorkdaysIn, type SalesCalendar } from '@/shared/lib/sales-calendar'
import type { Calendar } from '../queries'

type Props = {
  /** None in a week or a day. */
  summed: Calendar['month']
  month: Date
  calendar: SalesCalendar
}

/** "11 échanges · 2 à venir · 1 jour férié" */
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
