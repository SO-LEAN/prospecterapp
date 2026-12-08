import { createFileRoute } from '@tanstack/react-router'
import { LoginEmailSection, PasswordSection } from '@/features/account/components/account-sections'
import { AuthenticatorAppSection } from '@/features/account/components/authenticator-app-section'
import { authenticatorAppQuery, signInQuery } from '@/features/account/queries'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/settings/sign-in')({
  loader: ({ context }) =>
    Promise.all([
      context.queryClient.ensureQueryData(signInQuery()),
      context.queryClient.ensureQueryData(authenticatorAppQuery()),
    ]),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: HowISignIn,
})

function HowISignIn() {
  return (
    <div className="space-y-6">
      <LoginEmailSection />
      <PasswordSection />
      <AuthenticatorAppSection />
    </div>
  )
}
