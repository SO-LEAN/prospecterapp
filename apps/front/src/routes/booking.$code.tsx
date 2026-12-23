import { createFileRoute } from '@tanstack/react-router'
import { PublicBookingPage } from '@/features/booking/components/public-booking-page'

export const Route = createFileRoute('/booking/$code')({
  component: BookingPage,
})

function BookingPage() {
  const { code } = Route.useParams()

  return <PublicBookingPage code={code} />
}
