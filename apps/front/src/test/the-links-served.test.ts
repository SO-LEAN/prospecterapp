import createFetchClient from 'openapi-fetch'
import { describe, expect, it } from 'vitest'
import type { paths } from '@/shared/api/schema'
import { watchTheLinksServed } from './the-links-served'

const THE_API = 'https://api.test'

/** A client of an API that answers each request with the given body, and the watcher it goes through. */
function aClientWatched(body: unknown = {}, answer = (): Response => Response.json(body)) {
  const watcher = watchTheLinksServed()
  const client = createFetchClient<paths>({ baseUrl: THE_API, fetch: async () => answer() })
  client.use(watcher.middleware)
  return { client, watcher }
}

describe('the links the API served during a test', () => {
  it('names a command sent to an address that no link served named', async () => {
    const { client, watcher } = aClientWatched()

    await client.POST('/api/organizations', { body: { name: 'Acme' } as never })

    expect(watcher.commandsSentWithoutTheirLink()).toEqual(['POST /api/organizations'])
  })

  it('names no command that a link served before named, even on an item of a list', async () => {
    const { client, watcher } = aClientWatched({
      items: [{ _links: { tag: { href: '/api/organizations/acme/tags', method: 'POST' } } }],
    })

    await client.GET('/api/organizations')
    await client.POST('/api/organizations/{id}/tags', {
      params: { path: { id: 'acme' } },
      body: { name: '#a' } as never,
    })

    expect(watcher.commandsSentWithoutTheirLink()).toEqual([])
  })

  it('names a command whose address a link served only for another method', async () => {
    const { client, watcher } = aClientWatched({
      _links: { self: { href: '/api/organizations', method: 'GET' } },
    })

    await client.GET('/api/organizations')
    await client.POST('/api/organizations', { body: { name: 'Acme' } as never })

    expect(watcher.commandsSentWithoutTheirLink()).toEqual(['POST /api/organizations'])
  })

  it('forgets, before the next test, the links served and the commands named', async () => {
    const { client, watcher } = aClientWatched({
      _links: { tag: { href: '/api/organizations/acme/tags', method: 'POST' } },
    })
    await client.GET('/api/organizations')
    await client.POST('/api/organizations', { body: { name: 'Acme' } as never })

    watcher.forget()
    await client.POST('/api/organizations/{id}/tags', {
      params: { path: { id: 'acme' } },
      body: { name: '#a' } as never,
    })

    expect(watcher.commandsSentWithoutTheirLink()).toEqual(['POST /api/organizations/acme/tags'])
  })

  it('names no command sent with a query, such as its revision, to the path a served link named', async () => {
    const { client, watcher } = aClientWatched({
      _links: { revise: { href: '/api/contacts/sophie/contact-details', method: 'PATCH' } },
    })

    await client.GET('/api/contacts')
    await client.PATCH('/api/contacts/{id}/contact-details', {
      params: { path: { id: 'sophie' }, query: { revision: 1 } as never },
      body: {} as never,
    })

    expect(watcher.commandsSentWithoutTheirLink()).toEqual([])
  })

  it('reads no link in an answer without a body', async () => {
    const { client, watcher } = aClientWatched(null, () => new Response(null, { status: 204 }))

    const { response } = await client.DELETE('/api/organizations/{id}/tags/{tag}', {
      params: { path: { id: 'acme', tag: 'a' } },
    })

    expect(response.status).toBe(204)
    expect(watcher.commandsSentWithoutTheirLink()).toEqual(['DELETE /api/organizations/acme/tags/a'])
  })

  it.each([
    ['the identification, a read sent by POST', '/api/identifications', {}],
    ['a booking on a public page', '/api/booking-pages/{code}/appointments', { path: { code: 'AbC' } }],
    ['a sign-up', '/api/sign-ups', {}],
    ['the confirmation of a sign-up', '/api/sign-ups/{id}/confirmation', { path: { id: 'an-id' } }],
    ['the code Google sends back', '/api/me/connections/google', {}],
    ['preparing an upload, one step of attaching a file', '/api/uploads', {}],
  ] as const)('names no request sent without a link on purpose: %s', async (_, path, params) => {
    const { client, watcher } = aClientWatched()

    await client.POST(path, { params, body: {} } as never)

    expect(watcher.commandsSentWithoutTheirLink()).toEqual([])
  })

  it('names no read', async () => {
    const { client, watcher } = aClientWatched()

    await client.GET('/api/me')

    expect(watcher.commandsSentWithoutTheirLink()).toEqual([])
  })
})
