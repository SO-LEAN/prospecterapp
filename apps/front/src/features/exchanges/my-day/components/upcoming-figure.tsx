import { useSuspenseQuery } from '@tanstack/react-query'
import { linkOptions } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { formatDay } from '@/shared/lib/format'
import { StatCard } from '@/shared/ui/stat-card'
import { startOfDay } from '../../calendar/dates'
import { useNow } from '../../use-now'
import { upcomingOf } from '../moments'
import { myDayQuery } from '../queries'

/**
 * The appointments-to-come figure, beside the figures the API counts: the only one read from my day rather than
 * counted by the API. It names the soonest one's day, and leads to the agenda.
 */
export function UpcomingFigure() {
  const { t } = useTranslation()
  const now = useNow()
  const { data: myDay } = useSuspenseQuery(myDayQuery(startOfDay(now)))
  const { count, soonest, more } = upcomingOf(myDay, now)

  return (
    <StatCard
      label={t('myDay.figure.label')}
      value={count}
      more={more}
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
