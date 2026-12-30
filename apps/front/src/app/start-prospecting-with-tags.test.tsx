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
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    startProspecting: { href: '/api/organizations', method: 'POST' },
  },
}

const acme: Organization = {
  id: ACME,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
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
    { family: 'organizationType', tags: ['#REFERRAL_PARTNER', '#IT_SERVICES_FIRM'] },
    { family: 'relationship', tags: [] },
    { family: 'technology', tags: [] },
  ],
  own: [],
  automatic: ['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN'],
  geographic: [],
  ofOrganizations: [],
}

type Call = { method: string; pathname: string; body: unknown }

const THE_TAGS = `/api/organizations/${ACME}/tags`

const theTagRefused = () =>
  Response.json(
    {
      type: 'about:blank',
      title: 'The tag #EMAIL is set automatically',
      status: 422,
      reason: 'automaticTag',
      violations: [
        {
          propertyPath: 'tags',
          title: 'The tag #EMAIL is set automatically',
          reason: 'automaticTag',
          context: { tag: '#EMAIL' },
        },
      ],
    },
    { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
  )

const theServerOutOfReach = () => Promise.reject(new TypeError('Failed to fetch'))

/**
 * The API creates the organization given, which offers to tag it unless the test says otherwise. It puts the tags
 * unless the test gives another answer to putting them.
 */
function theApiAnswers(created: Organization = acme, puttingTheTags?: () => Response | Promise<Response>) {
  const calls: Call[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    const body = request.method === 'GET' ? null : await request.text()
    calls.push({ method: request.method, pathname, body: body ? JSON.parse(body) : null })
    if (puttingTheTags && request.method === 'POST' && pathname === THE_TAGS) {
      return puttingTheTags()
    }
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
      [THE_TAGS]: { tags: [], _links: {} },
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
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    expect(screen.getByText('#IT_SERVICES_FIRM')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await waitFor(() =>
      expect(calls).toContainEqual({
        method: 'POST',
        pathname: `/api/organizations/${ACME}/tags`,
        body: { tags: ['#IT_SERVICES_FIRM'] },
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
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter un tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#REFERRAL_PARTNER' }))
    await userEvent.click(screen.getByRole('button', { name: 'Retirer le tag #IT_SERVICES_FIRM' }))
    expect(screen.queryByText('#IT_SERVICES_FIRM')).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await waitFor(() =>
      expect(calls).toContainEqual({
        method: 'POST',
        pathname: `/api/organizations/${ACME}/tags`,
        body: { tags: ['#REFERRAL_PARTNER'] },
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
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await screen.findByRole('heading', { name: 'QA campagnes' }, THE_PAGE_OF_THE_ORGANIZATION_LOADED)
    expect(calls.filter((call) => call.method === 'POST' && call.pathname.endsWith('/tags'))).toEqual([])
  })

  it('says the organization is created without its tags when a tag is refused, with the refusal', async () => {
    theApiAnswers(acme, theTagRefused)
    await renderTheSpaAt('/organizations/new')

    await userEvent.type(await screen.findByLabelText('Raison sociale'), 'QA campagnes')
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter un tag' }))
    await userEvent.type(screen.getByRole('combobox', { name: 'Tag' }), '#EMAIL{Enter}')
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await screen.findByRole('heading', { name: 'QA campagnes' }, THE_PAGE_OF_THE_ORGANIZATION_LOADED)
    expect(await screen.findByText('QA campagnes est créée, sans ses tags')).toBeInTheDocument()
    expect(
      screen.getAllByText(
        'Le tag #EMAIL est posé automatiquement par Prospecter : il ne se pose pas à la main.',
      ),
    ).toHaveLength(1)
  })

  it('says the organization is created without its tags when putting them does not reach the server', async () => {
    theApiAnswers(acme, theServerOutOfReach)
    await renderTheSpaAt('/organizations/new')

    await userEvent.type(await screen.findByLabelText('Raison sociale'), 'QA campagnes')
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter un tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    await userEvent.click(screen.getByRole('button', { name: 'Commencer à prospecter' }))

    await screen.findByRole('heading', { name: 'QA campagnes' }, THE_PAGE_OF_THE_ORGANIZATION_LOADED)
    expect(await screen.findByText('QA campagnes est créée, sans ses tags')).toBeInTheDocument()
    expect(screen.getAllByText('Impossible de joindre le serveur. Vérifiez votre connexion.')).toHaveLength(1)
  })
})
