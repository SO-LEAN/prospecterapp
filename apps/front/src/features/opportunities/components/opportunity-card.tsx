import { useTranslation } from 'react-i18next'
import { formatEuros } from '@/shared/lib/format'
import { type PipelineOpportunity, partyName, personName } from '../queries'

type Props = {
  opportunity: PipelineOpportunity
  onDragStart: () => void
  onDragEnd: () => void
  /** The arrows move the card to the stage before or after its own, as a drag would. */
  onStep: (step: -1 | 1) => void
  onOpen: () => void
}

const STEPS: Record<string, -1 | 1> = { ArrowLeft: -1, ArrowRight: 1 }

/**
 * An open opportunity in its stage's column: what it is, with whom, at what rate, for how long it has waited there, and
 * for how long it sleeps, when it does.
 */
export function OpportunityCard({ opportunity, onDragStart, onDragEnd, onStep, onOpen }: Props) {
  const { t } = useTranslation()

  return (
    <button
      type="button"
      draggable
      onClick={onOpen}
      onDragStart={onDragStart}
      onDragEnd={onDragEnd}
      aria-keyshortcuts="ArrowLeft ArrowRight"
      onKeyDown={(event) => {
        const step = STEPS[event.key]
        if (step === undefined) return
        event.preventDefault()
        onStep(step)
      }}
      className="flex w-full cursor-grab flex-col gap-1 rounded-xl border bg-card p-3 text-left text-sm shadow-xs active:cursor-grabbing"
    >
      <span className="font-display font-semibold">{opportunity.name}</span>
      <span className="text-muted-foreground">{partyName(opportunity.organization, t)}</span>
      {opportunity.interlocutor && <span>{personName(opportunity.interlocutor)}</span>}
      <span className="flex w-full justify-between gap-2 text-muted-foreground text-xs tabular-nums">
        {typeof opportunity.dailyRate === 'number' && (
          <span>{t('pipeline.dailyRate', { amount: formatEuros(opportunity.dailyRate) })}</span>
        )}
        <span>{t('pipeline.daysInStage', { count: opportunity.daysInStage })}</span>
      </span>
      {opportunity.daysAsleep !== null && (
        <span className="font-medium text-destructive text-xs">
          {t('sleepingOpportunities.asleep', { count: opportunity.daysAsleep })}
        </span>
      )}
    </button>
  )
}
