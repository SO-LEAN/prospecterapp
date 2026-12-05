import { screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Campaign } from '@/features/campaigns/queries'
import type { Contact } from '@/features/contacts/queries'
import type { Organization } from '@/features/organizations/queries'
import { readerTimeZone } from '@/shared/lib/time-zone'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * A record opened from a bookmark or a reload, on the SPA's routes: no result gives its address, so the SPA reads it
 * through the template my account gives (ADR 0251). The templates here name paths the SPA cannot guess.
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
const template = (href: string) => ({ href, method: 'GET', templated: true as const })

const myAccount = (links: Partial<Account['_links']>): Account => ({
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: { self: link('/api/me'), ...links },
})

const safran: Organization = {
  id: SAFRAN,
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
  _links: { self: link(`/api/prospected/${SAFRAN}`) },
}

const ADA = '0190a1c0-0000-7000-8000-000000000001'

const ada: Contact = {
  id: ADA,
  revision: 1,
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'x',
  contactDetails: { email: 'ada@acme.test', phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: link(`/api/people/${ADA}`) },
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
  _links: { self: link(`/api/team-campaigns/${CAMPAIGN}`) },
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

const pathsRead = () => theApi.mock.calls.map(([input]) => pathOf(input))

/** The paths read, each with its query. */
const addressesRead = () =>
  theApi.mock.calls.map(([input]) => {
    const { pathname, search } = urlOf(input)
    return pathname + search
  })

describe('a record opened from a bookmark', () => {
  afterEach(() => theApi.mockReset())

  it('reads the organization at the address my account’s template gives', async () => {
    theApiServes(myAccount({ organization: template('/api/prospected/{id}') }), {
      [`/api/prospected/${SAFRAN}`]: safran,
    })

    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    expect(await screen.findByRole('heading', { name: 'Safran SA', level: 1 })).toBeInTheDocument()
    expect(pathsRead()).not.toContain(`/api/organizations/${SAFRAN}`)
  })

  it('reads the contact at the address my account’s template gives', async () => {
    theApiServes(myAccount({ contact: template('/api/people/{id}') }), { [`/api/people/${ADA}`]: ada })

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByRole('heading', { name: 'Ada Lovelace', level: 1 })).toBeInTheDocument()
    expect(pathsRead()).not.toContain(`/api/contacts/${ADA}`)
  })

  it('reads the campaign at the address my account’s template gives, on my clock', async () => {
    theApiServes(myAccount({ campaign: template('/api/team-campaigns/{id}{?timeZone}') }), {
      [`/api/team-campaigns/${CAMPAIGN}`]: relancePhp,
    })

    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByRole('heading', { name: 'Relance PHP', level: 1 })).toBeInTheDocument()
    expect(addressesRead()).toContain(
      `/api/team-campaigns/${CAMPAIGN}?timeZone=${encodeURIComponent(readerTimeZone())}`,
    )
  })

  it('says my role does not let me open a record my account gives no template for, and reads it nowhere', async () => {
    theApiServes(myAccount({}), { [`/api/organizations/${SAFRAN}`]: safran })

    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    expect(await screen.findByText('Votre rôle ne vous permet pas d’ouvrir cette page.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Réessayer' })).not.toBeInTheDocument()
    expect(pathsRead()).toEqual(expect.not.arrayContaining([expect.stringMatching(SAFRAN)]))
  })
})
