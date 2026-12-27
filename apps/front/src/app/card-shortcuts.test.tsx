import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { Organization } from '@/features/organizations/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The shortcuts of an organization's or a contact's card, on the SPA's routes: L notes an exchange, P plans one. */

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

const SAFRAN = '0190a1c0-0000-7000-8000-00000000a001'
const ADA = '0190a1c0-0000-7000-8000-000000000001'

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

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
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: {
    self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' },
    exchanges: { href: `/api/organizations/${SAFRAN}/exchanges`, method: 'GET' },
  },
}

const ada: Contact = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: ADA,
  revision: 1,
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'x',
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: {
    self: { href: `/api/contacts/${ADA}`, method: 'GET' },
    exchanges: { href: `/api/contacts/${ADA}/exchanges`, method: 'GET' },
  },
}

const POST = (href: string) => ({ href, method: 'POST' })

type Offered = { note?: boolean; plan?: boolean }

/** A timeline with no exchange, which offers what is given. */
const aTimelineOffering = (path: string, { note = true, plan = true }: Offered) => ({
  items: [],
  toRedact: 0,
  _links: {
    self: { href: path, method: 'GET' },
    ...(note && { noteExchange: POST(path) }),
    ...(plan && { planExchange: POST(path) }),
  },
})

/** The API serves my account, Safran SA as given and Ada Lovelace, whose timelines offer what is given. */
function theApiAnswers(offered: Offered = {}, organization: Organization = safran) {
  theApi.mockImplementation(async (input) => {
    const url = new URL((input as Request).url)
    const read: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/me/connections': {
        connections: [],
        _links: { self: { href: '/api/me/connections', method: 'GET' } },
      },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: '/api/me/reminders', method: 'GET' } },
      },
      [`/api/organizations/${SAFRAN}`]: organization,
      [`/api/organizations/${SAFRAN}/exchanges`]: aTimelineOffering(
        `/api/organizations/${SAFRAN}/exchanges`,
        offered,
      ),
      [`/api/contacts/${ADA}`]: ada,
      [`/api/contacts/${ADA}/exchanges`]: aTimelineOffering(`/api/contacts/${ADA}/exchanges`, offered),
    }
    return Response.json(read[url.pathname] ?? { items: [], _links: {} })
  })
}

/** Long enough for a card's code and data to load on a busy runner, as under the mutation. */
const THE_CARD_LOADED_MS = 3_000

/** A card, once its heading shows. */
async function theCardOf(path: string, name: string) {
  await renderTheSpaAt(path)
  await screen.findByRole('heading', { name, level: 1 }, { timeout: THE_CARD_LOADED_MS })
}

describe('the shortcuts of a card', () => {
  afterEach(() => theApi.mockReset())

  it('opens « Noter un échange » for Safran SA on L, on its card', async () => {
    theApiAnswers()
    await theCardOf(`/organizations/${SAFRAN}`, 'Safran SA')

    await userEvent.keyboard('l')

    expect(await screen.findByRole('dialog', { name: 'Noter un échange' })).toHaveAccessibleDescription(
      'Un appel, un message ou un rendez-vous avec Safran SA.',
    )
  })

  it('closes « Noter un échange » on Escape, and leaves the card', async () => {
    theApiAnswers()
    await theCardOf(`/organizations/${SAFRAN}`, 'Safran SA')
    await userEvent.keyboard('l')
    await screen.findByRole('dialog', { name: 'Noter un échange' })

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(screen.getByRole('heading', { name: 'Safran SA', level: 1 })).toBeInTheDocument()
  })

  it('opens « Planifier » with Ada Lovelace on P, on her card', async () => {
    theApiAnswers()
    await theCardOf(`/contacts/${ADA}`, 'Ada Lovelace')

    await userEvent.keyboard('p')

    expect(await screen.findByRole('dialog', { name: 'Planifier' })).toHaveAccessibleDescription(
      /Ada Lovelace/,
    )
  })

  it.each([
    ['when the card does not offer to note an exchange', { note: false }, 'l'],
    ['held with Alt', {}, '{Alt>}l{/Alt}'],
    ['held with Ctrl', {}, '{Control>}l{/Control}'],
    ['held with ⌘', {}, '{Meta>}l{/Meta}'],
  ])('opens no exchange to note on L %s, and P still plans one', async (_, offered, keys) => {
    theApiAnswers(offered)
    await theCardOf(`/organizations/${SAFRAN}`, 'Safran SA')

    await userEvent.keyboard(keys)
    await userEvent.keyboard('p')

    expect(await screen.findByRole('dialog', { name: 'Planifier' })).toBeInTheDocument()
    expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument()
  })

  it('opens no exchange on an L typed in the palette open over the card', async () => {
    theApiAnswers()
    await theCardOf(`/organizations/${SAFRAN}`, 'Safran SA')

    await userEvent.keyboard('{Meta>}k{/Meta}l')

    expect(screen.getByRole('combobox')).toHaveValue('l')
    expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument()
  })

  it('opens no exchange on an L typed in a field of the card, and P still plans one once out of it', async () => {
    theApiAnswers()
    await theCardOf(`/organizations/${SAFRAN}`, 'Safran SA')
    const field = screen.getByRole('main').appendChild(document.createElement('input'))

    await userEvent.type(field, 'l')
    field.blur()
    await userEvent.keyboard('p')

    expect(field).toHaveValue('l')
    expect(await screen.findByRole('dialog', { name: 'Planifier' })).toBeInTheDocument()
    expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument()
  })

  it('opens no exchange on an L pressed in the help open over the card', async () => {
    theApiAnswers()
    await theCardOf(`/organizations/${SAFRAN}`, 'Safran SA')
    await userEvent.keyboard('?')

    await userEvent.keyboard('l')

    expect(screen.getByRole('dialog', { name: 'Raccourcis clavier' })).toBeInTheDocument()
    expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument()
  })

  it.each([
    [
      `/organizations/${SAFRAN}`,
      'Safran SA',
      ['Noter un échange L', 'Planifier un échange P', 'Noter une action à faire A'],
    ],
    [
      `/contacts/${ADA}`,
      'Ada Lovelace',
      ['Noter un échange L', 'Planifier un échange P', 'Noter une action à faire A'],
    ],
  ])('lists its keys in the help of %s', async (path, name, keys) => {
    theApiAnswers()
    await theCardOf(path, name)

    await userEvent.keyboard('?')

    const help = screen.getByRole('dialog', { name: 'Raccourcis clavier' })
    const ofThePage = within(help).getByRole('list', { name: 'Sur cette page' })
    expect(
      within(ofThePage)
        .getAllByRole('listitem')
        .map((line) => line.textContent),
    ).toEqual(keys)
  })
})

describe('the card of an organization that does not link its exchanges', () => {
  afterEach(() => theApi.mockReset())

  it('reads no timeline for the keys, and lists none of its own in the help', async () => {
    theApiAnswers({}, { ...safran, _links: { self: safran._links.self } })
    await theCardOf(`/organizations/${SAFRAN}`, 'Safran SA')

    await userEvent.keyboard('?')

    const help = screen.getByRole('dialog', { name: 'Raccourcis clavier' })
    expect(within(help).queryByRole('list', { name: 'Sur cette page' })).not.toBeInTheDocument()
    const read = theApi.mock.calls.map(([request]) =>
      request instanceof Request ? request.url : String(request),
    )
    expect(read.filter((url) => url.includes(`/api/organizations/${SAFRAN}/exchanges`))).toEqual([])
  })
})
