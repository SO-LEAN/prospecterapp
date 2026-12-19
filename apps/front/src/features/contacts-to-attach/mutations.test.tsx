import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { AFTER_THE_REACTIONS_MS } from '@/shared/api/reactions'
import { useTransfer } from './mutations'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ADA = '0190a1c0-0000-7000-8000-00000000a000'
const GRACE = '0190a1c0-0000-7000-8000-00000000b000'

const withTheCache = (queryClient: QueryClient) =>
  function Cache({ children }: { children: ReactNode }) {
    return <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  }

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

describe('the transfer of a contact to attach', () => {
  it.each([
    ['the contact', ['get', '/api/contacts/{id}', { params: { path: { id: ADA } } }]],
    ['what I have to process', ['get', '/api/me/exchanges-to-process']],
    ['my calendar', ['get', '/api/me/calendar', { params: { query: { from: '2026-11-16' } } }]],
  ])('has %s read again once the to-dos moved to the colleague', async (_, key) => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockImplementation(async () => new Response(null, { status: 204 }))
    const queryClient = new QueryClient()
    const { result } = renderHook(() => useTransfer(() => undefined), { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        transfer: { href: `/api/contacts/${ADA}/transfers`, method: 'POST' },
        colleagueId: GRACE,
      }),
    )
    queryClient.setQueryData(key, {})
    await vi.advanceTimersByTimeAsync(AFTER_THE_REACTIONS_MS)

    expect(queryClient.getQueryState(key)?.isInvalidated).toBe(true)
  })
})
