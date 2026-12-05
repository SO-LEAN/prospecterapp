import { type CSSProperties, useEffect, useEffectEvent, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { formatDay, formatFullDay } from '@/shared/lib/format'
import type { SchoolZone } from '@/shared/lib/school-holidays'
import { cn } from '@/shared/lib/utils'
import type { Slot } from '../../planning'
import { byDay, dayOf, daysOf, isSameDay, type Period } from '../dates'
import { type DayContext, zoneBandsOf } from '../days'
import { DAY_ATTRIBUTE } from '../gestures'
import type { CalendarMove } from '../mutations'
import type { CalendarExchange, CalendarToDo } from '../queries'
import { fitInTheColumn, hoursFromMidnight, placeInTheDay } from '../time-grid'
import { hoursOfDue, toDosByDay } from '../to-dos'
import { useGestures } from '../use-gestures'
import { useLanesThatFit } from '../use-lanes-that-fit'
import { CalendarExchangeChip } from './calendar-exchange'
import { CalendarToDoChip, type toDoDrop } from './calendar-to-do'
import { backgroundOf, HolidayName, SchoolHolidaysBands, useDescribeDay } from './day-context'
import { TheWholeDay } from './the-whole-day'

const HOURS = Array.from({ length: 24 }, (_, hour) => hour)
const MINUTES_IN_AN_HOUR = 60
/** The grid opens on the working day. The other hours are a scroll away. */
const FIRST_HOUR_SHOWN = 8
/** When it scrolls to now, the grid shows the hour before it, so that the line of now is not at its top edge. */
const HOURS_SHOWN_BEFORE_NOW = 1

/** A weekend day's column is narrower than a working day's. Alone in the day view, it takes the whole width. */
const columnOf = ({ weekend }: DayContext, days: number) => (weekend && days > 1 ? 'flex-[0.6]' : 'flex-1')

/**
 * Where something is in the grid is data, not a style. It goes to the grid's classes as custom properties, in hours
 * from midnight and in lanes.
 */
const placed = (properties: Record<`--${string}`, number>) => properties as CSSProperties

type Props = {
  period: Period
  items: CalendarExchange[]
  toDos: CalendarToDo[]
  /** The ids of the late exchanges and to-dos, as the API says. */
  late: ReadonlySet<string>
  /** Where a to-do is dropped to change its day. */
  dropOn: ReturnType<typeof toDoDrop>
  now: Date
  /** What a day's background shows. */
  contextOfDay: (day: Date) => DayContext
  /** The school holiday zones the member chose, each with its row of bands. */
  schoolZones: readonly SchoolZone[]
  onOpenDay?: (day: Date) => void
  onOpen: (item: CalendarExchange) => void
  onMove: (move: CalendarMove) => void
  /** Absent when the member may not plan. No free slot can then be chosen. */
  onChooseSlot?: (slot: Slot) => void
  /** How many times the member asked for today. Each new ask scrolls the hours to now, once the grid shows today. */
  todayAsked: number
}

/**
 * A week's or a day's hours. Each exchange is at its moment for its duration, and overlapping ones are side by side.
 * A day's to-dos without an hour are in a band above them, and those with an hour are at that hour, without a duration
 * (ADR 0134). Today shows the line of now. The view opens on the working hours, and the others are a scroll away.
 * Each time the member asks for today, the hours scroll to an hour before now. Another period keeps their position. An
 * exchange that the API lets move can be dragged to another moment or stretched by its end. A to-do can be dragged
 * to another day. When the member may plan, a click on a free slot, or a drag over its duration, plans there. Only the
 * hours scroll, but every row keeps room for their scrollbar. A day's box in the header or in the whole-day band has
 * no side padding. Padding would make the box wider than its column. So each day stays over its column of hours, with
 * or without a scrollbar.
 */
export function TimeGridView({
  period,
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
  onChooseSlot,
  todayAsked,
}: Props) {
  const { t } = useTranslation()
  const describe = useDescribeDay()
  const days = daysOf(period).map((day, index, all) => {
    const context = contextOfDay(day)
    const bands = zoneBandsOf(day, index === 0, { contextOfDay, zones: schoolZones })
    return { day, context, bands, column: columnOf(context, all.length) }
  })
  const gestures = useGestures({ items, onMove, onChooseSlot })
  const exchangesOf = byDay(gestures.shown)
  const toDosOf = toDosByDay(toDos)
  const scrolled = useRef<HTMLDivElement>(null)

  useEffect(() => {
    scrollToHour(scrolled.current, FIRST_HOUR_SHOWN)
  }, [])

  const arriveOnNow = useEffectEvent(() =>
    scrollToHour(scrolled.current, hoursFromMidnight(now) - HOURS_SHOWN_BEFORE_NOW),
  )

  const askAnswered = useRef(todayAsked)
  const showsNow = days.some(({ day }) => isSameDay(day, now))
  useEffect(() => {
    if (todayAsked === askAnswered.current || !showsNow) return
    askAnswered.current = todayAsked
    arriveOnNow()
  }, [todayAsked, showsNow])

  return (
    <div className="overflow-hidden rounded-xl border bg-card [--hour:3rem]">
      <div className="flex overflow-hidden border-b bg-muted/40 [scrollbar-gutter:stable]">
        <div className="w-12 shrink-0" aria-hidden />
        {days.map(({ day, context, bands, column }) => (
          <div
            key={dayOf(day)}
            className={cn(
              'flex min-w-0 flex-col items-center border-l py-1.5',
              column,
              backgroundOf(context),
            )}
          >
            <button
              type="button"
              disabled={!onOpenDay}
              onClick={() => onOpenDay?.(day)}
              aria-label={describe(day, context)}
              className={cn(
                'rounded-md px-1.5 font-medium text-muted-foreground text-xs enabled:hover:bg-accent',
                isSameDay(day, now) && 'text-primary',
              )}
            >
              {formatDay(day, now)}
            </button>
            {context.holiday && (
              <span className="max-w-full px-1">
                <HolidayName holiday={context.holiday} />
              </span>
            )}
            <SchoolHolidaysBands bands={bands} className="-mb-1.5" />
          </div>
        ))}
      </div>
      <div className="flex overflow-hidden border-b [scrollbar-gutter:stable]">
        <div className="w-12 shrink-0 py-1 pr-1 text-right text-[11px] text-muted-foreground">
          {t('calendar.allDay')}
        </div>
        {days.map(({ day, column }) => (
          <ul
            key={dayOf(day)}
            aria-label={t('calendar.allDayOf', { day: formatFullDay(day) })}
            {...dropOn(dayOf(day))}
            className={cn('min-h-7 min-w-0 space-y-0.5 border-l py-0.5', column)}
          >
            {(toDosOf.get(dayOf(day)) ?? [])
              .filter((toDo) => !toDo.dueAt)
              .map((toDo) => (
                <li key={toDo.id} className="px-0.5">
                  <CalendarToDoChip toDo={toDo} late={late.has(toDo.id)} />
                </li>
              ))}
          </ul>
        ))}
      </div>
      <div ref={scrolled} className="h-[calc(11*var(--hour))] overflow-y-auto [scrollbar-gutter:stable]">
        <div className="relative flex h-[calc(24*var(--hour))]">
          <ol className="w-12 shrink-0" aria-label={t('calendar.hours')}>
            {HOURS.map((hour) => (
              <li
                key={hour}
                className="h-(--hour) pr-1 text-right text-[11px] text-muted-foreground tabular-nums"
              >
                {hour > 0 && t('calendar.hour', { hour })}
              </li>
            ))}
          </ol>
          {days.map(({ day, context, column }) => (
            <DayHours
              key={dayOf(day)}
              day={day}
              context={context}
              column={column}
              items={exchangesOf.get(dayOf(day)) ?? []}
              toDos={toDosOf.get(dayOf(day)) ?? []}
              late={late}
              dropOn={dropOn}
              now={now}
              gestures={gestures}
              planning={onChooseSlot !== undefined}
              onOpenDay={onOpenDay}
              onOpen={onOpen}
            />
          ))}
        </div>
      </div>
    </div>
  )
}

/** Scrolls the hours so that this hour is at the top. */
function scrollToHour(grid: HTMLElement | null, hour: number) {
  if (grid) grid.scrollTop = (grid.scrollHeight * hour) / HOURS.length
}

type DayHoursProps = Pick<Props, 'late' | 'dropOn' | 'now' | 'onOpenDay' | 'onOpen'> & {
  day: Date
  context: DayContext
  /** Its column's share of the width. */
  column: string
  items: CalendarExchange[]
  toDos: CalendarToDo[]
  gestures: ReturnType<typeof useGestures>
  /** The member may plan: a free slot can be chosen. */
  planning: boolean
}

/**
 * A day's hours: its exchanges at their moment, its to-dos at their hour. Overlapping exchanges share the column in
 * lanes that stay readable. A moment that needs more lanes than the column holds shows those that fit, then a « +n »
 * that lists the whole moment.
 */
function DayHours({
  day,
  context,
  column,
  items,
  toDos,
  late,
  dropOn,
  now,
  gestures,
  planning,
  onOpenDay,
  onOpen,
}: DayHoursProps) {
  const { t } = useTranslation()
  const describe = useDescribeDay()
  const { measure, lanes: lanesThatFit } = useLanesThatFit()
  const { shown, crowded } = fitInTheColumn(placeInTheDay(items), lanesThatFit)

  return (
    <ol
      ref={measure}
      aria-label={describe(day, context)}
      {...{ [DAY_ATTRIBUTE]: dayOf(day) }}
      data-hours=""
      {...gestures.slotHandlers(day)}
      {...dropOn(dayOf(day))}
      className={cn(
        'relative min-w-0 border-l bg-[repeating-linear-gradient(to_bottom,transparent_0_calc(var(--hour)-1px),var(--color-border)_calc(var(--hour)-1px)_var(--hour))]',
        column,
        backgroundOf(context),
        planning && 'cursor-cell',
      )}
    >
      {shown.map(({ item, start, length, lane, lanes }) => (
        <li
          key={item.exchange.id}
          style={placed({ '--start': start, '--length': length, '--lane': lane, '--lanes': lanes })}
          className="absolute top-[calc(var(--start)*var(--hour))] left-[calc(var(--lane)*100%/var(--lanes))] grid h-[calc(var(--length)*var(--hour))] w-[calc(100%/var(--lanes))] p-px"
        >
          <CalendarExchangeChip
            item={item}
            now={now}
            late={late.has(item.exchange.id)}
            movable
            dragged={gestures.draggedId === item.exchange.id}
            whenNarrow="dropTheMarks"
            className="items-start"
            onClick={() => gestures.unlessDraggedJustNow(() => onOpen(item))}
            onPointerDown={gestures.grab(item, 'move')}
          >
            {item.exchange._links.move && (
              <span
                aria-hidden
                data-stretch=""
                onPointerDown={gestures.grab(item, 'stretch')}
                className="absolute inset-x-0 bottom-0 h-1.5 cursor-ns-resize"
              />
            )}
          </CalendarExchangeChip>
        </li>
      ))}
      {crowded.map(({ start, lane, lanes, more, moment }) => (
        <li
          key={`more-${start}`}
          style={placed({ '--start': start, '--lane': lane, '--lanes': lanes })}
          className="absolute top-[calc(var(--start)*var(--hour))] left-[calc(var(--lane)*100%/var(--lanes))] z-10 flex w-[calc(100%/var(--lanes))] justify-end p-px"
        >
          <TheWholeDay
            day={day}
            more={more}
            toDos={[]}
            items={moment}
            late={late}
            now={now}
            onOpen={onOpen}
            onOpenDay={onOpenDay}
            className="bg-card shadow-sm"
          />
        </li>
      ))}
      {toDos.flatMap((toDo) =>
        toDo.dueAt
          ? [
              <li
                key={toDo.id}
                style={placed({ '--start': hoursOfDue(toDo.dueAt) })}
                className="absolute inset-x-0 top-[calc(var(--start)*var(--hour))] z-10 p-px"
              >
                <CalendarToDoChip toDo={toDo} late={late.has(toDo.id)} className="shadow-sm" />
              </li>,
            ]
          : [],
      )}
      {gestures.choosing && gestures.choosingDay && isSameDay(gestures.choosingDay, day) && (
        <li
          aria-hidden
          style={placed({
            '--start': hoursFromMidnight(gestures.choosing.startsAt),
            '--length': gestures.choosing.durationInMinutes / MINUTES_IN_AN_HOUR,
          })}
          className="pointer-events-none absolute inset-x-0 top-[calc(var(--start)*var(--hour))] h-[calc(var(--length)*var(--hour))] rounded-md border-2 border-primary border-dashed bg-primary/10"
        />
      )}
      {isSameDay(day, now) && (
        <li
          aria-label={t('calendar.now')}
          style={placed({ '--now': hoursFromMidnight(now) })}
          className="pointer-events-none absolute inset-x-0 top-[calc(var(--now)*var(--hour))] z-10 h-0.5 bg-destructive before:absolute before:-top-1 before:-left-1 before:size-2.5 before:rounded-full before:bg-destructive"
        />
      )}
    </ol>
  )
}
