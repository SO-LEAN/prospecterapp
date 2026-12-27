import { expect, it, vi } from 'vitest'
import { fetchClient } from '@/shared/api/client'
import { theLinksServed } from '@/test/render-the-spa'

const theModulesLoaded = vi.hoisted(() => new Set<string>())

vi.hoisted(() => {
  globalThis.fetch = vi.fn<typeof globalThis.fetch>(async () => Response.json({}))
})

vi.mock('@/app/layout/app-shell', async (importOriginal) => {
  theModulesLoaded.add('app-shell')
  return importOriginal()
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => 'an access token', renewedAccessToken: async () => null },
}))

it('loads the code of the routes while the file of a test loads, before its first test', () => {
  expect(theModulesLoaded).toContain('app-shell')
})

it("watches the links that the SPA's client is served, and the commands it sends", async () => {
  await fetchClient.POST('/api/organizations', { body: { name: 'Acme' } as never })

  expect(theLinksServed.commandsSentWithoutTheirLink()).toEqual(['POST /api/organizations'])
  theLinksServed.forget()
})

it.fails('fails a test of the SPA that sent a command without a link served during the test', async () => {
  await fetchClient.POST('/api/organizations', { body: { name: 'Acme' } as never })
})
