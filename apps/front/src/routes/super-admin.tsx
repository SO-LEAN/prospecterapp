import { createFileRoute, notFound, Outlet, redirect } from '@tanstack/react-router'
import { SignOutButton } from '@/app/layout/sign-out'
import { SuperAdministratorShell } from '@/app/layout/super-administrator-shell'
import { accountQuery } from '@/features/account/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { session } from '@/shared/auth/session'
import { PageError } from '@/shared/ui/feedback/page-error'

/**
 * The super administrator's mode (ADR 0262), outside Prospecter's shell. Anonymous visitors sign in, then come back.
 * Only a member whose account leads to the sign-ups reaches it. Any other member finds no page there, and the mode reads
 * nothing more. The menu offers the members whose place they take and the school holidays when my account does.
 */
export const Route = createFileRoute('/super-admin')({
  beforeLoad: async ({ location }) => {
    if (!(await session.accessToken())) {
      throw redirect({ to: '/auth/sign-in', search: { returnTo: location.href } })
    }
  },
  loader: async ({ context: { queryClient } }) => {
    const account = await ensureSharedQueryData(queryClient, accountQuery())
    if (!account._links.signUps) {
      throw notFound()
    }
    return {
      offersMembers: account._links.members !== undefined,
      offersSchoolHolidays: account._links.synchronizeSchoolHolidays !== undefined,
    }
  },
  component: SuperAdministratorMode,
  errorComponent: ({ error }) => (
    <PageError error={error}>
      <SignOutButton />
    </PageError>
  ),
})

function SuperAdministratorMode() {
  const { offersMembers, offersSchoolHolidays } = Route.useLoaderData()

  return (
    <SuperAdministratorShell offersMembers={offersMembers} offersSchoolHolidays={offersSchoolHolidays}>
      <Outlet />
    </SuperAdministratorShell>
  )
}
