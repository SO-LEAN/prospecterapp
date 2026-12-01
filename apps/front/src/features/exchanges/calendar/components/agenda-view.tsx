import { type AnyRouter, useElementScrollRestoration, useRouter } from '@tanstack/react-router'
import { CalendarDays, MessageSquarePlus } from 'lucide-react'
import { Fragment, useEffect, useEffectEvent, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { formatDayTitle, formatWeekNumber } from '@/shared/lib/format'
import { isWeekend } from '@/shared/lib/sales-calendar'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { EmptyState } from '@/shared/ui/feedback/empty-state'
import { byDay, dayOf, isSameDay, type Period, parseDay } from '../dates'
import type { CalendarExchange, CalendarToDo } from '../queries'
import { toDosByDay } from '../to-dos'
import { CalendarExchangeChip } from './calendar-exchange'
import { CalendarToDoChip } from './calendar-to-do'

type Props = {
  /** The month shown. */
  period: Period
  items: CalendarExchange[]
  toDos: CalendarToDo[]
  /** The ids of the late exchanges and to-dos, as the API says. */
  late: ReadonlySet<string>
  now: Date
  onOpen: (item: CalendarExchange) => void
  /** Notes an exchange with whoever the member chooses. It is absent when the member may not. */
  onNote?: () => void
  /** How many times the member asked for today. Each new ask shows the opening day again. */
  todayAsked: number
}

/**
 * The period's days that hold exchanges or to-dos, one under the other, each week after its number. A day's to-dos
 * come first, today is marked, and a weekend day says it is not a working day. The month that holds today opens on today, or on the next day that
 * holds something, once the router has scrolled the new page to its top. « Aujourd’hui » shows that day again.
 * Another month starts at its first day. Back and forward leave the page where the router puts it back. A phone shows
 * this view first. An empty period offers to note an exchange.
 */
export function AgendaView({ period, items, toDos, late, now, onOpen, onNote, todayAsked }: Props) {
  const { t } = useTranslation()
  const exchangesOf = byDay(items)
  const toDosOf = toDosByDay(toDos)
  const days = [...new Set([...exchangesOf.keys(), ...toDosOf.keys()])].sort()
  const opening = openingOf(days, period, now)
  const openedOn = useRef<HTMLLIElement>(null)
  const router = useRouter()
  const restoredPosition = useElementScrollRestoration({ getElement: () => window })

  const askAnswered = useRef(todayAsked)

  const showTheOpeningDay = useEffectEvent(() => {
    const todayIsAsked = todayAsked !== askAnswered.current
    askAnswered.current = todayAsked
    if (todayIsAsked || !restoredPosition) openedOn.current?.scrollIntoView({ block: 'start' })
  })
  const shownMonth = period.first.getTime()
  useEffect(() => onceTheRouterRendered(router, () => showTheOpeningDay()), [router, shownMonth, todayAsked])

  if (days.length === 0)
    return (
      <EmptyState
        icon={CalendarDays}
        title={t('calendar.empty.title')}
        description={t('calendar.empty.description')}
        action={
          onNote && (
            <Button onClick={onNote}>
              <MessageSquarePlus aria-hidden /> {t('exchanges.note')}
            </Button>
          )
        }
      />
    )
  return (
    <ol className="space-y-4">
      {days.map((written, index) => {
        const day = parseDay(written)
        const today = isSameDay(day, now)
        const notWorked = isWeekend(day)
        const week = formatWeekNumber(day)
        const startsAWeek = week !== weekOf(days[index - 1])

        return (
          <Fragment key={written}>
            {startsAWeek && (
              <li
                aria-hidden
                data-slot="week-number"
                className="px-1 text-label text-muted-foreground tabular-nums"
              >
                {week}
              </li>
            )}
            <li
              ref={written === opening ? openedOn : undefined}
              className="scroll-mt-4 overflow-hidden rounded-xl border bg-card"
            >
              <h2
                className={cn(
                  'border-b bg-muted/40 px-4 py-2 font-medium text-sm',
                  today && 'text-primary',
                  notWorked && 'bg-day-weekend',
                )}
              >
                {formatDayTitle(day)}
                {today && (
                  <span className="ml-2 font-normal text-muted-foreground">{t('calendar.today')}</span>
                )}
                {notWorked && (
                  <span className="ml-2 font-normal text-day-holiday">{t('calendar.notWorked')}</span>
                )}
              </h2>
              <ul className="space-y-1.5 p-2">
                {(toDosOf.get(written) ?? []).map((toDo) => (
                  <li key={toDo.id}>
                    <CalendarToDoChip
                      toDo={toDo}
                      late={late.has(toDo.id)}
                      withTheLateLabel
                      className="px-3 py-1.5 text-sm"
                    />
                  </li>
                ))}
                {(exchangesOf.get(written) ?? []).map((item) => (
                  <li key={item.exchange.id}>
                    <CalendarExchangeChip
                      item={item}
                      now={now}
                      late={late.has(item.exchange.id)}
                      className="px-3 py-1.5 text-sm"
                      onClick={() => onOpen(item)}
                    />
                  </li>
                ))}
              </ul>
            </li>
          </Fragment>
        )
      })}
    </ol>
  )
}

/** "S48": the number of the week a day holds, or nothing before the first day. */
const weekOf = (written: string | undefined) => written && formatWeekNumber(parseDay(written))

/** Today, or the next day that holds something, in the month that holds today. A later month opens at its top. */
function openingOf(days: string[], { first }: Period, now: Date): string | undefined {
  if (first > now) return undefined
  return days.find((written) => written >= dayOf(now))
}

/**
 * Runs once the router has rendered its location, after it scrolled the page. When the router has already rendered
 * it, it runs at once. Returns what cancels it.
 */
function onceTheRouterRendered(router: AnyRouter, then: () => void): () => void {
  if (router.state.resolvedLocation?.href === router.latestLocation.href) {
    then()
    return () => undefined
  }
  const unsubscribe = router.subscribe('onRendered', () => {
    unsubscribe()
    then()
  })
  return unsubscribe
}
