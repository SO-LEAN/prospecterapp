import { api } from '@/shared/api/client'

/** The prospecting platforms of the signed-in member, in their order. The member alone reads them. */
export const myPlatformsQuery = () => api.queryOptions('get', '/api/me/platforms')
