import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { noOrganizationClues, useIdentifyNow } from './identification'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000002'

/** A cache whose answers stay fresh for a while, as the application's does. */
function aCacheThatKeepsItsAnswers() {
  const queryClient = new QueryClient({ defaultOptions: { queries: { staleTime: 30_000 } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )
}

const answering = (identification: unknown) => Response.json({ persons: [], organizations: [identification] })

afterEach(() => theApi.mockReset())

describe('identifying an organization now', () => {
  it('asks the API again, whatever an earlier answer for the same clues says', async () => {
    theApi
      .mockResolvedValueOnce(answering({ status: 'new', candidates: [] }))
      .mockResolvedValueOnce(answering({ status: 'known', candidates: [{ id: ACME, name: 'Acme' }] }))
    const { result } = renderHook(useIdentifyNow, { wrapper: aCacheThatKeepsItsAnswers() })
    const acme = { ...noOrganizationClues(), name: 'Acme' }

    await result.current(acme)

    expect(await result.current(acme)).toEqual({ status: 'known', candidates: [{ id: ACME, name: 'Acme' }] })
  })
})
