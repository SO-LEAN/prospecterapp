import { useQuery, useQueryClient, useSuspenseQuery } from '@tanstack/react-query'
import { CalendarSearch, ChevronLeft, ChevronRight } from 'lucide-react'
import { type ReactNode, useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useSalesCalendar } from '@/shared/hooks/use-sales-calendar'
import { formatDayTitle, formatMonthTitle, formatWeekTitle } from '@/shared/lib/format'
import { usePreferences } from '@/shared/stores/preferences'
import { Button } from '@/shared/ui/button'
import { PageHeader } from '@/shared/ui/page-header'
import { Popover, PopoverContent, PopoverTrigger } from '@/shared/ui/popover'
import { ExchangeWithSomeone } from '../../components/exchange-with-someone'
import { useOpenTheExchange } from '../../components/opened-exchange'
import type { InterlocutorSearch } from '../../components/with-the-chosen'
import type { Slot } from '../../planning'
import { useNow } from '../../use-now'
import { firstOfTheMonth, neighbourOf, type Period, periodOf, startOfDay, VIEWS, type View } from '../dates'
import { contextOf } from '../days'
import { contextShownOf, type LegendEntry, shownOf } from '../legend'
import { useMoveInTheCalendar, withdrawTheOfferToMoveBack } from '../mutations'
import {
  type CalendarExchange,
  type CalendarToDo,
  calendarQuery,
  readTheDaysAroundAhead,
  readTheNeighbourAhead,
} from '../queries'
import { type Shortcut, useCalendarShortcuts } from '../shortcuts'
import { watchListOf } from '../watch-list'
import { AgendaView } from './agenda-view'
import { CalendarLegend, StatusKey, ZoneKey } from './calendar-legend'
import { type ReviseToDo, ToDoBoxOf, toDoDrop } from './calendar-to-do'
import { MiniMonth } from './mini-month'
import { MonthSummary } from './month-summary'
import { MonthView } from './month-view'
import { PlanInASlot } from './plan-in-a-slot'
import { TimeGridView } from './time-grid-view'
import { WatchList } from './watch-list'

/** Two periods' exchanges, each one once: a month's grid reads the days at its edges twice. */
const onceEach = (exchanges: CalendarExchange[]) => [
  ...new Map(exchanges.map((each) => [each.exchange.id, each])).values(),
]

const addMonth = (month: Date) => new Date(month.getFullYear(), month.getMonth() + 1, 1)

/** "Novembre 2026", "9 au 15 nov. 2026 · S46", "Mardi 17 novembre 2026" */
function titleOf(view: View, day: Date, period: Period): string {
  switch (view) {
    case 'month':
    case 'agenda':
      return formatMonthTitle(day)
    case 'week':
      return formatWeekTitle(period.first, new Date(period.end.getTime() - 1))
    case 'day':
      return formatDayTitle(day)
  }
}

type Props = {
  view: View
  day: Date
  onShow: (view: View, day: Date) => void
  /** Shows today. The page scrolls the hours to now itself, so the route leaves the scroll as it is. */
  onShowToday: (view: View, today: Date) => void
  /** What the member hides from the legend. The URL keeps it, as it keeps the view and the day. */
  hidden: readonly LegendEntry[]
  onFilter: (hidden: LegendEntry[]) => void
  /** The search for who to plan with in a free slot. The page that composes the contacts and organizations gives it. */
  interlocutorSearch: InterlocutorSearch
  /** The box that ticks a to-do off or unticks it. The page that composes the to-dos gives it. */
  toDoBox: (toDo: CalendarToDo) => ReactNode
  /** Revises a to-do dropped on another day. The page that composes the to-dos gives it. */
  reviseToDo: ReviseToDo
}

/**
 * My calendar. The shown view and day come from the URL, and each change goes back to it. Only the shown period is
 * read. The next and the previous ones are read when the member hovers their arrow, and the days around a day are
 * read ahead. It shows my exchanges and my to-dos, except those its legend hides, and flags what is late. An
 * exchange opens in the exchange's panel. An upcoming exchange can be dragged, and a to-do can be dragged to another day. A free
 * slot can be planned when the API offers the search for contacts to plan with. The same search lets an empty agenda
 * note an exchange.
 */
export function CalendarPage({
  view,
  day,
  onShow,
  onShowToday,
  hidden,
  onFilter,
  interlocutorSearch,
  toDoBox,
  reviseToDo,
}: Props) {
  const { t } = useTranslation()
  const queryClient = useQueryClient()
  const now = useNow()
  const salesCalendar = useSalesCalendar(day)
  const schoolZones = usePreferences((state) => state.schoolZones)
  const contextOfDay = (shown: Date) => contextShownOf(contextOf(shown, salesCalendar, schoolZones), hidden)
  const period = periodOf(view, day)
  const { data } = useSuspenseQuery(calendarQuery(period))
  const showsAMonth = view === 'month' || view === 'agenda'
  const month = firstOfTheMonth(day)
  const nextMonth = useQuery({ ...calendarQuery(periodOf('month', addMonth(month))), enabled: showsAMonth })
  const [jumping, setJumping] = useState(false)
  const openTheExchange = useOpenTheExchange()
  const [slot, setSlot] = useState<Slot | null>(null)
  const [noting, setNoting] = useState(false)
  const [todayAsked, setTodayAsked] = useState(0)
  const { items, toDos } = shownOf(data, hidden)
  const late = new Set(data.late)
  const dropOn = toDoDrop(data.toDos, reviseToDo)
  const move = useMoveInTheCalendar()
  const openById = (exchangeId: string) => {
    withdrawTheOfferToMoveBack()
    openTheExchange(exchangeId)
  }
  const open = ({ exchange }: CalendarExchange) => openById(exchange.id)
  const gestures = { onOpen: open, onMove: move.mutate }

  useEffect(() => {
    if (view === 'day') readTheDaysAroundAhead(queryClient, day)
  }, [view, day, queryClient])

  const showToday = () => {
    onShowToday(view, startOfDay(new Date()))
    setTodayAsked((asked) => asked + 1)
  }

  useCalendarShortcuts((shortcut: Shortcut) => {
    if (shortcut.kind === 'today') showToday()
    if (shortcut.kind === 'step') onShow(view, neighbourOf(view, day, shortcut.step))
    if (shortcut.kind === 'view') onShow(shortcut.view, day)
  })

  const openDay = (shown: Date) => onShow('day', shown)
  const arrow = (step: 1 | -1) => ({
    onClick: () => onShow(view, neighbourOf(view, day, step)),
    onPointerEnter: () => readTheNeighbourAhead(queryClient, view, day, step),
    onFocus: () => readTheNeighbourAhead(queryClient, view, day, step),
  })

  return (
    <ToDoBoxOf value={toDoBox}>
      <div className="space-y-4">
        <PageHeader title={t('calendar.title')} description={t('calendar.subtitle')} />

        <div className="flex flex-wrap items-center gap-2">
          <Button variant="outline" size="sm" onClick={showToday}>
            {t('calendar.today')}
          </Button>
          <div className="flex">
            <Button variant="ghost" size="icon-sm" {...arrow(-1)}>
              <ChevronLeft aria-hidden />
              <span className="sr-only">{t('calendar.previous')}</span>
            </Button>
            <Button variant="ghost" size="icon-sm" {...arrow(1)}>
              <ChevronRight aria-hidden />
              <span className="sr-only">{t('calendar.next')}</span>
            </Button>
          </div>
          <Popover open={jumping} onOpenChange={setJumping}>
            <PopoverTrigger asChild>
              <Button variant="ghost" size="sm" className="font-semibold text-base">
                {titleOf(view, day, period)}
                <CalendarSearch aria-hidden className="text-muted-foreground" />
                <span className="sr-only">{t('calendar.jumpTo')}</span>
              </Button>
            </PopoverTrigger>
            <PopoverContent align="start" className="w-auto p-3" data-leaves-keys-to-the-page="">
              <MiniMonth
                selected={day}
                today={now}
                onPick={(picked) => {
                  setJumping(false)
                  onShow(view, picked)
                }}
              />
            </PopoverContent>
          </Popover>
          <fieldset className="ml-auto flex rounded-lg border p-0.5">
            <legend className="sr-only">{t('calendar.view')}</legend>
            {VIEWS.map((shown) => (
              <Button
                key={shown}
                variant={shown === view ? 'secondary' : 'ghost'}
                size="sm"
                aria-pressed={shown === view}
                onClick={() => onShow(shown, day)}
              >
                {t(`calendar.views.${shown}`)}
              </Button>
            ))}
          </fieldset>
        </div>
        <div className="flex flex-wrap items-center justify-between gap-2">
          <CalendarLegend hidden={hidden} onFilter={onFilter} />
          <ZoneKey zones={schoolZones} />
          <StatusKey />
          {showsAMonth && <MonthSummary summed={data.month} month={month} calendar={salesCalendar} />}
        </div>
        {showsAMonth && (
          <WatchList
            lines={watchListOf({
              month,
              now,
              exchanges: onceEach([...data.items, ...(nextMonth.data?.items ?? [])]),
              calendar: salesCalendar,
              zones: schoolZones,
            })}
            onOpen={openById}
          />
        )}

        {view === 'month' && (
          <MonthView
            period={period}
            month={day.getMonth()}
            items={items}
            toDos={toDos}
            late={late}
            dropOn={dropOn}
            now={now}
            contextOfDay={contextOfDay}
            schoolZones={schoolZones}
            onOpenDay={openDay}
            {...gestures}
          />
        )}
        {(view === 'week' || view === 'day') && (
          <TimeGridView
            key={view}
            period={period}
            items={items}
            toDos={toDos}
            late={late}
            dropOn={dropOn}
            now={now}
            contextOfDay={contextOfDay}
            schoolZones={schoolZones}
            onOpenDay={view === 'week' ? openDay : undefined}
            onChooseSlot={data._links.searchContacts ? setSlot : undefined}
            todayAsked={todayAsked}
            {...gestures}
          />
        )}
        {view === 'agenda' && (
          <AgendaView
            period={period}
            items={items}
            toDos={toDos}
            late={late}
            now={now}
            onOpen={open}
            onNote={data._links.searchContacts ? () => setNoting(true) : undefined}
            todayAsked={todayAsked}
          />
        )}
        <PlanInASlot slot={slot} onClose={() => setSlot(null)} interlocutorSearch={interlocutorSearch} />
        <ExchangeWithSomeone
          gesture={noting ? 'note' : null}
          onClose={() => setNoting(false)}
          interlocutorSearch={interlocutorSearch}
        />

        <p className="hidden text-muted-foreground text-xs md:block">{t('calendar.shortcuts')}</p>
      </div>
    </ToDoBoxOf>
  )
}
