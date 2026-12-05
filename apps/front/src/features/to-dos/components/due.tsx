import { formatCalendarDay, formatClockTime } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { WHEN_COLUMN } from '@/shared/ui/line-columns'
import type { ToDo } from '../queries'

/** Its day in bold, and its hour below it when it has one, in the column where an exchange says when it happens. */
export function Due({ toDo }: { toDo: Pick<ToDo, 'dueOn' | 'dueAt'> }) {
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
    </time>
  )
}
