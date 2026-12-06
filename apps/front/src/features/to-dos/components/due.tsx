import { useTranslation } from 'react-i18next'
import { formatCalendarDay, formatClockTime } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { WHEN_COLUMN } from '@/shared/ui/line-columns'
import type { ToDo } from '../queries'

type Props = {
  toDo: Pick<ToDo, 'dueOn' | 'dueAt'>
  /** How many days ago it was due, as « À traiter » reads it: a late one says so in red, under its day. */
  daysOverdue?: number
}

/** Its day in bold, and its hour below it when it has one, in the column where an exchange says when it happens. */
export function Due({ toDo, daysOverdue = 0 }: Props) {
  const { t } = useTranslation()

  return (
    <time
      dateTime={toDo.dueAt ? `${toDo.dueOn}T${toDo.dueAt}` : toDo.dueOn}
      className={cn(WHEN_COLUMN, 'text-sm')}
    >
      <span className="block font-semibold">{formatCalendarDay(toDo.dueOn)}</span>
      {toDo.dueAt && (
        <>
          {' '}
          <span className="block text-muted-foreground text-xs">{formatClockTime(toDo.dueAt)}</span>
        </>
      )}
      {daysOverdue > 0 && (
        <>
          {' '}
          <span className="block font-medium text-destructive text-xs">
            {t('toProcess.overdue', { count: daysOverdue })}
          </span>
        </>
      )}
    </time>
  )
}
