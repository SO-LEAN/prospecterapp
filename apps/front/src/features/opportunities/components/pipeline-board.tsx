import { type DragEvent, type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { formatEuros } from '@/shared/lib/format'
import { Button } from '@/shared/ui/button'
import { useLoseOpportunity, useMoveOpportunity, useWinOpportunity } from '../mutations'
import type { Pipeline, PipelineOpportunity, PipelineStage, Stage } from '../queries'
import { type LossValues, toLossInput } from '../schema'
import { useWholeStage } from '../use-whole-stage'
import { LossDialog } from './loss-dialog'
import { OpportunityCard } from './opportunity-card'

type Props = {
  pipeline: Pipeline
  onOpen: (id: string) => void
}

type Dragged = { opportunity: PipelineOpportunity; from: Stage }

type Destination = Stage | 'won' | 'lost'

type Gesture = Dragged & { to: Destination }

/**
 * The columns scroll sideways while the closing zones stay in sight beside them, so a card of any stage reaches
 * them.
 */
export function PipelineBoard({ pipeline, onOpen }: Props) {
  const { t } = useTranslation()
  const moveOpportunity = useMoveOpportunity()
  const winOpportunity = useWinOpportunity()
  const loseOpportunity = useLoseOpportunity()
  const [dragged, setDragged] = useState<Dragged | null>(null)
  const [gesture, setGesture] = useState<Gesture | null>(null)
  const over = () => setGesture(null)

  const move = (card: Dragged | null, to: Stage | undefined) => {
    if (!card?.opportunity._links.move || !to || card.from === to) return
    setGesture({ ...card, to })
    moveOpportunity.mutate({ link: card.opportunity._links.move, body: { stage: to } }, { onSettled: over })
  }
  const win = (card: Dragged | null) => {
    if (!card) return
    setGesture({ ...card, to: 'won' })
    winOpportunity.mutate(
      { link: card.opportunity._links.win },
      {
        onSuccess: () => toast.success(t('pipeline.wonToast', { name: card.opportunity.name })),
        onSettled: over,
      },
    )
  }
  const askWhyLost = (card: Dragged | null) => {
    if (card) setGesture({ ...card, to: 'lost' })
  }
  const lose = (values: LossValues) => {
    if (!gesture) return
    const { opportunity } = gesture
    loseOpportunity.mutate(
      { link: opportunity._links.lose, body: toLossInput(values) },
      {
        onSuccess: () => toast.success(t('pipeline.lostToast', { name: opportunity.name })),
        onSettled: over,
      },
    )
  }
  const besides = (stage: Stage, step: -1 | 1) =>
    pipeline.stages[pipeline.stages.findIndex((shown) => shown.stage === stage) + step]?.stage

  return (
    <div className="flex gap-3">
      <div className="flex min-w-0 flex-1 gap-3 overflow-x-auto pb-2">
        {pipeline.stages.map((stage) => (
          <StageColumn
            key={stage.stage}
            stage={stage}
            place={(opportunities) => placed(stage.stage, opportunities, gesture)}
            accepts={dragged?.opportunity._links.move !== undefined}
            onDrop={() => move(dragged, stage.stage)}
          >
            {(opportunity) => (
              <OpportunityCard
                opportunity={opportunity}
                onDragStart={() => setDragged({ opportunity, from: stage.stage })}
                onDragEnd={() => setDragged(null)}
                onOpen={() => onOpen(opportunity.id)}
                onStep={(step) => move({ opportunity, from: stage.stage }, besides(stage.stage, step))}
              />
            )}
          </StageColumn>
        ))}
      </div>
      <div className="flex w-44 shrink-0 flex-col gap-3 pb-2">
        <ClosingZone
          label={t('pipeline.won')}
          hint={t('pipeline.dropToWin')}
          accepts={dragged?.opportunity._links.win !== undefined}
          onDrop={() => win(dragged)}
        />
        <ClosingZone
          label={t('pipeline.lost')}
          hint={t('pipeline.dropToLose')}
          accepts={dragged?.opportunity._links.lose !== undefined}
          onDrop={() => askWhyLost(dragged)}
        />
      </div>
      <LossDialog
        name={gesture?.to === 'lost' && !loseOpportunity.isPending ? gesture.opportunity.name : null}
        onLose={lose}
        onCancel={over}
      />
    </div>
  )
}

function placed(
  stage: Stage,
  opportunities: PipelineOpportunity[],
  gesture: Gesture | null,
): PipelineOpportunity[] {
  if (!gesture) return opportunities
  const others = opportunities.filter(({ id }) => id !== gesture.opportunity.id)
  return gesture.to === stage ? [gesture.opportunity, ...others] : others
}

type ZoneProps = { label: string; hint: string; accepts: boolean; onDrop: () => void }

function ClosingZone({ label, hint, accepts, onDrop }: ZoneProps) {
  return (
    <section
      aria-label={label}
      onDragOver={allowingTheDrop(accepts)}
      onDrop={(event) => {
        event.preventDefault()
        onDrop()
      }}
      className="flex flex-1 flex-col gap-1 rounded-2xl border border-dashed p-3"
    >
      <h2 className="font-semibold text-sm">{label}</h2>
      <p className="text-muted-foreground text-xs">{hint}</p>
    </section>
  )
}

const allowingTheDrop = (accepts: boolean) => (event: DragEvent) => {
  if (accepts) event.preventDefault()
}

type ColumnProps = {
  stage: PipelineStage
  place: (opportunities: PipelineOpportunity[]) => PipelineOpportunity[]
  accepts: boolean
  onDrop: () => void
  children: (opportunity: PipelineOpportunity) => ReactNode
}

function StageColumn({ stage, place, accepts, onDrop, children }: ColumnProps) {
  const { t } = useTranslation()
  const label = t(`pipeline.stages.${stage.stage}`)
  const { opportunities, more } = useWholeStage(stage)

  return (
    <section
      aria-label={t('pipeline.stage', { stage: label })}
      onDragOver={allowingTheDrop(accepts)}
      onDrop={(event) => {
        event.preventDefault()
        onDrop()
      }}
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
        {place(opportunities).map((opportunity) => (
          <li key={opportunity.id}>{children(opportunity)}</li>
        ))}
      </ul>
      {more && (
        <Button type="button" variant="ghost" size="sm" onClick={more}>
          {t('pipeline.more')}
        </Button>
      )}
    </section>
  )
}
