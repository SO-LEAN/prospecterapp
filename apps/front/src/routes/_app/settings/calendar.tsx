import { createFileRoute } from '@tanstack/react-router'
import { SchoolZonesSection } from '@/features/settings/components/school-zones-section'

/** How my calendar shows the time: the zones of the school holidays, kept on this device. */
export const Route = createFileRoute('/_app/settings/calendar')({
  component: SchoolZonesSection,
})
