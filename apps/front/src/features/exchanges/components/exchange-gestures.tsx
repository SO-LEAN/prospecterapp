import { Ban, CalendarClock, CircleCheck, PhoneMissed } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { DropdownMenuItem } from '@/shared/ui/dropdown-menu'
import { GestureColumns } from '@/shared/ui/gesture-columns'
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
  const { _links } = exchange

  return (
    <div className="flex flex-wrap gap-2 empty:hidden">
      {_links.markDone && <MarkDone onOpen={onOpen} />}
      {_links.markMissed && <MarkMissed link={_links.markMissed} onLeave={onLeave} />}
      {_links.cancel && <Cancel link={_links.cancel} onLeave={onLeave} />}
      {_links.move && <Move onOpen={onOpen} />}
    </div>
  )
}

/**
 * The gestures of an exchange's line in « À traiter », each in its column: « Fait », « Déplacer », « Manqué », then
 * « Annulé ». A phone keeps « Fait » and puts the others in the line's menu.
 */
export function ExchangeGestureColumns({ exchange, onOpen, onLeave }: Required<Props>) {
  const { t } = useTranslation()
  const { _links } = exchange

  return (
    <GestureColumns
      label={t('toProcess.otherGestures')}
      done={_links.markDone && <MarkDone onOpen={onOpen} />}
      move={_links.move && { button: <Move onOpen={onOpen} />, item: <MoveItem onOpen={onOpen} /> }}
      missed={
        _links.markMissed && {
          button: <MarkMissed link={_links.markMissed} onLeave={onLeave} />,
          item: <MarkMissedItem link={_links.markMissed} onLeave={onLeave} />,
        }
      }
      last={
        _links.cancel && {
          button: <Cancel link={_links.cancel} onLeave={onLeave} />,
          item: <CancelItem link={_links.cancel} onLeave={onLeave} />,
        }
      }
    />
  )
}

type OpeningProps = Pick<Props, 'onOpen'>

/** Opens the exchange's detail on its report. */
function MarkDone({ onOpen }: OpeningProps) {
  const { t } = useTranslation()
  const keyOf = useKeysOfTheLine()

  return (
    <Button size="sm" aria-keyshortcuts={keyOf('F')} onClick={() => onOpen('report')}>
      <CircleCheck aria-hidden /> {t('exchanges.handling.done')} <LineKbd shortcut="F" />
    </Button>
  )
}

/** Opens the exchange's detail on its move. */
function Move({ onOpen }: OpeningProps) {
  const { t } = useTranslation()
  const keyOf = useKeysOfTheLine()

  return (
    <Button variant="outline" size="sm" aria-keyshortcuts={keyOf('R')} onClick={() => onOpen('move')}>
      <CalendarClock aria-hidden /> {t('exchanges.handling.move')} <LineKbd shortcut="R" />
    </Button>
  )
}

function MoveItem({ onOpen }: OpeningProps) {
  const { t } = useTranslation()

  return (
    <DropdownMenuItem onSelect={() => onOpen('move')}>
      <CalendarClock aria-hidden /> {t('exchanges.handling.move')}
    </DropdownMenuItem>
  )
}

/** The gesture's link on the exchange, which it follows. */
type GestureProps = { link: Link; onLeave: NonNullable<Props['onLeave']> }

/** Marks the exchange missed once its toast no longer lets the member take it back. The line puts itself back on a refusal. */
function useMarkMissed({ link, onLeave }: GestureProps) {
  const { t } = useTranslation()
  const markMissed = useMarkExchangeMissed()
  const undoable = useUndoable()

  return () => {
    const back = onLeave()
    undoable(
      t('exchanges.handling.markedMissed'),
      (sending) => markMissed.mutate({ link, ...sending }, { onError: back }),
      back,
    )
  }
}

function MarkMissed(props: GestureProps) {
  const { t } = useTranslation()
  const markMissed = useMarkMissed(props)
  const keyOf = useKeysOfTheLine()

  return (
    <Button variant="outline" size="sm" aria-keyshortcuts={keyOf('M')} onClick={markMissed}>
      <PhoneMissed aria-hidden /> {t('exchanges.handling.missed')} <LineKbd shortcut="M" />
    </Button>
  )
}

function MarkMissedItem(props: GestureProps) {
  const { t } = useTranslation()
  const markMissed = useMarkMissed(props)

  return (
    <DropdownMenuItem onSelect={markMissed}>
      <PhoneMissed aria-hidden /> {t('exchanges.handling.missed')}
    </DropdownMenuItem>
  )
}

/**
 * Cancels the exchange, without saying who called it off, once its toast no longer lets the member take it back. The
 * line puts itself back on a refusal.
 */
function useCancel({ link, onLeave }: GestureProps) {
  const { t } = useTranslation()
  const cancel = useCancelExchange()
  const undoable = useUndoable()

  return () => {
    const back = onLeave()
    undoable(
      t('exchanges.handling.cancelled'),
      (sending) => cancel.mutate({ link, body: { canceller: null }, ...sending }, { onError: back }),
      back,
    )
  }
}

function Cancel(props: GestureProps) {
  const { t } = useTranslation()
  const cancel = useCancel(props)

  return (
    <Button variant="outline" size="sm" onClick={cancel}>
      <Ban aria-hidden /> {t('toProcess.cancelled')}
    </Button>
  )
}

function CancelItem(props: GestureProps) {
  const { t } = useTranslation()
  const cancel = useCancel(props)

  return (
    <DropdownMenuItem onSelect={cancel}>
      <Ban aria-hidden /> {t('toProcess.cancelled')}
    </DropdownMenuItem>
  )
}
