import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type Team = components['schemas']['TeamResource']
export type Teammate = Team['members'][number]

export const myTeamQuery = () => api.queryOptions('get', '/api/me/team')

export const memberRemovalQuery = (member: string) =>
  api.queryOptions('get', '/api/me/team/members/{member}/removal', { params: { path: { member } } })
