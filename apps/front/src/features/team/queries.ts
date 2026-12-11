import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type Team = components['schemas']['TeamResource']
export type Teammate = Team['members'][number]

/** The members of the signed-in member's account, in the order they joined, named as the member may read them. */
export const myTeamQuery = () => api.queryOptions('get', '/api/me/team')
