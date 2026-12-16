import { useInfiniteQuery } from '@tanstack/react-query'
import { Link, useMatchRoute } from '@tanstack/react-router'
import { SquareArrowOutUpRight } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import { type ExchangeDetail, timelineQuery } from '../queries'
import { toHandleApart } from '../still-to-handle'
import { ExchangeLine } from './exchange-line'

/** How many of the last exchanges with the contact show beside the opened one. */
const LAST_EXCHANGES_SHOWN = 3

/** Who a contact is, a short version of their card. The page that composes the exchanges with the contacts gives it. */
export type ContactSummaryOf = (contactId: string) => ReactNode

type Props = { exchange: ExchangeDetail; contactSummary?: ContactSummaryOf }

/**
 * Who the exchange is with, below it: the contact's summary and their last exchanges, when the page gives the summary,
 * then their card or the organization's. A forgotten contact has neither. Over that card, the page already shows them.
 */
export function ExchangeInterlocutor({ exchange, contactSummary }: Props) {
  const { t } = useTranslation()
  const { interlocutor } = exchange
  const aContactToShow = interlocutor.kind === 'person' && interlocutor.presence !== 'forgotten'
  const overTheirCard = useIsTheCardOf(interlocutor)

  if (overTheirCard) return null

  return (
    <>
      {aContactToShow && contactSummary && (
        <section aria-label={t('exchanges.detail.theContact')} className="space-y-3 border-t px-4 pt-3">
          {contactSummary(interlocutor.id)}
          <LastExchanges contactId={interlocutor.id} />
        </section>
      )}
      {exchange._links.interlocutor && <OpenTheCard interlocutor={interlocutor} />}
    </>
  )
}

type TheInterlocutor = ExchangeDetail['interlocutor']

function useIsTheCardOf(interlocutor: TheInterlocutor): boolean {
  const matchRoute = useMatchRoute()

  return Boolean(
    interlocutor.kind === 'person'
      ? matchRoute({ to: '/contacts/$contactId', params: { contactId: interlocutor.id } })
      : matchRoute({ to: '/organizations/$organizationId', params: { organizationId: interlocutor.id } }),
  )
}

function LastExchanges({ contactId }: { contactId: string }) {
  const { t } = useTranslation()
  const timeline = useInfiniteQuery(timelineQuery(contactId))
  const past = timeline.data?.pages[0]?.items ?? []
  const last = toHandleApart(past, (exchange) => exchange).handled.slice(0, LAST_EXCHANGES_SHOWN)

  if (last.length === 0) return null

  return (
    <div className="space-y-2">
      <h3 className="font-medium text-sm">{t('exchanges.detail.lastExchanges')}</h3>
      <ul className="space-y-2 text-sm">
        {last.map((exchange) => (
          <li key={exchange.id}>
            <ExchangeLine exchange={exchange} wholeText />
          </li>
        ))}
      </ul>
    </div>
  )
}

function OpenTheCard({ interlocutor }: { interlocutor: TheInterlocutor }) {
  const { t } = useTranslation()

  return (
    <div className="flex justify-end px-4 pb-2">
      <Button variant="outline" asChild>
        {interlocutor.kind === 'person' ? (
          <Link to="/contacts/$contactId" params={{ contactId: interlocutor.id }}>
            <SquareArrowOutUpRight aria-hidden /> {t('exchanges.detail.openTheCard')}
          </Link>
        ) : (
          <Link to="/organizations/$organizationId" params={{ organizationId: interlocutor.id }}>
            <SquareArrowOutUpRight aria-hidden /> {t('exchanges.detail.openTheCard')}
          </Link>
        )}
      </Button>
    </div>
  )
}
