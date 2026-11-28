import { createFileRoute } from '@tanstack/react-router'
import { LoginEmailSection, PasswordSection } from '@/features/account/components/account-sections'
import { signInQuery } from '@/features/account/queries'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/settings/sign-in')({
  loader: ({ context }) => context.queryClient.ensureQueryData(signInQuery()),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: HowISignIn,
})

function HowISignIn() {
  return (
    <div className="space-y-6">
      <LoginEmailSection />
      <PasswordSection />
    </div>
  )
}
