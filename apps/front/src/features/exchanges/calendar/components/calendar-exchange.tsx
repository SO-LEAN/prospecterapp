import type { ComponentProps, ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { formatHour } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { EventPill } from '@/shared/ui/event/event-pill'
import { ToAttachMarker } from '@/shared/ui/event/markers'
import { isToHandle } from '../dates'
import type { CalendarExchange } from '../queries'

type Props = Omit<ComponentProps<'button'>, 'children'> & {
  item: CalendarExchange
  now: Date
  /** The member can grab it to drag it, in a view that handles the gestures, when the API lets it move. */
  movable?: boolean
  /** Being dragged, it is lifted above the others. */
  dragged?: boolean
  /** Its slot has ended and it is not processed, as the API says (ADR 0134). */
  late?: boolean
  children?: ReactNode
}

/**
 * A calendar exchange: its hour and who it is with, on a pill of its channel's tint in its status's material. One to
 * handle or late has a red edge and an icon, and a late one pulses once when shown. A click opens it. When the API
 * lets it move, the member can grab it to drag it. The class names style the pill, which fills the button. A pill
 * too narrow for its « À rattacher » drops its hour, which its place and its name for screen readers still give.
 */
export function CalendarExchangeChip({
  item,
  now,
  movable = false,
  dragged = false,
  late = false,
  className,
  children,
  ...button
}: Props) {
  const { t } = useTranslation()
  const { exchange, interlocutor } = item
  const toHandle = isToHandle(exchange, now)
  const name = interlocutor.name ?? t('calendar.nobody')
  const status = late
    ? t('calendar.late')
    : toHandle
      ? t('calendar.toHandle')
      : t(`exchanges.statuses.${exchange.status}`)
  const label = t('calendar.described', {
    hour: formatHour(exchange.occurredAt),
    channel: t(`exchanges.channels.${exchange.channel}`),
    name,
    status,
  })

  return (
    <button
      type="button"
      aria-label={label}
      data-movable={movable && exchange._links.move ? '' : undefined}
      data-late={late ? '' : undefined}
      className={cn(
        'relative block w-full min-w-0 select-none rounded-md text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 data-movable:cursor-grab data-movable:touch-none',
        late && 'motion-safe:animate-late-once',
        dragged && 'z-20 cursor-grabbing opacity-90 shadow-lg ring-2 ring-ring',
      )}
      {...button}
    >
      <EventPill
        channel={exchange.channel}
        status={exchange.status}
        late={late || toHandle}
        className={cn('@container h-full overflow-hidden', className)}
      >
        <span className={cn('shrink-0 tabular-nums', exchange.contactToAttach && '@max-[9rem]:hidden')}>
          {formatHour(exchange.occurredAt)}
        </span>
        <span title={name} className="truncate font-medium">
          {name}
        </span>
        <ToAttachMarker exchange={exchange} className="text-current" />
      </EventPill>
      {children}
    </button>
  )
}
