import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { queryKeys } from '@/shared/api/keys'
import { theTemperaturesInTheCacheOf } from '@/test/the-temperatures'
import {
  useEraseOpportunity,
  useLoseOpportunity,
  useOpenOpportunity,
  useReviseOpportunity,
  useWinOpportunity,
} from './mutations'
import { contactOpportunitiesQuery, opportunityHistoryQuery, organizationOpportunitiesQuery } from './queries'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const AUDIT = '0190a1c0-0000-7000-8000-000000000011'
const SAFRAN = '0190a1c0-0000-7000-8000-000000000012'
const NICOLAS = '0190a1c0-0000-7000-8000-000000000013'
const CALL = '0190a1c0-0000-7000-8000-000000000014'

function withTheCache(queryClient: QueryClient) {
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )
}

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

describe('the gestures on the opportunities', () => {
  it.each([
    [
      'opened',
      useOpenOpportunity,
      {
        link: { href: '/api/opportunities', method: 'POST' },
        body: { organizationId: SAFRAN, name: 'Audit SI 2027' },
      },
    ],
    [
      'revised',
      useReviseOpportunity,
      { link: { href: `/api/opportunities/${AUDIT}`, method: 'PATCH' }, body: { name: 'Audit SI 2027' } },
    ],
    ['won', useWinOpportunity, { link: { href: `/api/opportunities/${AUDIT}/won`, method: 'POST' } }],
    [
      'lost',
      useLoseOpportunity,
      { link: { href: `/api/opportunities/${AUDIT}/lost`, method: 'POST' }, body: { reason: 'price' } },
    ],
    ['erased', useEraseOpportunity, { link: { href: `/api/opportunities/${AUDIT}`, method: 'DELETE' } }],
  ] as const)(
    'have the temperatures read again once the reactions to an opportunity %s computed them',
    async (_gesture, useGesture, gesture) => {
      vi.useFakeTimers({ shouldAdvanceTime: true })
      theApi.mockResolvedValue(Response.json({ id: AUDIT, name: 'Audit SI 2027' }))
      const queryClient = new QueryClient()
      const temperatures = theTemperaturesInTheCacheOf(queryClient)
      const { result } = renderHook(useGesture as typeof useWinOpportunity, {
        wrapper: withTheCache(queryClient),
      })

      await act(() => result.current.mutateAsync(gesture as Parameters<typeof result.current.mutateAsync>[0]))

      expect(await temperatures.areReadAgainAfterTheReactions()).toBe(true)
    },
  )

  it.each([
    ["the organization's", organizationOpportunitiesQuery(SAFRAN).queryKey],
    ["the contact's", contactOpportunitiesQuery(NICOLAS).queryKey],
  ] as const)(
    'has %s list of opportunities read again once an opportunity is erased',
    async (_list, list) => {
      theApi.mockResolvedValue(new Response(null, { status: 204 }))
      const queryClient = new QueryClient()
      queryClient.setQueryData(list, { items: [] })
      const { result } = renderHook(useEraseOpportunity, { wrapper: withTheCache(queryClient) })

      await act(() =>
        result.current.mutateAsync({ link: { href: `/api/opportunities/${AUDIT}`, method: 'DELETE' } }),
      )

      expect(queryClient.getQueryState(list)?.isInvalidated).toBe(true)
    },
  )

  it('has the history of the closed opportunities read again once an opportunity is erased', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    const queryClient = new QueryClient()
    const history = opportunityHistoryQuery({ outcome: 'lost' }).queryKey
    queryClient.setQueryData(history, { items: [], _links: {} })
    const { result } = renderHook(useEraseOpportunity, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({ link: { href: `/api/opportunities/${AUDIT}`, method: 'DELETE' } }),
    )

    expect(queryClient.getQueryState(history)?.isInvalidated).toBe(true)
  })

  it("has an exchange's list of opportunities read again once an opportunity is erased", async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    const queryClient = new QueryClient()
    const exchange = [...queryKeys.exchange, { params: { path: { id: CALL } } }]
    queryClient.setQueryData(exchange, { id: CALL, opportunities: [] })
    const { result } = renderHook(useEraseOpportunity, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({ link: { href: `/api/opportunities/${AUDIT}`, method: 'DELETE' } }),
    )

    expect(queryClient.getQueryState(exchange)?.isInvalidated).toBe(true)
  })
})
