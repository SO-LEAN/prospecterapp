import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { env } from '@/shared/config/env'
import { perform, performWithItsResponse, useCommand } from './commands'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000002'

/** A link whose path is none the SPA would write: the command can only reach it by following the link. */
const writeObservations = { href: `/api/somewhere-the-api-chose/${ACME}`, method: 'PATCH' }

function theRequestSent(): Request {
  const [request] = theApi.mock.calls[0] ?? []
  if (!(request instanceof Request)) throw new Error('The SPA sent no request')
  return request
}

afterEach(() => {
  theApi.mockReset()
})

describe('perform', () => {
  it("sends the command to its link's address, by its link's method, with its body", async () => {
    theApi.mockResolvedValue(Response.json({ id: ACME }))

    await perform('writeObservations', {
      link: writeObservations,
      body: { observations: 'Rappeler en mars' },
    })

    const request = theRequestSent()
    expect(request.method).toBe('PATCH')
    expect(request.url).toBe(`${env.apiUrl}/api/somewhere-the-api-chose/${ACME}`)
    expect(await request.json()).toEqual({ observations: 'Rappeler en mars' })
  })

  it("adds the command's query to its link's address", async () => {
    theApi.mockResolvedValue(Response.json({ id: ACME }))

    await perform('writeObservations', {
      link: writeObservations,
      params: { query: { revision: 3 } },
      body: { observations: null },
    })

    expect(theRequestSent().url).toBe(`${env.apiUrl}/api/somewhere-the-api-chose/${ACME}?revision=3`)
  })

  it('gives what the API answers', async () => {
    theApi.mockResolvedValue(Response.json({ id: ACME, observations: 'Rappeler en mars' }))

    const answer = await perform('writeObservations', {
      link: writeObservations,
      body: { observations: null },
    })

    expect(answer).toEqual({ id: ACME, observations: 'Rappeler en mars' })
  })

  it('sends nothing without its link, as a gesture shown only while its link is there', async () => {
    await expect(
      perform('writeObservations', { link: undefined, body: { observations: null } }),
    ).rejects.toThrow('No link offers writeObservations')
    expect(theApi).not.toHaveBeenCalled()
  })

  it("throws the API's refusal", async () => {
    const refusal = {
      type: 'about:blank',
      status: 409,
      title: 'changedMeanwhile',
      reason: 'changedMeanwhile',
    }
    theApi.mockResolvedValue(Response.json(refusal, { status: 409 }))

    await expect(
      perform('writeObservations', { link: writeObservations, body: { observations: null } }),
    ).rejects.toEqual(refusal)
  })
})

describe('performWithItsResponse', () => {
  it('gives the answer with its response, whose headers say where the new resource is', async () => {
    theApi.mockResolvedValue(
      Response.json(
        { id: ACME },
        { status: 201, headers: { Location: '/api/exchanges/0190a1c0-0000-7000-8000-000000000009' } },
      ),
    )

    const { answer, response } = await performWithItsResponse('writeObservations', {
      link: writeObservations,
      body: { observations: null },
    })

    expect(answer).toEqual({ id: ACME })
    expect(response.headers.get('Location')).toBe('/api/exchanges/0190a1c0-0000-7000-8000-000000000009')
  })
})

function withACache({ children }: { children: ReactNode }) {
  return <QueryClientProvider client={new QueryClient()}>{children}</QueryClientProvider>
}

describe('useCommand', () => {
  it('sends the command by its link, and hands its answer to what follows it', async () => {
    theApi.mockResolvedValue(Response.json({ id: ACME, observations: 'Rappeler en mars' }))
    const followed = vi.fn()
    const { result } = renderHook(() => useCommand('writeObservations', { onSuccess: followed }), {
      wrapper: withACache,
    })

    await act(() =>
      result.current.mutateAsync({ link: writeObservations, body: { observations: 'Rappeler en mars' } }),
    )

    expect(theRequestSent().url).toBe(`${env.apiUrl}/api/somewhere-the-api-chose/${ACME}`)
    expect(followed.mock.calls[0]?.[0]).toEqual({ id: ACME, observations: 'Rappeler en mars' })
  })
})
