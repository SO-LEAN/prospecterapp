import { useTranslation } from 'react-i18next'
import { formatDayTitle, formatFullDay } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Popover, PopoverContent, PopoverTrigger } from '@/shared/ui/popover'
import type { CalendarExchange, CalendarToDo } from '../queries'
import { CalendarExchangeChip } from './calendar-exchange'
import { CalendarToDoChip } from './calendar-to-do'

type Props = {
  day: Date
  /** How many the day holds beyond those its cell shows. */
  more: number
  toDos: CalendarToDo[]
  items: CalendarExchange[]
  /** The ids of the late exchanges and to-dos, as the API says. */
  late: ReadonlySet<string>
  now: Date
  onOpen: (item: CalendarExchange) => void
  /** Absent in the day view, which already shows the day. */
  onOpenDay?: (day: Date) => void
  /** Styles its « +n ». */
  className?: string
}

/**
 * « +3 » under a day of the month that holds more than its cell shows, or under a moment of the week or the day that
 * holds more lanes than its column. It lists the whole day or the whole moment, its to-dos first. An exchange opens
 * from there, in its dialog that takes the list's place. Outside the day view, « Voir la journée » opens the day.
 */
export function TheWholeDay({ day, more, toDos, items, late, now, onOpen, onOpenDay, className }: Props) {
  const { t } = useTranslation()

  return (
    <Popover>
      <PopoverTrigger asChild>
        <button
          type="button"
          aria-label={t('calendar.moreOn', { count: more, day: formatFullDay(day) })}
          className={cn(
            'self-start rounded px-1.5 font-medium text-muted-foreground text-xs hover:bg-accent hover:text-foreground',
            className,
          )}
        >
          {t('calendar.more', { count: more })}
        </button>
      </PopoverTrigger>
      <PopoverContent aria-label={formatDayTitle(day)} align="start" className="w-64 space-y-2 p-2">
        <p className="px-1 font-medium text-sm">{formatDayTitle(day)}</p>
        <ul className="max-h-72 space-y-0.5 overflow-y-auto">
          {toDos.map((toDo) => (
            <li key={toDo.id}>
              <CalendarToDoChip toDo={toDo} late={late.has(toDo.id)} />
            </li>
          ))}
          {items.map((item) => (
            <li key={item.exchange.id}>
              <CalendarExchangeChip
                item={item}
                now={now}
                late={late.has(item.exchange.id)}
                onClick={() => onOpen(item)}
              />
            </li>
          ))}
        </ul>
        {onOpenDay && (
          <Button variant="ghost" size="sm" className="w-full" onClick={() => onOpenDay(day)}>
            {t('calendar.seeTheDay')}
          </Button>
        )}
      </PopoverContent>
    </Popover>
  )
}
