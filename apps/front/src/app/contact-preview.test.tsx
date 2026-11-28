import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { ContactInList } from '@/features/contacts/queries'
import type { Exchange } from '@/features/exchanges/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** A contact's preview beside the contacts list, on the SPA's routes. */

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

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'
const JULIE = '0190a1c0-0000-7000-8000-000000000008'

const me: Account = {
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const aContact = (id: string, firstName: string, lastName: string, jobTitle: string): ContactInList => ({
  id,
  name: { firstName, lastName },
  title: 'x',
  jobTitle,
  contactDetails: { email: null, phoneNumber: null, links: [] },
  masked: false,
  organizations: [],
  tags: { own: [], inherited: [], automatic: [] },
  contact: { href: `/api/contacts/${id}`, method: 'GET' },
})

const nicolas = aContact(NICOLAS, 'Nicolas', 'Bonnet', 'Engineering Manager')
const julie = aContact(JULIE, 'Julie', 'Martin', 'CTO')

const aCallWithNicolas: Exchange = {
  id: '0190a1c0-0000-7000-8000-000000000030',
  channel: 'call',
  direction: 'outbound',
  canceller: null,
  occurredAt: '2026-11-16T14:00:00+00:00',
  status: 'done',
  durationInMinutes: null,
  text: null,
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [],
  attachmentCount: 0,
  contactToAttach: false,
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self: { href: '/api/exchanges/0190a1c0-0000-7000-8000-000000000030', method: 'GET' } },
}

/** The paths the SPA asked the API for. */
function theApiAnswers() {
  const asked: string[] = []
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input))
    asked.push(url.pathname)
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
      '/api/me/day': { today: [], next: [], _links: { self: { href: '/api/me/day', method: 'GET' } } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/contacts': {
        items: [nicolas, julie],
        _links: {
          self: { href: '/api/contacts', method: 'GET' },
          search: { href: '/api/contacts', method: 'GET' },
        },
      },
      [`/api/contacts/${NICOLAS}/exchanges`]: {
        items: [aCallWithNicolas],
        _links: { self: { href: `/api/contacts/${NICOLAS}/exchanges`, method: 'GET' } },
      },
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
  return asked
}

const rowOf = (name: string) => screen.getByRole('link', { name }).closest('tr') as HTMLElement

describe("a contact's preview beside the contacts list", () => {
  afterEach(() => theApi.mockReset())

  it('opens on a click on their row, with their exchanges read then, the list kept as searched', async () => {
    const asked = theApiAnswers()
    const router = await renderTheSpaAt('/contacts?q=bo')
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })
    expect(asked).not.toContain(`/api/contacts/${NICOLAS}/exchanges`)

    await userEvent.click(within(rowOf('Nicolas Bonnet')).getByText('Engineering Manager'))

    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })
    const last = await within(preview).findByRole('region', { name: 'Derniers échanges' })
    expect(within(last).getByText('lun. 16 nov. · 14h00')).toBeInTheDocument()
    expect(screen.getByRole('searchbox')).toHaveValue('bo')
    expect(router.state.location.search).toEqual({ q: 'bo', tags: '' })
    expect(rowOf('Julie Martin')).toBeInTheDocument()
  })

  it('moves to the next contact with the down arrow, then opens their card with Enter', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })

    await userEvent.keyboard('{ArrowDown}')

    expect(await screen.findByRole('complementary', { name: 'Aperçu de Julie Martin' })).toBeInTheDocument()
    await userEvent.keyboard('{Enter}')
    await waitFor(() => expect(router.state.location.pathname).toBe(`/contacts/${JULIE}`))
  })

  it('closes with Escape', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })

    await userEvent.keyboard('{Escape}')

    expect(screen.queryByRole('complementary', { name: /^Aperçu/ })).not.toBeInTheDocument()
  })

  it('closes with its cross', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })

    await userEvent.click(within(preview).getByRole('button', { name: 'Fermer l’aperçu' }))

    expect(screen.queryByRole('complementary', { name: /^Aperçu/ })).not.toBeInTheDocument()
  })
})
