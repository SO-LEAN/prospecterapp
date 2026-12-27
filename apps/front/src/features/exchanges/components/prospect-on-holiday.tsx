import { TriangleAlert } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { useSalesCalendar } from '@/shared/hooks/use-sales-calendar'
import { dayOfIso } from '@/shared/lib/iso-day'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { type ProspectPlace, placesOnHoliday } from '../prospect-holidays'

type Props = {
  places: readonly ProspectPlace[]
  /** Written as in the form: 2028-03-01. */
  date: string
}

const PLACES_LIST = new Intl.ListFormat('fr', { type: 'conjunction' })

export function ProspectOnHoliday({ places, date }: Props) {
  const { t } = useTranslation()
  const day = dayOfIso(date)
  const calendar = useSalesCalendar(day)
  const onHoliday = placesOnHoliday(places, day, calendar)

  if (onHoliday.length === 0) {
    return null
  }

  return (
    <Alert>
      <TriangleAlert aria-hidden />
      <AlertDescription>
        {onHoliday.map(({ places, zone, holidays }) => (
          <p key={zone}>
            {t('exchanges.prospectOnHoliday', {
              count: places.length,
              places: PLACES_LIST.format(places),
              zone,
              holidays: t(`dates.schoolHolidays.${holidays}`),
            })}
          </p>
        ))}
      </AlertDescription>
    </Alert>
  )
}
