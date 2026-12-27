import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { ListedOpportunity, Opportunity } from '@/features/opportunities/queries'
import type { Organization } from '@/features/organizations/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** An organization's opportunities on its card, on the SPA's routes: its section, and the gesture that opens one. */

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

const SAFRAN = '0190a1c0-0000-7000-8000-00000000b001'
const TMA = '0190a1c0-0000-7000-8000-00000000a001'
const MIGRATION = '0190a1c0-0000-7000-8000-00000000a002'
const link = (href: string, method = 'GET') => ({ href, method })
const OPPORTUNITIES = `/api/organizations/${SAFRAN}/opportunities`

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: link('/api/me') },
}

const safran: Organization = {
  id: SAFRAN,
  prospectingStatus: 'inConversation',
  temperature: 'none',
  revision: 1,
  name: 'Safran SA',
  legalIdentity: { corporateName: 'Safran SA' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  holdingId: null,
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: {
    self: link(`/api/organizations/${SAFRAN}`),
    opportunities: link(OPPORTUNITIES),
    openOpportunity: link('/api/opportunities', 'POST'),
  },
}

const anOpportunity = (id: string, name: string): ListedOpportunity => {
  const opportunity: Opportunity = {
    id,
    name,
    organization: { id: SAFRAN, name: 'Safran SA' },
    stage: 'discovery',
    timeline: [{ stage: 'discovery', enteredAt: '2026-11-17T09:00:00+00:00' }],
    exchanges: [],
    createdAt: '2026-11-17T09:00:00+00:00',
    modifiedAt: '2026-11-17T09:00:00+00:00',
    _links: { self: link(`/api/opportunities/${id}`), organization: link(`/api/organizations/${SAFRAN}`) },
  }
  return { opportunity, via: null }
}

const listOf = (...items: ListedOpportunity[]) => ({
  items,
  _links: { self: link(OPPORTUNITIES), openOpportunity: link('/api/opportunities', 'POST') },
})

type Sent = { method: string; path: string; body: unknown }

/**
 * The API serves my account and Safran SA with the links given. Its opportunities are « TMA 2027 », then « Migration
 * cloud » before it once an opportunity is opened. The test keeps the commands sent.
 */
function theApiAnswers(links: Partial<Organization['_links']> = safran._links) {
  const sent: Sent[] = []
  let opened = false
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (request.method !== 'GET') {
      sent.push({ method: request.method, path: pathname, body: await request.json() })
      opened = true
      return Response.json(anOpportunity(MIGRATION, 'Migration cloud').opportunity, { status: 201 })
    }
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections') } },
      '/api/me/reminders': { enabled: false, minutesBefore: 10, _links: { self: link('/api/me/reminders') } },
      '/api/me/day': { today: [], next: [], upcoming: 0, _links: { self: link('/api/me/day') } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      [`/api/organizations/${SAFRAN}`]: { ...safran, _links: { self: safran._links.self, ...links } },
      [OPPORTUNITIES]: opened
        ? listOf(anOpportunity(MIGRATION, 'Migration cloud'), anOpportunity(TMA, 'TMA 2027'))
        : listOf(anOpportunity(TMA, 'TMA 2027')),
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
  return sent
}

const theAskedPaths = () =>
  theApi.mock.calls.map(
    ([input]) => new URL(input instanceof Request ? input.url : String(input), 'https://api.test').pathname,
  )

const theNamesInTheSection = (section: HTMLElement) =>
  within(within(section).getByRole('list', { name: 'Opportunités' }))
    .getAllByRole('button', { expanded: false })
    .map((name) => name.textContent)

describe('an organization’s opportunities on its card', () => {
  afterEach(() => theApi.mockReset())

  it('shows them in their section', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    const section = await screen.findByRole('region', { name: 'Opportunités' })
    expect(await within(section).findByRole('button', { name: 'TMA 2027' })).toBeInTheDocument()
  })

  it('opens one named by the member, which then heads the section at the discovery stage', async () => {
    const sent = theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)
    const section = await screen.findByRole('region', { name: 'Opportunités' })

    await userEvent.click(await within(section).findByRole('button', { name: 'Ouvrir une opportunité' }))
    const dialog = await screen.findByRole('dialog', { name: 'Ouvrir une opportunité' })
    await userEvent.type(within(dialog).getByLabelText('Nom'), 'Migration cloud')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Ouvrir l’opportunité' }))

    await waitFor(() => expect(theNamesInTheSection(section)).toEqual(['Migration cloud', 'TMA 2027']))
    expect(within(section).getAllByRole('listitem')[0]).toHaveTextContent('Découverte')
    expect(sent).toEqual([
      {
        method: 'POST',
        path: '/api/opportunities',
        body: {
          name: 'Migration cloud',
          organizationId: SAFRAN,
          interlocutorId: null,
          exchangeId: null,
          endClientId: null,
          dailyRate: null,
          startsOn: null,
          days: null,
        },
      },
    ])
  })

  it('shows no section while the organization does not link its opportunities', async () => {
    theApiAnswers({})
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await screen.findByRole('heading', { name: 'Safran SA', level: 1 })
    await waitFor(() => expect(theAskedPaths()).toContain(`/api/organizations/${SAFRAN}/contacts`))
    expect(theAskedPaths()).not.toContain(OPPORTUNITIES)
    expect(screen.queryByRole('region', { name: 'Opportunités' })).not.toBeInTheDocument()
  })

  it('offers to open none while the organization does not link it', async () => {
    theApiAnswers({ opportunities: link(OPPORTUNITIES) })
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    const section = await screen.findByRole('region', { name: 'Opportunités' })
    await within(section).findByRole('button', { name: 'TMA 2027' })
    expect(within(section).queryByRole('button', { name: 'Ouvrir une opportunité' })).not.toBeInTheDocument()
  })
})
