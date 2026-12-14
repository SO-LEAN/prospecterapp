import { useNavigate, useSearch } from '@tanstack/react-router'
import { ExchangeDetailSheet, type OpportunitiesOf, type StartWith } from './exchange-detail'
import type { ContactSummaryOf } from './exchange-interlocutor'

/**
 * The panel slides over the page, which stays where the member scrolled it while it opens and once it closes. The router
 * would otherwise scroll each new address to its top.
 */
const WHERE_THE_PAGE_IS = { resetScroll: false } as const

/** Opens an exchange's panel over the current page, possibly on its report or its move. The address names it. */
export function useOpenTheExchange() {
  const navigate = useNavigate()

  return (exchangeId: string, startWith?: StartWith) =>
    void navigate({
      to: '.',
      search: (search) => ({ ...search, exchange: exchangeId, on: startWith }),
      ...WHERE_THE_PAGE_IS,
    })
}

/**
 * The panel of the exchange that the address names (`?exchange=`), over any page. Closing it leaves the page as it
 * was, its address without the exchange.
 */
export function OpenedExchange({
  contactSummary,
  opportunitiesOf,
}: {
  contactSummary: ContactSummaryOf
  opportunitiesOf?: OpportunitiesOf
}) {
  const { exchange, on } = useSearch({ strict: false })
  const navigate = useNavigate()

  return (
    <ExchangeDetailSheet
      exchangeId={exchange ?? null}
      startWith={on}
      contactSummary={contactSummary}
      opportunitiesOf={opportunitiesOf}
      onClose={() =>
        void navigate({
          to: '.',
          search: ({ exchange: _closed, on: _on, ...search }) => search,
          replace: true,
          ...WHERE_THE_PAGE_IS,
        })
      }
    />
  )
}
