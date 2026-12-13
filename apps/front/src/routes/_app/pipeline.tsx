import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { Columns3 } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { PipelineBoard } from '@/features/opportunities/components/pipeline-board'
import { type Pipeline, pipelineQuery } from '@/features/opportunities/queries'
import { EmptyState } from '@/shared/ui/feedback/empty-state'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

/** My open opportunities, in a column per stage. */
export const Route = createFileRoute('/_app/pipeline')({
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

  return (
    <div className="space-y-6">
      <PageHeader title={t('pipeline.title')} description={t('pipeline.subtitle')} />
      {holdsAny(pipeline) ? (
        <PipelineBoard pipeline={pipeline} />
      ) : (
        <EmptyState
          icon={Columns3}
          title={t('pipeline.empty.title')}
          description={t('pipeline.empty.description')}
        />
      )}
    </div>
  )
}
