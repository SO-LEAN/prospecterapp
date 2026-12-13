import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { PipelineBoard } from '@/features/opportunities/components/pipeline-board'
import { pipelineQuery } from '@/features/opportunities/queries'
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

function PipelinePage() {
  const { t } = useTranslation()
  const { data: pipeline } = useSuspenseQuery(pipelineQuery())

  return (
    <div className="space-y-6">
      <PageHeader title={t('pipeline.title')} description={t('pipeline.subtitle')} />
      <PipelineBoard pipeline={pipeline} />
    </div>
  )
}
