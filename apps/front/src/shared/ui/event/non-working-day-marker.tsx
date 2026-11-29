import { TriangleAlert } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { formatWeekdayName } from '@/shared/lib/format'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { isWorkingDay } from '@/shared/lib/sales-calendar'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { MARKER } from './markers'

type Props = {
  /** The exchange's moment, as the API writes it. */
  moment: string
  /** The public holidays of the account's region. */
  calendar: HolidayCalendar
}

/**
 * « dimanche, jour non ouvré » on an exchange planned on a weekend day or a public holiday of the account's region. A
 * bridge or a school holiday is still a working day. It warns in context: nothing is refused on it.
 */
export function NonWorkingDayMarker({ moment, calendar }: Props) {
  const { t } = useTranslation()
  const day = new Date(moment)

  if (isWorkingDay(day, calendar)) return null
  return (
    <Badge variant="outline" className={cn(MARKER, 'border-destructive text-destructive')}>
      <TriangleAlert aria-hidden />
      {t('events.markers.nonWorkingDay', { weekday: formatWeekdayName(day) })}
    </Badge>
  )
}
