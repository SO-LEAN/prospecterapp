import { screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Campaign } from '@/features/campaigns/queries'
import type { Contact } from '@/features/contacts/queries'
import type { Organization } from '@/features/organizations/queries'
import { readerTimeZone } from '@/shared/lib/time-zone'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * A record opened from a bookmark or a reload, on the SPA's routes: the SPA reads it at its path in the typed contract,
 * by the id its route gives (ADR 0254). My account gives no template for it.
 */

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
const link = (href: string, method = 'GET') => ({ href, method })

const myAccount = (links: Partial<Account['_links']>): Account => ({
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: link('/api/me'), ...links },
})

const safran: Organization = {
  id: SAFRAN,
  prospectingStatus: 'neverContacted',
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
  _links: { self: link(`/api/organizations/${SAFRAN}`) },
}

const ADA = '0190a1c0-0000-7000-8000-000000000001'

const ada: Contact = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: ADA,
  revision: 1,
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'x',
  contactDetails: { email: 'ada@acme.test', phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: link(`/api/contacts/${ADA}`) },
}

const CAMPAIGN = '0190a1c0-0000-7000-8000-00000000ca00'

const relancePhp: Campaign = {
  id: CAMPAIGN,
  name: 'Relance PHP',
  channel: 'linkedIn',
  tags: ['#PHP'],
  targetedTags: ['#PHP', '#LINKEDIN'],
  message: 'Bonjour {firstName}',
  subject: null,
  messageMode: 'asIs',
  status: 'draft',
  author: { name: { firstName: 'Alan', lastName: 'Turing' }, email: null },
  progress: { processed: 0, dismissed: 0 },
  targeted: 40,
  startedAt: null,
  stoppedAt: null,
  endedAt: null,
  dailyCap: 30,
  processedToday: 0,
  _links: { self: link(`/api/campaigns/${CAMPAIGN}`) },
}

/** The API serves my account, what the shell reads, and each record at its path only. Anything else is an empty list. */
function theApiServes(me: Account, records: Record<string, unknown>) {
  theApi.mockImplementation(async (input) => {
    const pathname = pathOf(input)
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections') } },
      '/api/me/reminders': { enabled: false, minutesBefore: 10, _links: { self: link('/api/me/reminders') } },
      ...records,
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

const urlOf = (input: Parameters<typeof globalThis.fetch>[0]) =>
  new URL(input instanceof Request ? input.url : String(input), window.location.origin)

const pathOf = (input: Parameters<typeof globalThis.fetch>[0]) => urlOf(input).pathname

/** The paths read, each with its query. */
const addressesRead = () =>
  theApi.mock.calls.map(([input]) => {
    const { pathname, search } = urlOf(input)
    return pathname + search
  })

const A_PROSPECTOR = myAccount({ organizations: link('/api/organizations'), contacts: link('/api/contacts') })

describe('a record opened from a bookmark', () => {
  afterEach(() => theApi.mockReset())

  it('reads the organization at its path, by the id of its route', async () => {
    theApiServes(A_PROSPECTOR, { [`/api/organizations/${SAFRAN}`]: safran })

    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    expect(await screen.findByRole('heading', { name: 'Safran SA', level: 1 })).toBeInTheDocument()
  })

  it('reads the contact at its path, by the id of its route', async () => {
    theApiServes(A_PROSPECTOR, { [`/api/contacts/${ADA}`]: ada })

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByRole('heading', { name: 'Ada Lovelace', level: 1 })).toBeInTheDocument()
  })

  it('reads the campaign at its path, on my clock', async () => {
    theApiServes(A_PROSPECTOR, { [`/api/campaigns/${CAMPAIGN}`]: relancePhp })

    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByRole('heading', { name: 'Relance PHP', level: 1 })).toBeInTheDocument()
    expect(addressesRead()).toContain(
      `/api/campaigns/${CAMPAIGN}?timeZone=${encodeURIComponent(readerTimeZone())}`,
    )
  })

  it('says my role does not let me open a record the API refuses me, without a retry', async () => {
    theApiServes(A_PROSPECTOR, {})
    const served = theApi.getMockImplementation()
    theApi.mockImplementation(async (input, init) =>
      pathOf(input) === `/api/organizations/${SAFRAN}`
        ? Response.json({ title: 'Forbidden', status: 403, reason: 'roleNotAllowed' }, { status: 403 })
        : (served?.(input, init) ?? Response.error()),
    )

    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    expect(await screen.findByText('Votre rôle ne vous permet pas d’ouvrir cette page.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Réessayer' })).not.toBeInTheDocument()
  })
})
