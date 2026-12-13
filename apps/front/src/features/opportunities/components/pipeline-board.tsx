import { useTranslation } from 'react-i18next'
import { formatEuros } from '@/shared/lib/format'
import type { Pipeline, PipelineStage } from '../queries'
import { OpportunityCard } from './opportunity-card'

type Props = { pipeline: Pipeline }

/** A column per stage, in the pipeline's order, then the zones that close an opportunity. */
export function PipelineBoard({ pipeline }: Props) {
  const { t } = useTranslation()

  return (
    <div className="flex gap-3 overflow-x-auto pb-2">
      {pipeline.stages.map((stage) => (
        <StageColumn key={stage.stage} stage={stage} />
      ))}
      <div className="flex w-44 shrink-0 flex-col gap-3">
        <section aria-label={t('pipeline.won')} className="flex-1 rounded-2xl border border-dashed p-3">
          <h2 className="font-semibold text-sm">{t('pipeline.won')}</h2>
        </section>
        <section aria-label={t('pipeline.lost')} className="flex-1 rounded-2xl border border-dashed p-3">
          <h2 className="font-semibold text-sm">{t('pipeline.lost')}</h2>
        </section>
      </div>
    </div>
  )
}

/** A stage's column: its name, its count and its estimated amount as the API gives them. */
function StageColumn({ stage }: { stage: PipelineStage }) {
  const { t } = useTranslation()
  const label = t(`pipeline.stages.${stage.stage}`)

  return (
    <section
      aria-label={t('pipeline.stage', { stage: label })}
      className="flex w-64 shrink-0 flex-col gap-2 rounded-2xl bg-muted/60 p-2"
    >
      <h2 className="flex items-baseline gap-2 px-1 font-semibold text-sm">
        <span className="flex-1">{label}</span>
        <span className="text-muted-foreground tabular-nums">{stage.count}</span>
        <span className="text-muted-foreground text-xs tabular-nums">
          {formatEuros(stage.estimatedAmount)}
        </span>
      </h2>
      <ul className="flex flex-col gap-2">
        {stage.opportunities.map((opportunity) => (
          <li key={opportunity.id}>
            <OpportunityCard opportunity={opportunity} />
          </li>
        ))}
      </ul>
    </section>
  )
}
