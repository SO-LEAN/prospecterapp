import { Ban, CalendarClock, CircleCheck, PhoneMissed } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { LineKbd, useKeysOfTheLine } from '@/shared/ui/line-keys'
import { useUndoable } from '@/shared/ui/undo-toast'
import { useCancelExchange, useMarkExchangeMissed } from '../mutations'
import type { Exchange } from '../queries'
import type { StartWith } from './exchange-detail'

type Props = {
  exchange: Pick<Exchange, 'id' | '_links'>
  /** Opens the exchange's detail, on its report or on its move. */
  onOpen: (startWith: StartWith) => void
  /** Takes the line away while its gesture can be taken back, and returns the function that puts it back. */
  onLeave?: () => () => void
}

/** A line that stays in place while its gesture can be taken back has nothing to put back. */
const stayingInPlace = () => () => undefined

/**
 * What an exchange's line offers at hand, as its links allow. On a line that answers keys (« À traiter »), each gesture
 * that has a key names it.
 */
export function ExchangeGestures({ exchange, onOpen, onLeave = stayingInPlace }: Props) {
  const { t } = useTranslation()
  const { _links } = exchange
  const keyOf = useKeysOfTheLine()

  return (
    <div className="flex flex-wrap gap-2 empty:hidden">
      {_links.markDone && (
        <Button size="sm" aria-keyshortcuts={keyOf('F')} onClick={() => onOpen('report')}>
          <CircleCheck aria-hidden /> {t('exchanges.handling.done')} <LineKbd shortcut="F" />
        </Button>
      )}
      {_links.markMissed && <MarkMissed link={_links.markMissed} onLeave={onLeave} />}
      {_links.cancel && <Cancel link={_links.cancel} onLeave={onLeave} />}
      {_links.move && (
        <Button variant="outline" size="sm" aria-keyshortcuts={keyOf('R')} onClick={() => onOpen('move')}>
          <CalendarClock aria-hidden /> {t('exchanges.handling.move')} <LineKbd shortcut="R" />
        </Button>
      )}
    </div>
  )
}

/** The gesture's link on the exchange, which it follows. */
type GestureProps = { link: Link; onLeave: NonNullable<Props['onLeave']> }

/** Marks the exchange missed once its toast no longer lets the member take it back. The line puts itself back on a refusal. */
function MarkMissed({ link, onLeave }: GestureProps) {
  const { t } = useTranslation()
  const markMissed = useMarkExchangeMissed()
  const undoable = useUndoable()
  const keyOf = useKeysOfTheLine()

  return (
    <Button
      variant="outline"
      size="sm"
      aria-keyshortcuts={keyOf('M')}
      onClick={() => {
        const back = onLeave()
        undoable(
          t('exchanges.handling.markedMissed'),
          () => markMissed.mutate({ link }, { onError: back }),
          back,
        )
      }}
    >
      <PhoneMissed aria-hidden /> {t('exchanges.handling.missed')} <LineKbd shortcut="M" />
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
