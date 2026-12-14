import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Organization } from '@/features/organizations/queries'
import type { SuggestedTags } from '@/features/tags/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** Creating an organization on the SPA's routes. Its tags are added once the organization exists. */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: {
    accessToken: async () => 'an access token',
    renewedAccessToken: async () => null,
    signOut: async () => {},
    signOutEverywhere: async () => {},
  },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000001'
const THE_PAGE_OF_THE_ORGANIZATION_LOADED = { timeout: 3_000 }

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: {
    self: { href: '/api/me', method: 'GET' },
    startProspecting: { href: '/api/organizations', method: 'POST' },
  },
}

const acme: Organization = {
  id: ACME,
  prospectingStatus: 'neverContacted',
  revision: 1,
  name: 'QA campagnes',
  legalIdentity: { corporateName: 'QA campagnes' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: {
    self: { href: `/api/organizations/${ACME}`, method: 'GET' },
    tag: { href: `/api/organizations/${ACME}/tags`, method: 'POST' },
  },
}

const suggested: SuggestedTags = {
  families: [
    { family: 'organizationType', tags: ['#APPORTEUR', '#ESN'] },
    { family: 'relationship', tags: [] },
    { family: 'technology', tags: [] },
  ],
  own: [],
  automatic: ['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN'],
  geographic: [],
}

type Call = { method: string; pathname: string; body: unknown }

/** The API creates the organization given, which offers to tag it unless the test says otherwise. */
function theApiAnswers(created: Organization = acme) {
  const calls: Call[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    const body = request.method === 'GET' ? null : await request.text()
    calls.push({ method: request.method, pathname, body: body ? JSON.parse(body) : null })
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': {
        connections: [],
        _links: { self: { href: '/api/me/connections', method: 'GET' } },
      },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: '/api/me/reminders', method: 'GET' } },
      },
      '/api/me/day': {
        today: [],
        next: [],
        upcoming: 0,
        _links: { self: { href: '/api/me/day', method: 'GET' } },
      },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/identifications': { persons: [], organizations: [{ status: 'new', candidates: [] }] },
      '/api/tags': suggested,
      '/api/organizations': created,
      [`/api/organizations/${ACME}`]: created,
      [`/api/organizations/${ACME}/tags`]: { tags: [], _links: {} },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
  return calls
}

describe('starting to prospect an organization', () => {
  afterEach(() => theApi.mockReset())

  it('puts the tags chosen in the form on the organization once it is created', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/organizations/new')

    await userEvent.type(await screen.findByLabelText('Raison sociale'), 'QA campagnes')
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter un tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#ESN' }))
    expect(screen.getByText('#ESN')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await waitFor(() =>
      expect(calls).toContainEqual({
        method: 'POST',
        pathname: `/api/organizations/${ACME}/tags`,
        body: { tags: ['#ESN'] },
      }),
    )
    const creation = calls.findIndex(
      (call) => call.method === 'POST' && call.pathname === '/api/organizations',
    )
    const tagging = calls.findIndex((call) => call.method === 'POST' && call.pathname.endsWith('/tags'))
    expect(creation).toBeLessThan(tagging)
  })

  it('puts only the tags left in the form once its cross takes one off', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/organizations/new')

    await userEvent.type(await screen.findByLabelText('Raison sociale'), 'QA campagnes')
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter un tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#ESN' }))
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter un tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#APPORTEUR' }))
    await userEvent.click(screen.getByRole('button', { name: 'Retirer le tag #ESN' }))
    expect(screen.queryByText('#ESN')).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await waitFor(() =>
      expect(calls).toContainEqual({
        method: 'POST',
        pathname: `/api/organizations/${ACME}/tags`,
        body: { tags: ['#APPORTEUR'] },
      }),
    )
  })

  it('puts no tag when none was chosen', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/organizations/new')

    await userEvent.type(await screen.findByLabelText('Raison sociale'), 'QA campagnes')
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await screen.findByRole('heading', { name: 'QA campagnes' }, THE_PAGE_OF_THE_ORGANIZATION_LOADED)
    expect(calls.filter((call) => call.method === 'POST' && call.pathname.endsWith('/tags'))).toEqual([])
  })

  it('puts no tag when the organization created does not offer to tag it', async () => {
    const calls = theApiAnswers({ ...acme, _links: { self: acme._links.self } })
    await renderTheSpaAt('/organizations/new')

    await userEvent.type(await screen.findByLabelText('Raison sociale'), 'QA campagnes')
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter un tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#ESN' }))
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await screen.findByRole('heading', { name: 'QA campagnes' }, THE_PAGE_OF_THE_ORGANIZATION_LOADED)
    expect(calls.filter((call) => call.method === 'POST' && call.pathname.endsWith('/tags'))).toEqual([])
  })
})
