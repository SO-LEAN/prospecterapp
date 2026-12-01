import type { ReactNode } from 'react'
import { cn } from '@/shared/lib/utils'
import { CHANNEL_ICONS, type Channel } from './channel'
import { FAMILY_OF_CHANNEL, LATE_EDGE, STATUS_MATERIALS } from './family'
import { type ExchangeStatus, StatusMark } from './status-mark'

/**
 * A calendar event: its channel's icon, its status's mark and its content, in its family's tint and its status's
 * material. A late one has a red edge. Its marks' classes can hide the icon and the mark, leaving room to its content.
 */
export function EventPill({
  channel,
  status,
  late = false,
  className,
  marksClassName,
  children,
}: {
  channel: Channel
  status: ExchangeStatus
  late?: boolean
  className?: string
  marksClassName?: string
  children?: ReactNode
}) {
  const ChannelIcon = CHANNEL_ICONS[channel]

  return (
    <span
      data-slot="event-pill"
      className={cn(
        'flex min-w-0 items-center gap-1 rounded-md px-1.5 py-0.5 text-xs leading-5',
        STATUS_MATERIALS[status](FAMILY_OF_CHANNEL[channel]),
        late && LATE_EDGE,
        className,
      )}
    >
      <ChannelIcon aria-hidden className={cn('size-3 shrink-0', marksClassName)} />
      <StatusMark status={status} late={late} className={marksClassName} />
      {children}
    </span>
  )
}
