import { Square } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import { formatCalendarDayFromNow, formatDayFromNow } from '@/shared/lib/format'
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
 * says in red that nothing comes next. Nothing at all while the organization's follow-up is not known.
 */
export function NextStep({ followUp }: { followUp?: FollowUp }) {
  const { t } = useTranslation()

  if (!followUp) return null
  if (followUp.nextExchange) return <ExchangeOnItsDay exchange={followUp.nextExchange} status="planned" />
  if (followUp.nextToDoDueOn) return <ToDoOnItsDay day={followUp.nextToDoDueOn} />

  return <span className="font-medium text-destructive">{t('organizations.table.noNextStep')}</span>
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
      <time dateTime={day} className="whitespace-nowrap">
        {formatCalendarDayFromNow(day)}
      </time>
    </span>
  )
}

/** The tile says the channel to the eye; screen readers hear its name, since the follow-up does not tell its status. */
function ExchangeOnItsDay({ exchange, status }: { exchange: FollowUpExchange; status: ExchangeStatus }) {
  const { t } = useTranslation()

  return (
    <span className="flex items-center gap-2">
      <span aria-hidden>
        <TypeTile channel={exchange.channel} status={status} className="size-5" />
      </span>
      <span className="sr-only">{t(`exchanges.channels.${exchange.channel}`)}</span>
      <time dateTime={exchange.at} className="whitespace-nowrap">
        {formatDayFromNow(new Date(exchange.at))}
      </time>
    </span>
  )
}
