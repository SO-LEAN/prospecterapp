import { createFileRoute } from '@tanstack/react-router'
import { SchoolZonesSection } from '@/features/settings/components/school-zones-section'

export const Route = createFileRoute('/_app/settings/calendar')({
  component: SchoolZonesSection,
})
