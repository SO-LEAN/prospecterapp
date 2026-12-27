import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type DashboardStats = components['schemas']['DashboardStatsResource']

export type OpportunityFigures = components['schemas']['OpportunityFiguresResource']

export type DashboardMarker = components['schemas']['DashboardResource']['markers'][number]

export const dashboardQuery = () => api.queryOptions('get', '/api/dashboard')
