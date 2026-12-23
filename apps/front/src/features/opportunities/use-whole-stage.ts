import { useQueries } from '@tanstack/react-query'
import { useState } from 'react'
import { nextSliceOf } from '@/shared/api/slices'
import { type PipelineOpportunity, type PipelineStage, pipelineQuery } from './queries'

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
