import { Fragment } from 'react'
import { formatWeekday, formatWeekNumber } from '@/shared/lib/format'
import type { SchoolZone } from '@/shared/lib/school-holidays'
import { cn } from '@/shared/lib/utils'
import { byDay, dayOf, daysOf, isSameDay, type Period } from '../dates'
import { type DayContext, zoneBandsOf } from '../days'
import { DAY_ATTRIBUTE } from '../gestures'
import type { CalendarMove } from '../mutations'
import type { CalendarExchange, CalendarToDo } from '../queries'
import { toDosByDay } from '../to-dos'
import { useGestures } from '../use-gestures'
import { CalendarExchangeChip } from './calendar-exchange'
import { CalendarToDoChip, type toDoDrop } from './calendar-to-do'
import { backgroundOf, HolidayName, SchoolHolidaysBands, useDescribeDay } from './day-context'
import { TheWholeDay } from './the-whole-day'

export const SHOWN_IN_A_DAY_OF_THE_MONTH = 3

const MONDAY = 1

const WEEK_COLUMNS = 'grid-cols-[2.25rem_repeat(5,minmax(0,1fr))_repeat(2,minmax(0,0.6fr))]'

type Props = {
  period: Period
  month: number
  items: CalendarExchange[]
  toDos: CalendarToDo[]
  late: ReadonlySet<string>
  dropOn: ReturnType<typeof toDoDrop>
  now: Date
  contextOfDay: (day: Date) => DayContext
  schoolZones: readonly SchoolZone[]
  onOpenDay: (day: Date) => void
  onOpen: (item: CalendarExchange) => void
  onMove: (move: CalendarMove) => void
}

export function MonthView({
  period,
  month,
  items,
  toDos,
  late,
  dropOn,
  now,
  contextOfDay,
  schoolZones,
  onOpenDay,
  onOpen,
  onMove,
}: Props) {
  const describe = useDescribeDay()
  const days = daysOf(period)
  const gestures = useGestures({ items, onMove })
  const exchangesOf = byDay(gestures.shown)
  const toDosOf = toDosByDay(toDos)

  return (
    <div className="overflow-hidden rounded-xl border bg-card">
      <div className={cn('grid border-b bg-muted/40', WEEK_COLUMNS)} aria-hidden>
        <div />
        {days.slice(0, 7).map((day) => (
          <div key={dayOf(day)} className="px-2 py-1.5 text-center font-medium text-muted-foreground text-xs">
            {formatWeekday(day)}
          </div>
        ))}
      </div>
      <ol className={cn('grid', WEEK_COLUMNS)}>
        {days.map((day) => {
          const ofTheDay = exchangesOf.get(dayOf(day)) ?? []
          const toDosOfTheDay = (toDosOf.get(dayOf(day)) ?? []).slice(0, SHOWN_IN_A_DAY_OF_THE_MONTH)
          const exchangesShown = SHOWN_IN_A_DAY_OF_THE_MONTH - toDosOfTheDay.length
          const hidden =
            (toDosOf.get(dayOf(day))?.length ?? 0) + ofTheDay.length - SHOWN_IN_A_DAY_OF_THE_MONTH
          const today = isSameDay(day, now)
          const context = contextOfDay(day)
          const bands = zoneBandsOf(day, day.getDay() === MONDAY, { contextOfDay, zones: schoolZones })
          return (
            <Fragment key={dayOf(day)}>
              {day.getDay() === MONDAY && <WeekNumber monday={day} />}
              <li
                aria-label={describe(day, context)}
                {...{ [DAY_ATTRIBUTE]: dayOf(day) }}
                {...dropOn(dayOf(day))}
                className={cn(
                  'flex min-h-24 min-w-0 flex-col gap-0.5 border-r border-b p-1 [&:nth-child(8n)]:border-r-0',
                  backgroundOf(context),
                  day.getMonth() !== month && 'bg-muted/30 text-muted-foreground',
                )}
              >
                <div className="flex min-w-0 items-start justify-between gap-1">
                  {context.holiday && <HolidayName holiday={context.holiday} />}
                  <button
                    type="button"
                    onClick={() => onOpenDay(day)}
                    aria-label={describe(day, context)}
                    className={cn(
                      'ml-auto grid size-6 shrink-0 place-items-center rounded-full text-xs tabular-nums hover:bg-accent',
                      today && 'bg-primary font-semibold text-primary-foreground hover:bg-primary/90',
                    )}
                  >
                    {day.getDate()}
                  </button>
                </div>
                {toDosOfTheDay.map((toDo) => (
                  <CalendarToDoChip key={toDo.id} toDo={toDo} late={late.has(toDo.id)} />
                ))}
                {ofTheDay.slice(0, exchangesShown).map((item) => (
                  <CalendarExchangeChip
                    key={item.exchange.id}
                    item={item}
                    now={now}
                    late={late.has(item.exchange.id)}
                    movable
                    dragged={gestures.draggedId === item.exchange.id}
                    whenNarrow="wrapTheName"
                    onClick={() => gestures.unlessDraggedJustNow(() => onOpen(item))}
                    onPointerDown={gestures.grab(item, 'move')}
                  />
                ))}
                {hidden > 0 && (
                  <TheWholeDay
                    day={day}
                    more={hidden}
                    toDos={toDosOf.get(dayOf(day)) ?? []}
                    items={ofTheDay}
                    late={late}
                    now={now}
                    onOpen={onOpen}
                    onOpenDay={onOpenDay}
                  />
                )}
                <SchoolHolidaysBands bands={bands} className="-mx-1 -mb-1" />
              </li>
            </Fragment>
          )
        })}
      </ol>
    </div>
  )
}

/** "S47". Screen readers skip it: each day's name says its date. */
function WeekNumber({ monday }: { monday: Date }) {
  return (
    <li
      aria-hidden
      data-slot="week-number"
      className="border-r border-b bg-muted/40 pt-1.5 text-center text-[11px] text-muted-foreground tabular-nums"
    >
      {formatWeekNumber(monday)}
    </li>
  )
}
