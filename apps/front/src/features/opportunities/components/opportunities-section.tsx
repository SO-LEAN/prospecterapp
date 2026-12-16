import { type ReactNode, useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { formatEuros } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { type ListedOpportunity, type Opportunity, partyName } from '../queries'
import { OpportunityTimeline } from './opportunity-sheet'

type Props = {
  opportunities: ListedOpportunity[]
  /** The gesture that opens another opportunity, when the card offers it. */
  action?: ReactNode
}

/**
 * An organization's or a contact's opportunities, open and closed, in the order the API gives them: each one's stage
 * or outcome, its daily rate and its timeline at a glance. Each one unfolds on its whole timeline.
 */
export function OpportunitiesSection({ opportunities, action }: Props) {
  const { t } = useTranslation()
  const title = useId()

  return (
    <Card role="region" aria-labelledby={title}>
      <CardHeader>
        <CardTitle id={title}>{t('opportunities.title')}</CardTitle>
        {action && <CardAction>{action}</CardAction>}
      </CardHeader>
      <CardContent>
        {opportunities.length === 0 ? (
          <p className="text-muted-foreground">{t('opportunities.none')}</p>
        ) : (
          <ul aria-label={t('opportunities.title')} className="divide-y">
            {opportunities.map((listed) => (
              <OpportunityItem key={listed.opportunity.id} listed={listed} />
            ))}
          </ul>
        )}
      </CardContent>
    </Card>
  )
}

function OpportunityItem({ listed: { opportunity, via } }: { listed: ListedOpportunity }) {
  const { t } = useTranslation()
  const [unfolded, setUnfolded] = useState(false)

  return (
    <li className="space-y-1 py-2 first:pt-0 last:pb-0">
      <button
        type="button"
        aria-expanded={unfolded}
        onClick={() => setUnfolded(!unfolded)}
        className="text-left font-semibold underline-offset-4 hover:underline"
      >
        {opportunity.name}
      </button>
      <p className="flex flex-wrap gap-x-2 text-muted-foreground text-xs">
        <span>
          {opportunity.outcome
            ? t(`pipeline.${opportunity.outcome}`)
            : t(`pipeline.stages.${opportunity.stage}`)}
        </span>
        {typeof opportunity.dailyRate === 'number' && (
          <span className="tabular-nums">
            {t('pipeline.dailyRate', { amount: formatEuros(opportunity.dailyRate) })}
          </span>
        )}
        {via && <span>{t('opportunities.via', { name: partyName(via, t) })}</span>}
      </p>
      <TimelineAtAGlance opportunity={opportunity} />
      {unfolded && <OpportunityTimeline opportunity={opportunity} />}
    </li>
  )
}

const OUTCOME_MARKS = { won: 'bg-success', lost: 'bg-destructive' } as const

/** A mark for each stage the opportunity entered, then one for its outcome once closed, named for screen readers. */
function TimelineAtAGlance({ opportunity }: { opportunity: Opportunity }) {
  const { t } = useTranslation()
  const steps = [
    ...opportunity.timeline.map((entry) => t(`pipeline.stages.${entry.stage}`)),
    ...(opportunity.outcome ? [t(`pipeline.${opportunity.outcome}`)] : []),
  ]

  return (
    <span
      role="img"
      aria-label={t('opportunities.timelineAtAGlance', { steps: steps.join(', ') })}
      className="flex gap-1"
    >
      {opportunity.timeline.map((entry) => (
        <span key={entry.enteredAt} className="h-1.5 w-6 rounded-full bg-primary" />
      ))}
      {opportunity.outcome && (
        <span className={cn('h-1.5 w-6 rounded-full', OUTCOME_MARKS[opportunity.outcome])} />
      )}
    </span>
  )
}
