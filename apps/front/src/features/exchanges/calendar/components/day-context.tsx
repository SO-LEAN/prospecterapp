import type { TFunction } from 'i18next'
import { Flag } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { formatFullDay } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import type { DayContext } from '../days'

/** "mercredi 11 novembre 2026, férié, Armistice 1918": a day, then what its background shows. */
export function useDescribeDay(): (day: Date, context: DayContext) => string {
  const { t } = useTranslation()

  return (day, { weekend, holiday, schoolHolidays }) =>
    [
      formatFullDay(day),
      ...(weekend ? [t('calendar.dayContext.weekend')] : []),
      ...(holiday ? [t('calendar.dayContext.holiday'), ...namesOf(holiday, t)] : []),
      ...(schoolHolidays ? [t(`calendar.dayContext.schoolHolidays.${schoolHolidays}`)] : []),
    ].join(', ')
}

type Holiday = NonNullable<DayContext['holiday']>

/** "Saint-Étienne", "Alsace-Moselle": a public holiday's name, and the region that alone keeps it. */
const namesOf = ({ name, regional }: Holiday, t: TFunction) => [
  t(`dates.publicHolidays.${name}`),
  ...(regional ? [t('calendar.dayContext.regional')] : []),
]

/** The background of a day's box: a public holiday's, even on a weekend day. It never carries an event on its own. */
export function backgroundOf({ weekend, holiday }: DayContext): string {
  if (holiday) return 'bg-day-holiday-soft'

  return weekend ? 'bg-day-weekend' : ''
}

/** A public holiday's flag and name, and its region when only Alsace-Moselle keeps it. */
export function HolidayName({ holiday }: { holiday: Holiday }) {
  const { t } = useTranslation()

  return (
    <span aria-hidden className="flex min-w-0 items-center gap-1 text-[11px]">
      <Flag className="size-3 shrink-0 text-day-holiday" />
      <span className="truncate text-day-holiday">{namesOf(holiday, t).join(' · ')}</span>
    </span>
  )
}

/** Zone B's school holidays, as a sand band at the foot of a day's box. The class offsets the box's padding. */
export function SchoolHolidaysBand({ context, className }: { context: DayContext; className: string }) {
  return (
    context.schoolHolidays && (
      <span
        aria-hidden
        data-slot="school-holidays"
        className={cn(
          'mt-auto block h-1.5 self-stretch border-day-vacation border-t bg-day-vacation-soft',
          className,
        )}
      />
    )
  )
}
