import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import type { ExchangeDetail } from '@/features/exchanges/queries'
import { Checkbox } from '@/shared/ui/checkbox'
import { useLinkExchange, useUnlinkExchange } from '../mutations'

type ExchangeOpportunity = ExchangeDetail['opportunities'][number]

/**
 * The opportunities of the exchange's organizations, each ticked while its timeline shows the exchange. Ticking one
 * links the exchange to it, unticking unlinks it, by the link the opportunity offers: an exchange may join several.
 */
export function ExchangeOpportunities({ exchange }: { exchange: ExchangeDetail }) {
  const { t } = useTranslation()
  const title = useId()

  if (exchange.opportunities.length === 0) return null

  return (
    <section className="space-y-2">
      <h3 id={title} className="font-semibold text-sm">
        {t('exchanges.detail.opportunities')}
      </h3>
      <ul aria-labelledby={title} className="space-y-1">
        {exchange.opportunities.map((opportunity) => (
          <OpportunityChoice key={opportunity.id} opportunity={opportunity} />
        ))}
      </ul>
    </section>
  )
}

function OpportunityChoice({ opportunity }: { opportunity: ExchangeOpportunity }) {
  const { t } = useTranslation()
  const id = useId()
  const link = useLinkExchange()
  const unlink = useUnlinkExchange()
  const change = opportunity.linked ? unlink : link
  const gesture = opportunity.linked ? opportunity._links.unlink : opportunity._links.link

  return (
    <li className="flex items-center gap-2 text-sm">
      <Checkbox
        id={id}
        checked={opportunity.linked}
        disabled={gesture === undefined || change.isPending}
        onCheckedChange={() => change.mutate({ link: gesture })}
      />
      <label htmlFor={id}>{opportunity.name}</label>
      {opportunity.outcome && (
        <span className="text-muted-foreground text-xs">{t(`pipeline.${opportunity.outcome}`)}</span>
      )}
    </li>
  )
}
