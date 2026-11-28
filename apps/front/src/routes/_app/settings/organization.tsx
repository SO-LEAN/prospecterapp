import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import {
  MyOrganizationAddressSection,
  MyOrganizationIdentitySection,
  MyOrganizationLogoSection,
} from '@/features/account/components/account-sections'
import { accountQuery } from '@/features/account/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/settings/organization')({
  loader: ({ context }) => ensureSharedQueryData(context.queryClient, accountQuery()),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: MyOrganization,
})

function MyOrganization() {
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="space-y-6">
      <MyOrganizationIdentitySection account={account} />
      <MyOrganizationAddressSection account={account} />
      <MyOrganizationLogoSection account={account} />
    </div>
  )
}
