import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import { formatDay, formatDistanceFromNow } from '@/shared/lib/format'
import type { ExchangeStatus } from './status-mark'
import { TypeTile } from './type-tile'

type FollowUpExchange = components['schemas']['FollowUpExchangeResource']

export function LastExchange({ exchange }: { exchange?: FollowUpExchange | null }) {
  if (!exchange) return null

  return <ExchangeOnItsDay exchange={exchange} status="done" />
}

/** Screen readers hear the channel's name, since the follow-up does not give the exchange's status. */
export function ExchangeOnItsDay({
  exchange,
  status,
}: {
  exchange: FollowUpExchange
  status: ExchangeStatus
}) {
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

/** The distance sits below the day, so that the row keeps its height and its columns stay narrow. */
export function DayAndDistance({
  dateTime,
  day,
  distance,
}: {
  dateTime: string
  day: string
  distance: string
}) {
  return (
    <time dateTime={dateTime} className="whitespace-nowrap">
      <span className="block leading-5">{day}</span>{' '}
      <span className="block text-muted-foreground text-xs leading-4">{distance}</span>
    </time>
  )
}
