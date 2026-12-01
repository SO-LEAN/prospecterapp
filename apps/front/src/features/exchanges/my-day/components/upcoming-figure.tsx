import { useSuspenseQuery } from '@tanstack/react-query'
import { linkOptions } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { Figure } from '@/shared/ui/figure'
import { startOfDay } from '../../calendar/dates'
import { useNow } from '../../use-now'
import { myDayQuery } from '../queries'

/**
 * The appointments to come, on the line of figures of « Aujourd’hui »: the only figure read from my day, which counts
 * them all. It leads to the agenda.
 */
export function UpcomingFigure() {
  const { t } = useTranslation()
  const now = useNow()
  const { data: myDay } = useSuspenseQuery(myDayQuery(startOfDay(now)))

  return (
    <Figure
      count={myDay.upcoming}
      label={t('myDay.figure.label')}
      destination={{
        link: linkOptions({ to: '/calendar', search: { view: 'agenda' } }),
        name: t('myDay.figure.destination'),
      }}
    />
  )
}
