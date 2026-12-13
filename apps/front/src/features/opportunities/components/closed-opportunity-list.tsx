import { useTranslation } from 'react-i18next'
import { formatDay, formatEuros } from '@/shared/lib/format'
import { Button } from '@/shared/ui/button'
import {
  type HistoryFilters,
  type Opportunity,
  type OpportunityHistory,
  partyName,
  personName,
} from '../queries'
import { useWholeHistory } from '../use-whole-history'

type Props = {
  history: OpportunityHistory
  filters: HistoryFilters
  onOpen: (id: string) => void
}

/** The closed opportunities, the last closed first, and the button that shows the next ones while there are more. */
export function ClosedOpportunityList({ history, filters, onOpen }: Props) {
  const { t } = useTranslation()
  const { opportunities, more } = useWholeHistory(history, filters)

  return (
    <div className="space-y-3">
      <ul aria-label={t('pipeline.history.list')} className="space-y-2">
        {opportunities.map((opportunity) => (
          <li key={opportunity.id}>
            <ClosedOpportunity opportunity={opportunity} onOpen={() => onOpen(opportunity.id)} />
          </li>
        ))}
      </ul>
      {more && (
        <Button type="button" variant="ghost" size="sm" onClick={more}>
          {t('pipeline.more')}
        </Button>
      )}
    </div>
  )
}

/** What a closed opportunity was, with whom, at what rate, and how and when it ended. */
function ClosedOpportunity({ opportunity, onOpen }: { opportunity: Opportunity; onOpen: () => void }) {
  const { t } = useTranslation()

  return (
    <button
      type="button"
      onClick={onOpen}
      className="grid w-full gap-1 rounded-xl border bg-card p-3 text-left text-sm shadow-xs sm:grid-cols-[2fr_1fr_1fr]"
    >
      <span className="flex min-w-0 flex-col">
        <span className="truncate font-display font-semibold">{opportunity.name}</span>
        <span className="truncate text-muted-foreground">{partyName(opportunity.organization, t)}</span>
      </span>
      <span className="flex min-w-0 flex-col">
        {opportunity.interlocutor && <span className="truncate">{personName(opportunity.interlocutor)}</span>}
        {typeof opportunity.dailyRate === 'number' && (
          <span className="text-muted-foreground tabular-nums">
            {t('pipeline.dailyRate', { amount: formatEuros(opportunity.dailyRate) })}
          </span>
        )}
      </span>
      <Closing opportunity={opportunity} />
    </button>
  )
}

/** « Gagnée le sam. 10 oct. », or « Perdue le mar. 3 nov. » and why. */
function Closing({ opportunity }: { opportunity: Opportunity }) {
  const { t } = useTranslation()
  if (!opportunity.outcome || !opportunity.closedAt) return null
  const day = formatDay(new Date(opportunity.closedAt))

  return (
    <span className="flex flex-col sm:items-end">
      <span className={opportunity.outcome === 'won' ? 'font-medium text-success' : 'font-medium'}>
        {t(`pipeline.history.closedOn.${opportunity.outcome}`, { day })}
      </span>
      {opportunity.lossReason && (
        <span className="text-muted-foreground">{t(`lossReasons.${opportunity.lossReason}`)}</span>
      )}
    </span>
  )
}
