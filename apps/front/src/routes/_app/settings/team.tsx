import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { TwoFactorRequirementSection } from '@/features/account/components/two-factor-requirement-section'
import { accountQuery } from '@/features/account/queries'
import { TeamSection } from '@/features/team/components/team-section'
import { myTeamQuery } from '@/features/team/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/settings/team')({
  loader: ({ context }) => ensureSharedQueryData(context.queryClient, myTeamQuery()),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: MyTeam,
})

function MyTeam() {
  const { data: team } = useSuspenseQuery(myTeamQuery())
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="space-y-6">
      <TeamSection team={team} />
      <TwoFactorRequirementSection account={account} />
    </div>
  )
}
