import { ArrowDownLeft, ArrowUpRight, type LucideIcon } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { CHANNEL_ICONS, type Channel } from './channel'
import { FAMILY_OF_CHANNEL, STATUS_MATERIALS } from './family'
import type { ExchangeStatus } from './status-mark'

type Direction = 'inbound' | 'outbound'

const DIRECTION_ICONS: Record<Direction, LucideIcon> = {
  inbound: ArrowDownLeft,
  outbound: ArrowUpRight,
}

/** A given direction shows as an arrow, and screen readers say it in place of the status. */
export function TypeTile({
  channel,
  direction,
  status = 'done',
  className,
}: {
  channel: Channel
  direction?: Direction
  status?: ExchangeStatus
  className?: string
}) {
  const { t } = useTranslation()
  const ChannelIcon = CHANNEL_ICONS[channel]
  const DirectionIcon = direction && DIRECTION_ICONS[direction]
  const said = [
    t(`exchanges.channels.${channel}`),
    direction ? t(`events.directions.${direction}`) : t(`events.statuses.${status}`),
  ]

  return (
    <span
      role="img"
      aria-label={said.join(', ')}
      className={cn(
        'relative inline-flex size-6.5 shrink-0 items-center justify-center rounded-md',
        STATUS_MATERIALS[status](FAMILY_OF_CHANNEL[channel]),
        className,
      )}
    >
      <ChannelIcon aria-hidden className="size-3.5" />
      {DirectionIcon && (
        <DirectionIcon
          aria-hidden
          className="absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full bg-card"
        />
      )}
    </span>
  )
}
