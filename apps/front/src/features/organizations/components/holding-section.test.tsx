import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import type { Organization } from '../queries'
import { HoldingSection } from './holding-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000001'
const GROUPE_ACME = '0190a1c0-0000-7000-8000-000000000002'

const anOrganization = (id: string, name: string, holdingId: string | null): Organization => ({
  id,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name,
  legalIdentity: { corporateName: name },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-10-15T12:30:00+00:00',
  modifiedAt: '2026-10-15T12:30:00+00:00',
  holdingId,
  _links: {
    self: { href: `/api/organizations/${id}`, method: 'GET' },
    attachToHolding: { href: `/api/organizations/${id}/holding`, method: 'PATCH' },
    detachFromHolding: { href: `/api/organizations/${id}/holding`, method: 'DELETE' },
  },
})

type Command = { method: string; path: string; body: unknown }

/** The API reads the organizations given, and records each command it receives. */
function theApiReads(...organizations: Organization[]) {
  const commands: Command[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (request.method !== 'GET') {
      const body = await request.text()
      commands.push({ method: request.method, path: pathname, body: body ? JSON.parse(body) : null })
      return Response.json(organizations[0])
    }
    const read = organizations.find((organization) => pathname === `/api/organizations/${organization.id}`)
    return Response.json(read ?? { items: organizations, _links: {} })
  })
  return commands
}

async function renderTheSection(organization: Organization) {
  await renderInARouter(
    <QueryClientProvider client={new QueryClient()}>
      <HoldingSection organization={organization} />
    </QueryClientProvider>,
  )
}

afterEach(() => theApi.mockReset())

describe('the holding of an organization', () => {
  it('attaches it to the holding chosen, where its link points', async () => {
    const commands = theApiReads(
      anOrganization(ACME, 'ACME', null),
      anOrganization(GROUPE_ACME, 'Groupe ACME', null),
    )
    await renderTheSection(anOrganization(ACME, 'ACME', null))

    await userEvent.click(screen.getByRole('button', { name: /^Modifier/ }))
    await userEvent.click(await screen.findByRole('button', { name: 'Groupe ACME' }))

    await vi.waitFor(() =>
      expect(commands).toEqual([
        { method: 'PATCH', path: `/api/organizations/${ACME}/holding`, body: { holdingId: GROUPE_ACME } },
      ]),
    )
  })

  it('detaches it from its holding, where its link points', async () => {
    const commands = theApiReads(
      anOrganization(ACME, 'ACME', null),
      anOrganization(GROUPE_ACME, 'Groupe ACME', null),
    )
    await renderTheSection(anOrganization(ACME, 'ACME', GROUPE_ACME))

    await userEvent.click(await screen.findByRole('button', { name: 'Détacher' }))

    await vi.waitFor(() =>
      expect(commands).toEqual([
        { method: 'DELETE', path: `/api/organizations/${ACME}/holding`, body: null },
      ]),
    )
  })
})
