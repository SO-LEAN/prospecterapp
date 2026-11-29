import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type DashboardStats = components['schemas']['DashboardStatsResource']

/** An organization the dashboard places on a map: it has a location. */
export type DashboardMarker = components['schemas']['DashboardResource']['markers'][number]

export const dashboardQuery = () => api.queryOptions('get', '/api/dashboard')
