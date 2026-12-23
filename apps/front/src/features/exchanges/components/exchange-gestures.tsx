import { Ban, CalendarClock, CircleCheck, PhoneMissed } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { DropdownMenuItem } from '@/shared/ui/dropdown-menu'
import { GestureColumns } from '@/shared/ui/gesture-columns'
import { KeyOfTheLine } from '@/shared/ui/line-keys'
import { useUndoable } from '@/shared/ui/undo-toast'
import { useCancelExchange, useMarkExchangeMissed } from '../mutations'
import type { Canceller, Exchange } from '../queries'
import { CancelExchangeConfirmation } from './cancel-exchange-confirmation'
import type { StartWith } from './exchange-detail'

type Props = {
  exchange: Pick<Exchange, 'id' | '_links'>
  onOpen: (startWith: StartWith) => void
  /** Takes the line away while its gesture can be taken back, and returns the function that puts it back. */
  onLeave?: () => () => void
}

const stayingInPlace = () => () => undefined

export function ExchangeGestures({ exchange, onOpen, onLeave = stayingInPlace }: Props) {
  const { _links } = exchange
  const cancel = useCancel({ link: _links.cancel, onLeave })

  return (
    <div className="flex flex-wrap gap-2 empty:hidden">
      {_links.markDone && <MarkDone onOpen={onOpen} />}
      {_links.markMissed && <MarkMissed link={_links.markMissed} onLeave={onLeave} />}
      {_links.cancel && <Cancel onCancel={cancel.ask} />}
      {_links.move && <Move onOpen={onOpen} />}
      {cancel.confirmation}
    </div>
  )
}

export function ExchangeGestureColumns({ exchange, onOpen, onLeave }: Required<Props>) {
  const { t } = useTranslation()
  const { _links } = exchange
  const cancel = useCancel({ link: _links.cancel, onLeave })

  return (
    <>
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
            button: <Cancel onCancel={cancel.ask} />,
            item: <CancelItem onCancel={cancel.ask} />,
          }
        }
      />
      {cancel.confirmation}
    </>
  )
}

type OpeningProps = Pick<Props, 'onOpen'>

function MarkDone({ onOpen }: OpeningProps) {
  const { t } = useTranslation()
  const label = t('exchanges.handling.done')

  return (
    <KeyOfTheLine shortcut="F" label={label}>
      <Button size="sm" onClick={() => onOpen('report')}>
        <CircleCheck aria-hidden /> {label}
      </Button>
    </KeyOfTheLine>
  )
}

function Move({ onOpen }: OpeningProps) {
  const { t } = useTranslation()
  const label = t('exchanges.handling.move')

  return (
    <KeyOfTheLine shortcut="R" label={label}>
      <Button variant="outline" size="sm" onClick={() => onOpen('move')}>
        <CalendarClock aria-hidden /> {label}
      </Button>
    </KeyOfTheLine>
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

type GestureProps = { link: Link; onLeave: NonNullable<Props['onLeave']> }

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
  const label = t('exchanges.handling.missed')

  return (
    <KeyOfTheLine shortcut="M" label={label}>
      <Button variant="outline" size="sm" onClick={markMissed}>
        <PhoneMissed aria-hidden /> {label}
      </Button>
    </KeyOfTheLine>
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

/** The question sits beside the gestures, out of the line's menu, which closes as it opens. */
function useCancel({ link, onLeave }: { link: Link | undefined; onLeave: GestureProps['onLeave'] }) {
  const { t } = useTranslation()
  const cancel = useCancelExchange()
  const undoable = useUndoable()
  const [asking, setAsking] = useState(false)

  const confirm = (cancelling: Link, canceller: Canceller | null) => {
    const back = onLeave()
    undoable(
      t('exchanges.handling.cancelled'),
      (sending) => cancel.mutate({ link: cancelling, body: { canceller }, ...sending }, { onError: back }),
      back,
    )
  }

  return {
    ask: () => setAsking(true),
    confirmation: link && (
      <CancelExchangeConfirmation
        open={asking}
        onOpenChange={setAsking}
        onConfirm={(canceller) => confirm(link, canceller)}
      />
    ),
  }
}

type CancelProps = { onCancel: () => void }

function Cancel({ onCancel }: CancelProps) {
  const { t } = useTranslation()
  const label = t('toProcess.cancelled')

  return (
    <KeyOfTheLine shortcut="X" label={label}>
      <Button variant="outline" size="sm" onClick={onCancel}>
        <Ban aria-hidden /> {label}
      </Button>
    </KeyOfTheLine>
  )
}

function CancelItem({ onCancel }: CancelProps) {
  const { t } = useTranslation()

  return (
    <DropdownMenuItem onSelect={onCancel}>
      <Ban aria-hidden /> {t('toProcess.cancelled')}
    </DropdownMenuItem>
  )
}
