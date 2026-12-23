import { useQueries } from '@tanstack/react-query'
import { useState } from 'react'
import { nextSliceOf } from '@/shared/api/slices'
import {
  type HistoryFilters,
  type Opportunity,
  type OpportunityHistory,
  opportunityHistoryQuery,
} from './queries'

export function useWholeHistory(
  first: OpportunityHistory,
  filters: HistoryFilters,
): { opportunities: Opportunity[]; more?: () => void } {
  const [cursors, setCursors] = useState<{ of: HistoryFilters; after: string[] }>({ of: filters, after: [] })
  const after = cursors.of === filters ? cursors.after : []
  const slices = useQueries({ queries: after.map((cursor) => opportunityHistoryQuery(filters, cursor)) })
  const last = after.length === 0 ? first : slices.at(-1)?.data
  const next = last && nextSliceOf(last._links)

  return {
    opportunities: [...first.items, ...slices.flatMap(({ data }) => data?.items ?? [])],
    more: next === undefined ? undefined : () => setCursors({ of: filters, after: [...after, next] }),
  }
}
