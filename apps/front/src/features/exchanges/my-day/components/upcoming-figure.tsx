import { useSuspenseQuery } from '@tanstack/react-query'
import { linkOptions } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { formatDay } from '@/shared/lib/format'
import { StatCard } from '@/shared/ui/stat-card'
import { startOfDay } from '../../calendar/dates'
import { useNow } from '../../use-now'
import { soonestToComeOf } from '../moments'
import { myDayQuery } from '../queries'

/**
 * The appointments-to-come figure, on a card above my day's agenda: the only figure read from my day, which counts
 * them. It names the soonest one's day, and leads to the agenda.
 */
export function UpcomingFigure() {
  const { t } = useTranslation()
  const now = useNow()
  const { data: myDay } = useSuspenseQuery(myDayQuery(startOfDay(now)))
  const soonest = soonestToComeOf(myDay, now)

  return (
    <StatCard
      label={t('myDay.figure.label')}
      value={myDay.upcoming}
      detail={
        soonest
          ? t('myDay.figure.soonest', { day: formatDay(new Date(soonest.exchange.occurredAt), now) })
          : t('myDay.figure.none')
      }
      destination={{
        link: linkOptions({ to: '/calendar', search: { view: 'agenda' } }),
        name: t('myDay.figure.destination'),
      }}
    />
  )
}
