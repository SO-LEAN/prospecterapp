import { Square } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import {
  formatCalendarDay,
  formatCalendarDistanceFromNow,
  formatDay,
  formatDistanceFromNow,
} from '@/shared/lib/format'
import type { ExchangeStatus } from '@/shared/ui/event/status-mark'
import { TypeTile } from '@/shared/ui/event/type-tile'

type FollowUp = components['schemas']['FollowUpResource']
type FollowUpExchange = components['schemas']['FollowUpExchangeResource']

/** The last exchange done or missed with the organization: its channel's tile and its day, with how long ago it was. */
export function LastExchange({ exchange }: { exchange?: FollowUpExchange | null }) {
  if (!exchange) return null

  return <ExchangeOnItsDay exchange={exchange} status="done" />
}

/**
 * What comes next with the organization: the next exchange planned, or else the next to-do's day. Without either, it
 * says in red that nothing comes next. It shows nothing while the organization's follow-up is unknown.
 */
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

/** A to-do's box, amber as in the calendar, and the day it is due, with how far it is. */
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

/**
 * The tile shows the channel. Screen readers hear the channel's name instead, since the follow-up does not give the
 * exchange's status.
 */
function ExchangeOnItsDay({ exchange, status }: { exchange: FollowUpExchange; status: ExchangeStatus }) {
  const { t } = useTranslation()

  return (
    <span className="flex items-center gap-2">
      <span aria-hidden>
        <TypeTile channel={exchange.channel} status={status} className="size-5" />
      </span>
      <span className="sr-only">{t(`exchanges.channels.${exchange.channel}`)}</span>
      <DayAndDistance
        dateTime={exchange.at}
        day={formatDay(new Date(exchange.at))}
        distance={formatDistanceFromNow(new Date(exchange.at))}
      />
    </span>
  )
}

/** The day on its line, and how far it is from now below it, dimmed: the row keeps its height and its columns stay narrow. */
function DayAndDistance({ dateTime, day, distance }: { dateTime: string; day: string; distance: string }) {
  return (
    <time dateTime={dateTime} className="whitespace-nowrap">
      <span className="block leading-5">{day}</span>{' '}
      <span className="block text-muted-foreground text-xs leading-4">{distance}</span>
    </time>
  )
}
