import { useQueries } from '@tanstack/react-query'
import { useState } from 'react'
import { nextSliceOf } from '@/shared/api/slices'
import { type PipelineOpportunity, type PipelineStage, pipelineQuery } from './queries'

/**
 * A stage's opportunities: its first slice, then each slice the member asked for after it, read from the pipeline
 * continued after the last one shown (ADR 0049). `more` asks for the next slice while the stage holds more.
 */
export function useWholeStage(stage: PipelineStage): {
  opportunities: PipelineOpportunity[]
  more?: () => void
} {
  const [cursors, setCursors] = useState<string[]>([])
  const slices = useQueries({ queries: cursors.map((cursor) => pipelineQuery(cursor)) })
  const rest = slices.map(({ data }) => data?.stages.find((shown) => shown.stage === stage.stage))
  const last = cursors.length === 0 ? stage : rest.at(-1)
  const next = last && nextSliceOf(last._links)

  return {
    opportunities: [...stage.opportunities, ...rest.flatMap((slice) => slice?.opportunities ?? [])],
    more: next === undefined ? undefined : () => setCursors([...cursors, next]),
  }
}
