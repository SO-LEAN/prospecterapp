import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { zodValidator } from '@tanstack/zod-adapter'
import { History } from 'lucide-react'
import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { ClosedOpportunityList } from '@/features/opportunities/components/closed-opportunity-list'
import { HistoryFilters as Filters } from '@/features/opportunities/components/history-filters'
import { OpportunitySheet } from '@/features/opportunities/components/opportunity-sheet'
import { type HistoryFilters, opportunityHistoryQuery } from '@/features/opportunities/queries'
import { Button } from '@/shared/ui/button'
import { EmptyState } from '@/shared/ui/feedback/empty-state'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

const DAY = /^\d{4}-\d{2}-\d{2}$/

const searchSchema = z.object({
  outcome: z.enum(['won', 'lost']).optional().catch(undefined),
  from: z.string().regex(DAY).optional().catch(undefined),
  to: z.string().regex(DAY).optional().catch(undefined),
  opportunity: z.uuid().optional().catch(undefined),
})

/** My closed opportunities, the last closed first. The URL holds the filters and the opportunity opened beside them. */
export const Route = createFileRoute('/_app/pipeline_/history')({
  validateSearch: zodValidator(searchSchema),
  loaderDeps: ({ search: { outcome, from, to } }) => ({ outcome, from, to }),
  loader: ({ context, deps }) => context.queryClient.ensureQueryData(opportunityHistoryQuery(deps)),
  pendingComponent: () => <PageSkeleton rows={4} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: OpportunityHistoryPage,
})

function OpportunityHistoryPage() {
  const { t } = useTranslation()
  const { outcome, from, to, opportunity } = Route.useSearch()
  const filters: HistoryFilters = useMemo(() => ({ outcome, from, to }), [outcome, from, to])
  const { data: history } = useSuspenseQuery(opportunityHistoryQuery(filters))
  const navigate = Route.useNavigate()

  return (
    <div className="space-y-6">
      <PageHeader title={t('pipeline.history.title')} description={t('pipeline.history.subtitle')} />
      <Filters filters={filters} onChange={(changed) => navigate({ search: changed, resetScroll: false })} />
      {history.items.length > 0 ? (
        <ClosedOpportunityList
          history={history}
          filters={filters}
          onOpen={(id) =>
            navigate({ search: (search) => ({ ...search, opportunity: id }), resetScroll: false })
          }
        />
      ) : filters.outcome || filters.from || filters.to ? (
        <EmptyState
          icon={History}
          title={t('pipeline.history.noneMatches')}
          action={
            <Button type="button" variant="outline" onClick={() => navigate({ search: {} })}>
              {t('pipeline.history.seeAll')}
            </Button>
          }
        />
      ) : (
        <EmptyState
          icon={History}
          title={t('pipeline.history.empty.title')}
          description={t('pipeline.history.empty.description')}
        />
      )}
      <OpportunitySheet
        id={opportunity}
        onClose={() =>
          navigate({ search: (search) => ({ ...search, opportunity: undefined }), resetScroll: false })
        }
      />
    </div>
  )
}
