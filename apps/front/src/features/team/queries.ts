import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type Team = components['schemas']['TeamResource']
export type Teammate = Team['members'][number]

/** The members of the signed-in member's account, in the order they joined, named as the member may read them. */
export const myTeamQuery = () => api.queryOptions('get', '/api/me/team')

/** What a member of my account still has in progress, which I read before removing them. */
export const memberRemovalQuery = (member: string) =>
  api.queryOptions('get', '/api/me/team/members/{member}/removal', { params: { path: { member } } })
