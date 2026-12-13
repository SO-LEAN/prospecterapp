import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type DashboardStats = components['schemas']['DashboardStatsResource']

/** What my opportunities teach, as Reporting counts it. */
export type OpportunityFigures = components['schemas']['OpportunityFiguresResource']

/** An organization the dashboard places on a map: it has a location. */
export type DashboardMarker = components['schemas']['DashboardResource']['markers'][number]

export const dashboardQuery = () => api.queryOptions('get', '/api/dashboard')
