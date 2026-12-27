import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { PlatformsSection } from '@/features/platforms/components/platforms-section'
import { myPlatformsQuery } from '@/features/platforms/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/settings/platforms')({
  loader: ({ context }) => ensureSharedQueryData(context.queryClient, myPlatformsQuery()),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: MyPlatforms,
})

function MyPlatforms() {
  const { data: platforms } = useSuspenseQuery(myPlatformsQuery())

  return <PlatformsSection platforms={platforms} />
}
