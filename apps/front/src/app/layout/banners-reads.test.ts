import { QueryClient } from '@tanstack/react-query'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { theBannersReads } from './banners-reads'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => 'an access token', renewedAccessToken: async () => null },
}))

/** A client that retries a failed read twice, as the app's does (`app/query-client.ts`). */
const aClientRetryingAsTheApp = () =>
  new QueryClient({ defaultOptions: { queries: { retry: (failureCount) => failureCount < 2 } } })

const pathOf = (input: Parameters<typeof globalThis.fetch>[0]) =>
  new URL(input instanceof Request ? input.url : String(input)).pathname

describe('the banners’ reads', () => {
  beforeEach(() => {
    theApi.mockReset()
    theApi.mockImplementation(async () =>
      Response.json({ title: 'Internal Server Error', status: 500 }, { status: 500 }),
    )
  })

  it('let the page open at once when the server fails them, without asking again', async () => {
    await theBannersReads(aClientRetryingAsTheApp())

    expect(theApi.mock.calls.map(([input]) => pathOf(input))).toEqual([
      '/api/me/connections',
      '/api/me/booking-page',
    ])
  })
})
