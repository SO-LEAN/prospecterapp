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
  /** Opens a card's opportunity. */
  onOpen: (id: string) => void
}

/** The card being dragged, and the stage it leaves. */
type Dragged = { opportunity: PipelineOpportunity; from: Stage }

/** Where a card goes: another stage, or off the board once its opportunity is won or lost. */
type Destination = Stage | 'won' | 'lost'

/** A card dropped somewhere, shown there while the API follows it. */
type Gesture = Dragged & { to: Destination }

/**
 * A column per stage, in the pipeline's order, then the zones that close an opportunity. A card dragged to another
 * stage moves its opportunity there, through its `move` link. A card dropped on « Gagnée » wins it, through its `win`
 * link. The columns scroll sideways while the closing zones stay in sight beside them, so a card of any stage reaches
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
  /** The card leaves its stage while the member says why it is lost. Cancelling puts it back, and sends nothing. */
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
  /** The stage before or after the one given, by the arrow pressed: none past the first and the last. */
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

/** A stage's cards, with the card of a gesture taken from the stage it leaves and put first in the one it enters. */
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

/** A zone a card is dropped on to close its opportunity. */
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

/** Lets a drop happen on the element while it accepts the card dragged. */
const allowingTheDrop = (accepts: boolean) => (event: DragEvent) => {
  if (accepts) event.preventDefault()
}

type ColumnProps = {
  stage: PipelineStage
  /** Places the card of a gesture among the stage's cards. */
  place: (opportunities: PipelineOpportunity[]) => PipelineOpportunity[]
  accepts: boolean
  onDrop: () => void
  children: (opportunity: PipelineOpportunity) => ReactNode
}

/**
 * A stage's column: its name, its count and its estimated amount as the API gives them, then its cards, and the button
 * that shows the next ones while the stage holds more.
 */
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
