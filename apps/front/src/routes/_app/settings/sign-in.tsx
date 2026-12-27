import { createFileRoute } from '@tanstack/react-router'
import { EmailSection, PasswordSection } from '@/features/account/components/account-sections'
import { AuthenticatorAppSection } from '@/features/account/components/authenticator-app-section'
import { authenticatorAppQuery, signInQuery } from '@/features/account/queries'
import { useImpersonation } from '@/shared/auth/impersonation'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

/**
 * When the super administrator acts as a member, the user pool would answer for the super administrator. So the
 * member's sign-in says whether the member's app is on.
 */
const inMyOwnPlace = () => useImpersonation.getState().member === null

export const Route = createFileRoute('/_app/settings/sign-in')({
  loader: ({ context }) =>
    Promise.all([
      context.queryClient.ensureQueryData(signInQuery()),
      ...(inMyOwnPlace() ? [context.queryClient.ensureQueryData(authenticatorAppQuery())] : []),
    ]),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: HowISignIn,
})

function HowISignIn() {
  return (
    <div className="space-y-6">
      <EmailSection />
      <PasswordSection />
      <AuthenticatorAppSection />
    </div>
  )
}
