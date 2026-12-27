import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { ListedOpportunity } from '@/features/opportunities/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** A contact's opportunities on their card, on the SPA's routes: their section, and the gesture that opens one. */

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

const NICOLAS = '0190a1c0-0000-7000-8000-00000000c001'
const SAFRAN = '0190a1c0-0000-7000-8000-00000000b001'
const ALTEN = '0190a1c0-0000-7000-8000-00000000b002'
const AUDIT = '0190a1c0-0000-7000-8000-00000000a001'
const link = (href: string, method = 'GET') => ({ href, method })
const OPPORTUNITIES = `/api/contacts/${NICOLAS}/opportunities`

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: link('/api/me') },
}

const nicolas = (links: Partial<Contact['_links']>): Contact => ({
  id: NICOLAS,
  revision: 1,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'mr',
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  _links: { self: link(`/api/contacts/${NICOLAS}`), ...links },
})

const OFFERING_EVERYTHING = {
  opportunities: link(OPPORTUNITIES),
  openOpportunity: link('/api/opportunities', 'POST'),
}

const audit: ListedOpportunity = {
  opportunity: {
    id: AUDIT,
    name: 'Audit SI 2027',
    organization: { id: SAFRAN, name: 'Safran SA' },
    stage: 'discovery',
    timeline: [{ stage: 'discovery', enteredAt: '2026-11-17T09:00:00+00:00' }],
    outcome: 'won',
    closedAt: '2026-11-18T09:00:00+00:00',
    exchanges: [],
    createdAt: '2026-11-17T09:00:00+00:00',
    modifiedAt: '2026-11-18T09:00:00+00:00',
    _links: { self: link(`/api/opportunities/${AUDIT}`), organization: link(`/api/organizations/${SAFRAN}`) },
  },
  via: null,
}

const anOrganization = (id: string, name: string) => ({
  id,
  name,
  _links: { self: link(`/api/organizations/${id}`) },
})

type Sent = { method: string; path: string; body: unknown }

/** The API serves Nicolas Bonnet, a contact of Safran SA and of Alten, with the links given. It keeps what is sent. */
function theApiAnswers(
  links: Partial<Contact['_links']> = OFFERING_EVERYTHING,
  organizations = [anOrganization(SAFRAN, 'Safran SA'), anOrganization(ALTEN, 'Alten')],
) {
  const sent: Sent[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (request.method !== 'GET') {
      sent.push({ method: request.method, path: pathname, body: await request.json() })
      return Response.json(audit.opportunity, { status: 201 })
    }
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections') } },
      [`/api/contacts/${NICOLAS}`]: nicolas(links),
      [`/api/contacts/${NICOLAS}/organizations`]: { items: organizations },
      [OPPORTUNITIES]: {
        items: [audit],
        _links: { self: link(OPPORTUNITIES), openOpportunity: link('/api/opportunities', 'POST') },
      },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
  return sent
}

describe('a contact’s opportunities on their card', () => {
  afterEach(() => theApi.mockReset())

  it('shows those that name them as their interlocutor', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/contacts/${NICOLAS}`)

    const section = await screen.findByRole('region', { name: 'Opportunités' })
    expect(await within(section).findByRole('button', { name: 'Audit SI 2027' })).toBeInTheDocument()
  })

  it('opens one with them as its interlocutor, with the organization of theirs that the member chooses', async () => {
    const sent = theApiAnswers()
    await renderTheSpaAt(`/contacts/${NICOLAS}`)
    const section = await screen.findByRole('region', { name: 'Opportunités' })

    await userEvent.click(await within(section).findByRole('button', { name: 'Ouvrir une opportunité' }))
    const dialog = await screen.findByRole('dialog', { name: 'Ouvrir une opportunité' })
    expect(within(dialog).getByText('Interlocuteur').nextElementSibling).toHaveTextContent(/^Nicolas Bonnet$/)
    await userEvent.click(await within(dialog).findByRole('radio', { name: 'Alten' }))
    await userEvent.type(within(dialog).getByLabelText('Nom'), 'Mission PLM')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Ouvrir l’opportunité' }))

    await waitFor(() => expect(sent).toHaveLength(1))
    expect(sent[0]).toEqual({
      method: 'POST',
      path: '/api/opportunities',
      body: {
        name: 'Mission PLM',
        organizationId: ALTEN,
        interlocutorId: NICOLAS,
        exchangeId: null,
        endClientId: null,
        dailyRate: null,
        startsOn: null,
        days: null,
      },
    })
  })

  it('offers to open none while the contact does not link it', async () => {
    theApiAnswers({ opportunities: link(OPPORTUNITIES) })
    await renderTheSpaAt(`/contacts/${NICOLAS}`)

    const section = await screen.findByRole('region', { name: 'Opportunités' })
    await within(section).findByRole('button', { name: 'Audit SI 2027' })
    expect(within(section).queryByRole('button', { name: 'Ouvrir une opportunité' })).not.toBeInTheDocument()
  })

  it('says the contact belongs to no organization to open one with', async () => {
    theApiAnswers(OFFERING_EVERYTHING, [])
    await renderTheSpaAt(`/contacts/${NICOLAS}`)

    const section = await screen.findByRole('region', { name: 'Opportunités' })
    await userEvent.click(await within(section).findByRole('button', { name: 'Ouvrir une opportunité' }))
    const opening = await screen.findByRole('dialog', { name: 'Ouvrir une opportunité' })
    expect(
      within(opening).getByText(
        'Ce contact n’appartient à aucune organisation : rattachez-le d’abord à l’une d’elles.',
      ),
    ).toBeInTheDocument()
    expect(within(opening).queryByRole('button', { name: 'Ouvrir l’opportunité' })).not.toBeInTheDocument()
    expect(within(opening).getAllByRole('button', { name: 'Fermer' })).toHaveLength(2)
  })

  it('shows no section while the contact does not link their opportunities', async () => {
    theApiAnswers({})
    await renderTheSpaAt(`/contacts/${NICOLAS}`)

    await screen.findByRole('heading', { name: /Nicolas Bonnet/, level: 1 })
    expect(screen.queryByRole('region', { name: 'Opportunités' })).not.toBeInTheDocument()
  })
})
