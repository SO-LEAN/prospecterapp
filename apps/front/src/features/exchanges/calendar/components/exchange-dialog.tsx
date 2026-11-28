import { ExchangeDetailSheet, type StartWith } from '../../components/exchange-detail'
import type { ContactSummaryOf } from '../../components/exchange-interlocutor'
import type { CalendarExchange } from '../queries'

type Props = {
  item: CalendarExchange | null
  onClose: () => void
  contactSummary: ContactSummaryOf
  /** Opens the exchange on its report, to mark it done at once, or on its move. */
  startWith?: StartWith
}

/** A past or upcoming exchange, opened from the calendar or the day, in the panel every screen opens it in. */
export function ExchangeDialog({ item, onClose, contactSummary, startWith }: Props) {
  return (
    <ExchangeDetailSheet
      exchangeId={item?.exchange.id ?? null}
      onClose={onClose}
      startWith={startWith}
      contactSummary={contactSummary}
    />
  )
}
