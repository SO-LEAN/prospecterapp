import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, Link } from '@tanstack/react-router'
import { zodValidator } from '@tanstack/zod-adapter'
import { Columns3, History } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { OpportunitySheet } from '@/features/opportunities/components/opportunity-sheet'
import { PipelineBoard } from '@/features/opportunities/components/pipeline-board'
import { type Pipeline, pipelineQuery } from '@/features/opportunities/queries'
import { Button } from '@/shared/ui/button'
import { EmptyState } from '@/shared/ui/feedback/empty-state'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

const searchSchema = z.object({
  opportunity: z.uuid().optional().catch(undefined),
})

/** My open opportunities, in a column per stage. The URL holds the opportunity opened beside them. */
export const Route = createFileRoute('/_app/pipeline')({
  validateSearch: zodValidator(searchSchema),
  loader: ({ context }) => context.queryClient.ensureQueryData(pipelineQuery()),
  pendingComponent: () => <PageSkeleton rows={4} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: PipelinePage,
})

/** Whether any stage holds an open opportunity, by the counts the API gives. */
const holdsAny = (pipeline: Pipeline) => pipeline.stages.some((stage) => stage.count > 0)

function PipelinePage() {
  const { t } = useTranslation()
  const { data: pipeline } = useSuspenseQuery(pipelineQuery())
  const { opportunity } = Route.useSearch()
  const navigate = Route.useNavigate()

  return (
    <div className="space-y-6">
      <PageHeader
        title={t('pipeline.title')}
        description={t('pipeline.subtitle')}
        actions={
          <Button asChild variant="outline" size="sm">
            <Link to="/pipeline/history">
              <History aria-hidden />
              {t('nav.opportunityHistory')}
            </Link>
          </Button>
        }
      />
      {holdsAny(pipeline) ? (
        <PipelineBoard
          pipeline={pipeline}
          onOpen={(id) => navigate({ search: { opportunity: id }, resetScroll: false })}
        />
      ) : (
        <EmptyState
          icon={Columns3}
          title={t('pipeline.empty.title')}
          description={t('pipeline.empty.description')}
        />
      )}
      <OpportunitySheet
        id={opportunity}
        onClose={() => navigate({ search: { opportunity: undefined }, resetScroll: false })}
      />
    </div>
  )
}
