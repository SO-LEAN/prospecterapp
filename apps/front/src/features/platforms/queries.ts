import { api } from '@/shared/api/client'

export const myPlatformsQuery = () => api.queryOptions('get', '/api/me/platforms')
