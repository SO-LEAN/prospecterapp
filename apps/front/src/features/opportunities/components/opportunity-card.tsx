import { useTranslation } from 'react-i18next'
import { formatEuros } from '@/shared/lib/format'
import { type PipelineOpportunity, partyName, personName } from '../queries'

type Props = { opportunity: PipelineOpportunity }

/** An open opportunity in its stage's column: what it is, with whom, at what rate, and for how long it has waited there. */
export function OpportunityCard({ opportunity }: Props) {
  const { t } = useTranslation()

  return (
    <div className="flex flex-col gap-1 rounded-xl border bg-card p-3 text-left text-sm shadow-xs">
      <p className="font-display font-semibold">{opportunity.name}</p>
      <p className="text-muted-foreground">{partyName(opportunity.organization, t)}</p>
      {opportunity.interlocutor && <p>{personName(opportunity.interlocutor)}</p>}
      <p className="flex justify-between gap-2 text-muted-foreground text-xs tabular-nums">
        {typeof opportunity.dailyRate === 'number' && (
          <span>{t('pipeline.dailyRate', { amount: formatEuros(opportunity.dailyRate) })}</span>
        )}
        <span>{t('pipeline.daysInStage', { count: opportunity.daysInStage })}</span>
      </p>
    </div>
  )
}
