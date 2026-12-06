import { Ban, CalendarClock, CircleCheck, PhoneMissed } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { KbdOf } from '@/shared/ui/kbd'
import { useCancelExchange, useMarkExchangeMissed, useUndoable } from '../mutations'
import type { Exchange } from '../queries'
import type { StartWith } from './exchange-detail'

type Props = {
  exchange: Pick<Exchange, 'id' | '_links'>
  /** Opens the exchange's detail, on its report or on its move. */
  onOpen: (startWith: StartWith) => void
  /** Takes the line away while its gesture can be taken back, and returns the function that puts it back. */
  onLeave?: () => () => void
  /** Shows each gesture's key, on a line that handles keys (« À traiter »). */
  withKeys?: boolean
}

/** A line that stays in place while its gesture can be taken back has nothing to put back. */
const stayingInPlace = () => () => undefined

/** What an exchange's line offers at hand, as its links allow. */
export function ExchangeGestures({ exchange, onOpen, onLeave = stayingInPlace, withKeys = false }: Props) {
  const { t } = useTranslation()
  const { _links } = exchange
  const keyOf = (key: string) => (withKeys ? key : undefined)

  return (
    <div className="flex flex-wrap gap-2 empty:hidden">
      {_links.markDone && (
        <Button size="sm" aria-keyshortcuts={keyOf('F')} onClick={() => onOpen('report')}>
          <CircleCheck aria-hidden /> {t('exchanges.handling.done')} <KbdOf shortcut={keyOf('F')} />
        </Button>
      )}
      {_links.markMissed && <MarkMissed link={_links.markMissed} onLeave={onLeave} shortcut={keyOf('M')} />}
      {_links.cancel && <Cancel link={_links.cancel} onLeave={onLeave} />}
      {_links.move && (
        <Button variant="outline" size="sm" aria-keyshortcuts={keyOf('R')} onClick={() => onOpen('move')}>
          <CalendarClock aria-hidden /> {t('exchanges.handling.move')} <KbdOf shortcut={keyOf('R')} />
        </Button>
      )}
    </div>
  )
}

/** The gesture's link on the exchange, which it follows. */
type GestureProps = { link: Link; onLeave: NonNullable<Props['onLeave']> }

/** Marks the exchange missed once its toast no longer lets the member take it back. The line puts itself back on a refusal. */
function MarkMissed({ link, onLeave, shortcut }: GestureProps & { shortcut?: string }) {
  const { t } = useTranslation()
  const markMissed = useMarkExchangeMissed()
  const undoable = useUndoable()

  return (
    <Button
      variant="outline"
      size="sm"
      aria-keyshortcuts={shortcut}
      onClick={() => {
        const back = onLeave()
        undoable(
          t('exchanges.handling.markedMissed'),
          () => markMissed.mutate({ link }, { onError: back }),
          back,
        )
      }}
    >
      <PhoneMissed aria-hidden /> {t('exchanges.handling.missed')} <KbdOf shortcut={shortcut} />
    </Button>
  )
}

/**
 * Cancels the exchange, without saying who called it off, once its toast no longer lets the member take it back. The
 * line puts itself back on a refusal.
 */
function Cancel({ link, onLeave }: GestureProps) {
  const { t } = useTranslation()
  const cancel = useCancelExchange()
  const undoable = useUndoable()

  return (
    <Button
      variant="outline"
      size="sm"
      onClick={() => {
        const back = onLeave()
        undoable(
          t('exchanges.handling.cancelled'),
          () => cancel.mutate({ link, body: { canceller: null } }, { onError: back }),
          back,
        )
      }}
    >
      <Ban aria-hidden /> {t('toProcess.cancelled')}
    </Button>
  )
}
