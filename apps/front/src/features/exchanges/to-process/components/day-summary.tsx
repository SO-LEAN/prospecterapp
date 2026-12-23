import { useSuspenseQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { formatDayTitleAndWeek } from '@/shared/lib/format'
import { startOfDay } from '../../calendar/dates'
import { myDayQuery } from '../../my-day/queries'
import { useLeftToProcess } from '../leaving'
import { exchangesToProcessQuery } from '../queries'

export function DaySummary() {
  const { t } = useTranslation()
  const now = new Date()
  const { data: toProcess } = useSuspenseQuery(exchangesToProcessQuery())
  const { data: myDay } = useSuspenseQuery(myDayQuery(startOfDay(now)))
  const left = useLeftToProcess(toProcess)

  const summary = t('today.summary', {
    day: formatDayTitleAndWeek(now),
    toProcess: t('today.toProcess', { count: left }),
    exchanges: t('today.exchanges', { count: myDay.today.length }),
  })

  return toProcess.sleepingOpportunities > 0
    ? `${summary} ${t('today.sleeping', { count: toProcess.sleepingOpportunities })}`
    : summary
}
