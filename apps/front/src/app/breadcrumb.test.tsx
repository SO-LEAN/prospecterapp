import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Campaign } from '@/features/campaigns/queries'
import type { Contact } from '@/features/contacts/queries'
import type { Organization } from '@/features/organizations/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * The top bar's breadcrumb on a record's card, on the SPA's routes: it names the record after its list, and leads back
 * to that list.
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

const link = (href: string, method = 'GET') => ({ href, method })

const myAccount: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: {
    self: link('/api/me'),
    organizations: link('/api/organizations'),
    contacts: link('/api/contacts'),
    campaigns: link('/api/campaigns'),
  },
}

const MOSAIK = '0190a1c0-0000-7000-8000-00000000b001'

const atelierMosaik: Organization = {
  id: MOSAIK,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'Atelier Mosaïk',
  legalIdentity: { corporateName: 'Atelier Mosaïk' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  holdingId: null,
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: { self: link(`/api/organizations/${MOSAIK}`) },
}

const PAULINE = '0190a1c0-0000-7000-8000-000000000001'

const paulineWendling: Contact = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: PAULINE,
  revision: 1,
  name: { firstName: 'Pauline', lastName: 'Wendling' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'x',
  contactDetails: { email: 'pauline@mosaik.test', phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: link(`/api/contacts/${PAULINE}`) },
}

const AUTUMN = '0190a1c0-0000-7000-8000-00000000ca00'

const relanceAutomne: Campaign = {
  id: AUTUMN,
  name: 'Relance automne',
  channel: 'linkedIn',
  tags: ['#PHP'],
  targetedTags: ['#PHP'],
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
  _links: { self: link(`/api/campaigns/${AUTUMN}`) },
}

/** The API serves my account, what the shell reads, and each record at its path only. Anything else is an empty list. */
function theApiServes(records: Record<string, unknown>) {
  theApi.mockImplementation(async (input) => {
    const answers: Record<string, unknown> = {
      '/api/me': myAccount,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections') } },
      '/api/me/reminders': { enabled: false, minutesBefore: 10, _links: { self: link('/api/me/reminders') } },
      ...records,
    }
    return Response.json(answers[pathOf(input)] ?? { items: [], _links: {} })
  })
}

const pathOf = (input: Parameters<typeof globalThis.fetch>[0]) =>
  new URL(input instanceof Request ? input.url : String(input), window.location.origin).pathname

/** The breadcrumb, once the card of the record with this name shows. */
async function theBreadcrumbOnceTheCardShows(name: string) {
  await screen.findByRole('heading', { name, level: 1 })
  return screen.getByRole('navigation', { name: "Fil d'Ariane" })
}

/** The card's own « ← Retour », a link when the card has no history before it. The breadcrumb took its place. */
const theBackButton = () => screen.queryByRole('link', { name: 'Retour' })

describe("a card's breadcrumb", () => {
  afterEach(() => theApi.mockReset())

  it("names the organization shown after its list, the organization's name being the current page", async () => {
    theApiServes({ [`/api/organizations/${MOSAIK}`]: atelierMosaik })

    await renderTheSpaAt(`/organizations/${MOSAIK}`)

    const breadcrumb = await theBreadcrumbOnceTheCardShows('Atelier Mosaïk')
    expect(within(breadcrumb).getByText('Atelier Mosaïk')).toHaveAttribute('aria-current', 'page')
    expect(breadcrumb).toHaveTextContent(/^OrganisationsAtelier Mosaïk$/)
    const theList = within(breadcrumb).getByRole('link', { name: 'Organisations' })
    expect(theList).toHaveAttribute('href', '/organizations')
    expect(theList).not.toHaveAttribute('aria-current')
    expect(theBackButton()).not.toBeInTheDocument()
  })

  it('names the contact shown after their list, and leads back to it', async () => {
    theApiServes({ [`/api/contacts/${PAULINE}`]: paulineWendling })

    await renderTheSpaAt(`/contacts/${PAULINE}`)

    const breadcrumb = await theBreadcrumbOnceTheCardShows('Pauline Wendling')
    expect(breadcrumb).toHaveTextContent(/^ContactsPauline Wendling$/)
    expect(within(breadcrumb).getByText('Pauline Wendling')).toHaveAttribute('aria-current', 'page')
    expect(within(breadcrumb).getByRole('link', { name: 'Contacts' })).toHaveAttribute('href', '/contacts')
    expect(theBackButton()).not.toBeInTheDocument()
  })

  it('names the campaign shown after its list, and leads back to it', async () => {
    theApiServes({ [`/api/campaigns/${AUTUMN}`]: relanceAutomne })

    await renderTheSpaAt(`/campaigns/${AUTUMN}`)

    const breadcrumb = await theBreadcrumbOnceTheCardShows('Relance automne')
    expect(breadcrumb).toHaveTextContent(/^CampagnesRelance automne$/)
    expect(within(breadcrumb).getByText('Relance automne')).toHaveAttribute('aria-current', 'page')
    expect(within(breadcrumb).getByRole('link', { name: 'Campagnes' })).toHaveAttribute('href', '/campaigns')
    expect(theBackButton()).not.toBeInTheDocument()
  })

  it('goes back to the list I came from, with its search', async () => {
    theApiServes({ [`/api/organizations/${MOSAIK}`]: atelierMosaik })
    const router = await renderTheSpaAt('/organizations?q=mosa')
    await router.navigate({ to: '/organizations/$organizationId', params: { organizationId: MOSAIK } })

    const breadcrumb = await theBreadcrumbOnceTheCardShows('Atelier Mosaïk')
    await userEvent.click(within(breadcrumb).getByRole('link', { name: 'Organisations' }))

    expect(await screen.findByRole('searchbox')).toHaveValue('mosa')
    expect(router.history.location.state.__TSR_index).toBe(0)
    expect(screen.getByRole('navigation', { name: "Fil d'Ariane" })).toHaveTextContent(/^Organisations$/)
  })

  it('goes back to the list I came from, however far in the history the list is', async () => {
    theApiServes({ [`/api/organizations/${MOSAIK}`]: atelierMosaik })
    const router = await renderTheSpaAt('/campaigns')
    await router.navigate({ to: '/organizations', search: { q: 'mosa' } })
    await router.navigate({ to: '/organizations/$organizationId', params: { organizationId: MOSAIK } })

    const breadcrumb = await theBreadcrumbOnceTheCardShows('Atelier Mosaïk')
    await userEvent.click(within(breadcrumb).getByRole('link', { name: 'Organisations' }))

    expect(await screen.findByRole('searchbox')).toHaveValue('mosa')
    expect(router.history.location.state.__TSR_index).toBe(1)
  })

  it('opens the list when the card was opened from a link, without history before it', async () => {
    theApiServes({ [`/api/contacts/${PAULINE}`]: paulineWendling })
    const router = await renderTheSpaAt(`/contacts/${PAULINE}`)

    const breadcrumb = await theBreadcrumbOnceTheCardShows('Pauline Wendling')
    await userEvent.click(within(breadcrumb).getByRole('link', { name: 'Contacts' }))

    expect(await screen.findByRole('heading', { name: 'Contacts', level: 1 })).toBeInTheDocument()
    expect(router.history.location.pathname).toBe('/contacts')
    expect(router.history.location.state.__TSR_index).toBe(1)
  })

  it('opens the list when I came to the card from another page', async () => {
    theApiServes({ [`/api/organizations/${MOSAIK}`]: atelierMosaik })
    const router = await renderTheSpaAt('/campaigns')
    await router.navigate({ to: '/organizations/$organizationId', params: { organizationId: MOSAIK } })

    const breadcrumb = await theBreadcrumbOnceTheCardShows('Atelier Mosaïk')
    await userEvent.click(within(breadcrumb).getByRole('link', { name: 'Organisations' }))

    expect(await screen.findByRole('searchbox')).toHaveValue('')
    expect(router.history.location.pathname).toBe('/organizations')
    expect(router.history.location.state.__TSR_index).toBe(2)
  })

  it.each(['Control', 'Meta', 'Shift', 'Alt'])(
    'leaves the card shown when I open the list in a new tab or window, with %s',
    async (key) => {
      theApiServes({ [`/api/organizations/${MOSAIK}`]: atelierMosaik })
      const router = await renderTheSpaAt('/organizations?q=mosa')
      await router.navigate({ to: '/organizations/$organizationId', params: { organizationId: MOSAIK } })

      const breadcrumb = await theBreadcrumbOnceTheCardShows('Atelier Mosaïk')
      const user = userEvent.setup()
      await user.keyboard(`{${key}>}`)
      await user.click(within(breadcrumb).getByRole('link', { name: 'Organisations' }))
      await user.keyboard(`{/${key}}`)

      expect(router.history.location.pathname).toBe(`/organizations/${MOSAIK}`)
    },
  )
})
