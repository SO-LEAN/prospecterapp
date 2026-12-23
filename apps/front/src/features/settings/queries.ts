import { api } from '@/shared/api/client'

export const remindersQuery = () => api.queryOptions('get', '/api/me/reminders')
