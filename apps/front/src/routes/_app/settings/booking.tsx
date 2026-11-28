import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { BookingSection } from '@/features/booking/components/booking-section'
import { myBookingPageQuery } from '@/features/booking/queries'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/settings/booking')({
  loader: ({ context }) => context.queryClient.ensureQueryData(myBookingPageQuery()),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: MyBookingPage,
})

function MyBookingPage() {
  const { data: page } = useSuspenseQuery(myBookingPageQuery())

  return <BookingSection page={page} />
}
