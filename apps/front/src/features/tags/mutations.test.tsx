import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { useTagTheNewOrganization } from './mutations'
import { organizationTagsQuery, type Tags } from './queries'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000001'
const TAG = { href: `/api/organizations/${ACME}/tags`, method: 'POST' }

function withTheCache(queryClient: QueryClient) {
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )
}

afterEach(() => theApi.mockReset())

describe('the tags chosen before the organization existed', () => {
  it('show on the new organization as the API answers them', async () => {
    const answered: Tags = {
      tags: [{ name: '#IT_SERVICES_FIRM', _links: {} as Tags['tags'][number]['_links'] }],
      automatic: [],
      _links: { self: TAG, tag: TAG },
    }
    theApi.mockResolvedValue(Response.json(answered))
    const queryClient = new QueryClient()
    const { result } = renderHook(useTagTheNewOrganization, { wrapper: withTheCache(queryClient) })

    await act(async () => {
      await result.current({ id: ACME, _links: { self: TAG, tag: TAG } }, ['#IT_SERVICES_FIRM'])
    })

    expect(queryClient.getQueryData(organizationTagsQuery(ACME).queryKey)).toEqual(answered)
  })
})
