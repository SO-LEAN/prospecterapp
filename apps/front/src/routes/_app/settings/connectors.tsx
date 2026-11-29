import { createFileRoute } from '@tanstack/react-router'
import { checkMyConnections } from '@/features/connectors/check-my-connections'
import { ConnectorsSection } from '@/features/connectors/components/connectors-section'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

/**
 * The connectors are checked with their providers each time their section opens, while they carry `check`. A preload
 * (a hovered link) never checks them, because a check calls the provider.
 */
export const Route = createFileRoute('/_app/settings/connectors')({
  loader: async ({ context: { queryClient }, preload }) => ({
    connectionsCheck: preload ? undefined : await checkMyConnections(queryClient),
  }),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: MyConnectors,
})

function MyConnectors() {
  const { connectionsCheck } = Route.useLoaderData()

  return <ConnectorsSection googleUnreachable={connectionsCheck === 'googleUnreachable'} />
}
