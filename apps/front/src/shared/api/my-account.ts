import { api } from './client'

/** The signed-in member's account, the API's only entry point (ADR 0251). The shell and every page share it. */
export const myAccountQuery = () => api.queryOptions('get', '/api/me')
