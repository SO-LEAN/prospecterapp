import { useSuspenseQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { formatDayTitleAndWeek } from '@/shared/lib/format'
import { startOfDay } from '../../calendar/dates'
import { myDayQuery } from '../../my-day/queries'
import { countOf, exchangesToProcessQuery } from '../queries'

/**
 * The sentence that sums up my day under the greeting of « Aujourd’hui »: the day and its week, how many things I have
 * to process, and how many exchanges I planned today.
 */
export function DaySummary() {
  const { t } = useTranslation()
  const now = new Date()
  const { data: toProcess } = useSuspenseQuery(exchangesToProcessQuery())
  const { data: myDay } = useSuspenseQuery(myDayQuery(startOfDay(now)))

  return t('today.summary', {
    day: formatDayTitleAndWeek(now),
    toProcess: t('today.toProcess', { count: countOf(toProcess) }),
    exchanges: t('today.exchanges', { count: myDay.today.length }),
  })
}
