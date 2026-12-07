import type { SchoolZone } from '@/shared/lib/school-holidays'

/** Each school holiday zone's tint, as the calendar's bands and legend draw it. */
export const SCHOOL_ZONE_TINTS: Record<SchoolZone, string> = {
  A: 'bg-zone-a',
  B: 'bg-zone-b',
  C: 'bg-zone-c',
}
