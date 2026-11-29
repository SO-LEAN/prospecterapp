import { useSuspenseQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { ArrowRight } from 'lucide-react'
import type { CSSProperties } from 'react'
import { useTranslation } from 'react-i18next'
import { formatDay } from '@/shared/lib/format'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { Skeleton } from '@/shared/ui/skeleton'
import { CalendarExchangeChip } from '../../calendar/components/calendar-exchange'
import { startOfDay } from '../../calendar/dates'
import { hoursFromMidnight, placeInTheDay } from '../../calendar/time-grid'
import { ExchangeLine } from '../../components/exchange-line'
import { useOpenTheExchange } from '../../components/opened-exchange'
import { useNow } from '../../use-now'
import { hoursShownOf } from '../moments'
import { type DayExchange, myDayQuery } from '../queries'

/**
 * Where something is in the agenda is data, not a style. It goes to the agenda's classes as custom properties, in
 * hours from the first hour shown and in lanes.
 */
const placed = (properties: Record<`--${string}`, number>) => properties as CSSProperties

/**
 * My day on « Aujourd’hui »: today's agenda over the working hours, with the line of now. An exchange opens in the
 * exchange's panel.
 */
export function DayAgenda() {
  const { t } = useTranslation()
  const now = useNow()
  const { data: myDay } = useSuspenseQuery(myDayQuery(startOfDay(now)))
  const openTheExchange = useOpenTheExchange()
  const open = ({ exchange }: DayExchange) => openTheExchange(exchange.id)

  return (
    <Card>
      <CardHeader>
        <CardTitle>
          <h2 className="flex items-baseline gap-2">
            {t('myDay.today')}{' '}
            <span className="font-normal text-muted-foreground text-sm">{formatDay(now, now)}</span>
          </h2>
        </CardTitle>
        <CardAction>
          <Button variant="ghost" size="sm" asChild>
            <Link to="/calendar" search={{ view: 'day' }}>
              {t('myDay.openTheDay')} <ArrowRight aria-hidden />
            </Link>
          </Button>
        </CardAction>
      </CardHeader>
      <CardContent className="space-y-4">
        <DayHours items={myDay.today} now={now} onOpen={open} />
        <NextExchanges items={myDay.next} onOpen={open} />
      </CardContent>
    </Card>
  )
}

/** The agenda while my day is being read. The rest of the page already shows. */
export function DayAgendaSkeleton() {
  return (
    <Card>
      <CardHeader>
        <Skeleton className="h-5 w-32" />
      </CardHeader>
      <CardContent className="space-y-2">
        <Skeleton className="h-72 w-full" />
        <Skeleton className="h-10 w-full" />
      </CardContent>
    </Card>
  )
}

type Opens = (item: DayExchange) => void

/**
 * The day's hours, each exchange at its moment for its duration, overlapping ones side by side. A click opens the
 * exchange.
 */
function DayHours({ items, now, onOpen }: { items: DayExchange[]; now: Date; onOpen: Opens }) {
  const { t } = useTranslation()
  const inTheDay = placeInTheDay(items)
  const { first, last } = hoursShownOf(inTheDay)
  const hours = Array.from({ length: last - first }, (_, hour) => first + hour)
  const nowShown = first <= hoursFromMidnight(now) && hoursFromMidnight(now) < last

  return (
    <div
      style={placed({ '--hours': last - first })}
      className="relative flex h-[calc(var(--hours)*var(--hour))] [--hour:1.75rem]"
    >
      <ol className="w-10 shrink-0" aria-label={t('calendar.hours')}>
        {hours.map((hour) => (
          <li
            key={hour}
            className="h-(--hour) pr-1 text-right text-[11px] text-muted-foreground tabular-nums"
          >
            {t('calendar.hour', { hour })}
          </li>
        ))}
      </ol>
      <ol className="relative min-w-0 flex-1 border-l bg-[repeating-linear-gradient(to_bottom,var(--color-border)_0_1px,transparent_1px_var(--hour))]">
        {inTheDay.map(({ item, start, length, lane, lanes }) => (
          <li
            key={item.exchange.id}
            style={placed({ '--start': start - first, '--length': length, '--lane': lane, '--lanes': lanes })}
            className="absolute top-[calc(var(--start)*var(--hour))] left-[calc(var(--lane)*100%/var(--lanes))] grid h-[calc(var(--length)*var(--hour))] w-[calc(100%/var(--lanes))] p-px"
          >
            <CalendarExchangeChip
              item={item}
              now={now}
              className="items-start"
              onClick={() => onOpen(item)}
            />
          </li>
        ))}
        {nowShown && (
          <li
            aria-label={t('calendar.now')}
            style={placed({ '--now': hoursFromMidnight(now) - first })}
            className="pointer-events-none absolute inset-x-0 top-[calc(var(--now)*var(--hour))] z-10 h-0.5 bg-destructive before:absolute before:-top-1 before:-left-1 before:size-2.5 before:rounded-full before:bg-destructive"
          />
        )}
      </ol>
    </div>
  )
}

/** The next exchanges I planned after today, each on the line every list of exchanges shares. A click opens it. */
function NextExchanges({ items, onOpen }: { items: DayExchange[]; onOpen: Opens }) {
  const { t } = useTranslation()

  if (items.length === 0) {
    return <p className="border-t pt-3 text-muted-foreground text-sm">{t('myDay.nothingUpcoming')}</p>
  }

  return (
    <ul aria-label={t('myDay.upcoming')} className="divide-y border-t">
      {items.map((item) => (
        <li key={item.exchange.id}>
          <ExchangeLine
            exchange={item.exchange}
            interlocutor={item.interlocutor}
            organization={item.organization?.name}
            onOpen={() => onOpen(item)}
          />
        </li>
      ))}
    </ul>
  )
}
