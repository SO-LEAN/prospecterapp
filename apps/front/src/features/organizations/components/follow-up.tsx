import { Square } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import { formatCalendarDay, formatCalendarDistanceFromNow } from '@/shared/lib/format'
import { DayAndDistance, ExchangeOnItsDay } from '@/shared/ui/event/exchange-on-its-day'

type FollowUp = components['schemas']['FollowUpResource']

/**
 * While the list is narrower than its columns need, as beside the preview, the flag keeps only its icon and stays on
 * the status's line, so that the row keeps its 44 px.
 */
export function ProspectingStatus({ followUp, flag }: { followUp?: FollowUp; flag?: ReactNode }) {
  const { t } = useTranslation()

  if (!followUp) return null

  return (
    <span className="flex flex-wrap items-center gap-1.5 md:@max-[60rem]:flex-nowrap">
      <span className="whitespace-nowrap">
        {t(`organizations.prospectingStatuses.${followUp.prospectingStatus}`)}
      </span>{' '}
      {flag}
    </span>
  )
}

export function NextStep({ followUp }: { followUp?: FollowUp }) {
  const { t } = useTranslation()

  if (!followUp) return null
  if (followUp.nextExchange) return <ExchangeOnItsDay exchange={followUp.nextExchange} status="planned" />
  if (followUp.nextToDoDueOn) return <ToDoOnItsDay day={followUp.nextToDoDueOn} />

  return (
    <span className="whitespace-nowrap font-medium text-destructive">
      {t('organizations.table.noNextStep')}
    </span>
  )
}

/** Amber, as in the calendar. */
function ToDoOnItsDay({ day }: { day: string }) {
  const { t } = useTranslation()

  return (
    <span className="flex items-center gap-2">
      <span
        aria-hidden
        className="inline-flex size-5 shrink-0 items-center justify-center rounded-md border border-event-todo"
      >
        <Square className="size-3" />
      </span>
      <span className="sr-only">{t('organizations.table.toDo')}</span>
      <DayAndDistance
        dateTime={day}
        day={formatCalendarDay(day)}
        distance={formatCalendarDistanceFromNow(day)}
      />
    </span>
  )
}
