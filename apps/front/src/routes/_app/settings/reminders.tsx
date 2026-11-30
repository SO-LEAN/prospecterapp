import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { RemindersSection } from '@/features/settings/components/reminders-section'
import { remindersQuery } from '@/features/settings/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/settings/reminders')({
  loader: ({ context }) => ensureSharedQueryData(context.queryClient, remindersQuery()),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: MyReminders,
})

function MyReminders() {
  const { data: reminders } = useSuspenseQuery(remindersQuery())

  return <RemindersSection reminders={reminders} />
}
