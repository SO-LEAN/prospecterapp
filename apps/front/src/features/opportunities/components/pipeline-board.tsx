import { type DragEvent, type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { formatEuros } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { useMoveOpportunity } from '../mutations'
import type { Pipeline, PipelineOpportunity, PipelineStage, Stage } from '../queries'
import { OpportunityCard } from './opportunity-card'

type Props = { pipeline: Pipeline }

/** The card being dragged, and the stage it leaves. */
type Dragged = { opportunity: PipelineOpportunity; from: Stage }

/** A card dropped on a stage, shown there while the API moves it. */
type Moving = Dragged & { to: Stage }

/**
 * A column per stage, in the pipeline's order, then the zones that close an opportunity. A card dragged to another
 * stage moves its opportunity there, through its `move` link.
 */
export function PipelineBoard({ pipeline }: Props) {
  const { t } = useTranslation()
  const moveOpportunity = useMoveOpportunity()
  const [dragged, setDragged] = useState<Dragged | null>(null)
  const [moving, setMoving] = useState<Moving | null>(null)

  const move = (card: Dragged | null, to: Stage | undefined) => {
    if (!card || !to || card.from === to) return
    const gesture = { ...card, to }
    setMoving(gesture)
    moveOpportunity.mutate(
      { link: gesture.opportunity._links.move, body: { stage: to } },
      { onSettled: () => setMoving(null) },
    )
  }
  /** The stage before or after the one given, by the arrow pressed: none past the first and the last. */
  const besides = (stage: Stage, step: -1 | 1) =>
    pipeline.stages[pipeline.stages.findIndex((shown) => shown.stage === stage) + step]?.stage

  return (
    <div className="flex gap-3 overflow-x-auto pb-2">
      {pipeline.stages.map((stage) => (
        <StageColumn
          key={stage.stage}
          stage={stage}
          shown={shownIn(stage, moving)}
          accepts={dragged?.opportunity._links.move !== undefined}
          onDrop={() => move(dragged, stage.stage)}
        >
          {(opportunity) => (
            <OpportunityCard
              opportunity={opportunity}
              onDragStart={() => setDragged({ opportunity, from: stage.stage })}
              onDragEnd={() => setDragged(null)}
              onStep={(step) => move({ opportunity, from: stage.stage }, besides(stage.stage, step))}
            />
          )}
        </StageColumn>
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

/** A stage's cards, with the card being moved taken from the stage it leaves and put first in the one it enters. */
function shownIn(stage: PipelineStage, moving: Moving | null): PipelineOpportunity[] {
  if (!moving) return stage.opportunities
  const others = stage.opportunities.filter(({ id }) => id !== moving.opportunity.id)
  return moving.to === stage.stage ? [moving.opportunity, ...others] : others
}

/** Lets a drop happen on the element while it accepts the card dragged. */
const allowingTheDrop = (accepts: boolean) => (event: DragEvent) => {
  if (accepts) event.preventDefault()
}

type ColumnProps = {
  stage: PipelineStage
  shown: PipelineOpportunity[]
  accepts: boolean
  onDrop: () => void
  children: (opportunity: PipelineOpportunity) => ReactNode
}

/** A stage's column: its name, its count and its estimated amount as the API gives them, then its cards. */
function StageColumn({ stage, shown, accepts, onDrop, children }: ColumnProps) {
  const { t } = useTranslation()
  const label = t(`pipeline.stages.${stage.stage}`)

  return (
    <section
      aria-label={t('pipeline.stage', { stage: label })}
      onDragOver={allowingTheDrop(accepts)}
      onDrop={(event) => {
        event.preventDefault()
        onDrop()
      }}
      className={cn('flex w-64 shrink-0 flex-col gap-2 rounded-2xl bg-muted/60 p-2')}
    >
      <h2 className="flex items-baseline gap-2 px-1 font-semibold text-sm">
        <span className="flex-1">{label}</span>
        <span className="text-muted-foreground tabular-nums">{stage.count}</span>
        <span className="text-muted-foreground text-xs tabular-nums">
          {formatEuros(stage.estimatedAmount)}
        </span>
      </h2>
      <ul className="flex flex-col gap-2">
        {shown.map((opportunity) => (
          <li key={opportunity.id}>{children(opportunity)}</li>
        ))}
      </ul>
    </section>
  )
}
