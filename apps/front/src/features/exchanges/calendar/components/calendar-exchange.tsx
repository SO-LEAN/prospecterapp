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
  /** How a pill too narrow to read keeps its hour and its name readable. */
  whenNarrow?: WhenNarrow
  children?: ReactNode
}

/**
 * A pill of the week or the day has a single line: it drops its channel's icon and its status's mark, which its tint and
 * its material still give. A pill of the month has room below: its name goes onto a second line.
 */
type WhenNarrow = 'dropTheMarks' | 'wrapTheName'

const WHEN_NARROW: Record<WhenNarrow, { pill?: string; marks?: string; name?: string }> = {
  dropTheMarks: { pill: '@max-[7rem]:gap-0.5 @max-[7rem]:px-1', marks: '@max-[7rem]:hidden' },
  wrapTheName: { pill: '@max-[7rem]:flex-wrap', name: '@max-[7rem]:basis-full' },
}

/**
 * A calendar exchange: its hour and who it is with, on a pill of its channel's tint in its status's material. One to
 * handle or late has a red edge and an icon, and a late one pulses once when shown. A click opens it. When the API
 * lets it move, the member can grab it to drag it. The class names style the pill, which fills the button. A pill
 * too narrow for its « À rattacher » drops its hour, which its place and its name for screen readers still give. Its
 * tooltip repeats that name: its hour, its channel, who it is with and that contact's organization, and its status.
 */
export function CalendarExchangeChip({
  item,
  now,
  movable = false,
  dragged = false,
  late = false,
  whenNarrow,
  className,
  children,
  ...button
}: Props) {
  const { t } = useTranslation()
  const { exchange, interlocutor, organization } = item
  const toHandle = isToHandle(exchange, now)
  const name = interlocutor.name ?? t('calendar.nobody')
  const withWhom = organization
    ? t('calendar.ofTheOrganization', { name, organization: organization.name })
    : name
  const status = late
    ? t('calendar.late')
    : toHandle
      ? t('calendar.toHandle')
      : t(`exchanges.statuses.${exchange.status}`)
  const narrow = whenNarrow ? WHEN_NARROW[whenNarrow] : {}
  const label = t('calendar.described', {
    hour: formatHour(exchange.occurredAt),
    channel: t(`exchanges.channels.${exchange.channel}`),
    name: withWhom,
    status,
  })

  return (
    <button
      type="button"
      aria-label={label}
      title={label}
      data-movable={movable && exchange._links.move ? '' : undefined}
      data-late={late ? '' : undefined}
      className={cn(
        '@container relative block w-full min-w-0 select-none rounded-md text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 data-movable:cursor-grab data-movable:touch-none',
        late && 'motion-safe:animate-late-once',
        dragged && 'z-20 cursor-grabbing opacity-90 shadow-lg ring-2 ring-ring',
      )}
      {...button}
    >
      <EventPill
        channel={exchange.channel}
        status={exchange.status}
        late={late || toHandle}
        className={cn('h-full overflow-hidden', narrow.pill, className)}
        marksClassName={narrow.marks}
      >
        <span className={cn('shrink-0 tabular-nums', exchange.contactToAttach && '@max-[9rem]:hidden')}>
          {formatHour(exchange.occurredAt)}
        </span>
        <span className={cn('truncate font-medium', narrow.name)}>{name}</span>
        <ToAttachMarker exchange={exchange} className="text-current" />
      </EventPill>
      {children}
    </button>
  )
}
