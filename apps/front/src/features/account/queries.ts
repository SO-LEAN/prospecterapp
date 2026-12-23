import { queryOptions } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import { session } from '@/shared/auth/session'
import { nextReadingOfMyProfile } from './me'

export const accountQuery = () => api.queryOptions('get', '/api/me')

export const signInQuery = () => api.queryOptions('get', '/api/me/sign-in')

export const authenticatorAppQuery = () =>
  queryOptions({ queryKey: ['authenticator-app'], queryFn: () => session.authenticatorAppIsOn() })

/**
 * After a refusal, it never reads again at once, on a screen's mount or on the window's focus. So the wait lasts as long
 * as it says.
 */
export const myAccountBeingPreparedQuery = () =>
  api.queryOptions('get', '/api/me', undefined, {
    retry: false,
    retryOnMount: false,
    refetchOnWindowFocus: false,
    refetchInterval: ({ state }) =>
      state.data === undefined && nextReadingOfMyProfile(state.errorUpdateCount),
  })
