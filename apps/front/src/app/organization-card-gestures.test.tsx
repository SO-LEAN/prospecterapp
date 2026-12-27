import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Organization } from '@/features/organizations/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The gestures in an organization card's header, on the SPA's routes: « Noter », « Planifier » and « Action ». */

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

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: link('/api/me') },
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
  holdingId: null,
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: {
    self: link(`/api/organizations/${SAFRAN}`),
    exchanges: link(`/api/organizations/${SAFRAN}/exchanges`),
    toDos: link(`/api/organizations/${SAFRAN}/to-dos`),
  },
}

type Offered = { note?: boolean; plan?: boolean; toDo?: boolean }

/**
 * The API serves my account and Safran SA, with the links and the address given, whose timeline and to-dos offer the
 * gestures given.
 */
function theApiAnswers(
  { note = true, plan = true, toDo = true }: Offered = {},
  links: Partial<Organization['_links']> = {},
  address: Organization['address'] = null,
) {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL((input as Request).url)
    const exchanges = `/api/organizations/${SAFRAN}/exchanges`
    const toDos = `/api/organizations/${SAFRAN}/to-dos`
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections') } },
      '/api/me/reminders': { enabled: false, minutesBefore: 10, _links: { self: link('/api/me/reminders') } },
      '/api/me/day': { today: [], next: [], upcoming: 0, _links: { self: link('/api/me/day') } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      [`/api/organizations/${SAFRAN}`]: { ...safran, address, _links: { ...safran._links, ...links } },
      [exchanges]: {
        items: [],
        toRedact: 0,
        _links: {
          self: link(exchanges),
          ...(note && { noteExchange: link(exchanges, 'POST') }),
          ...(plan && { planExchange: link(exchanges, 'POST') }),
        },
      },
      [toDos]: { toDos: [], _links: { self: link(toDos), ...(toDo && { noteToDo: link(toDos, 'POST') }) } },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

/** The card's header, once the gestures its answers offer show. */
async function theHeader() {
  await renderTheSpaAt(`/organizations/${SAFRAN}`)
  await screen.findByRole('region', { name: 'Fil d’activité', busy: false })
  const heading = screen.getByRole('heading', { name: 'Safran SA', level: 1 })
  return heading.closest('header') as HTMLElement
}

/** A Monday morning of zone C's winter holidays, before zone A's and zone B's. */
const ONLY_ZONE_C_ON_HOLIDAY = new Date('2027-02-08T08:00')

describe('the gestures in an organization card’s header', () => {
  afterEach(() => {
    vi.useRealTimers()
    theApi.mockReset()
  })

  it('offers « Noter » first, then « Planifier » and « Action », each with its key', async () => {
    theApiAnswers()
    const header = await theHeader()

    for (const [name, key, shape] of [
      ['Noter', 'L', 'default'],
      ['Planifier', 'P', 'outline'],
      ['Action', 'A', 'outline'],
    ]) {
      const button = within(header).getByRole('button', { name: new RegExp(`^${name}`) })
      expect(button).toHaveAttribute('aria-keyshortcuts', key)
      expect(button).toHaveTextContent(`${name} ${key}`)
      expect(button).toHaveAttribute('data-variant', shape)
    }
  })

  it('opens « Nouvelle action à faire » on A', async () => {
    theApiAnswers()
    await theHeader()

    await userEvent.keyboard('a')

    const adding = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    expect(await within(adding).findByLabelText('Ce qu’il y a à faire')).toHaveFocus()
  })

  it('leaves A to the date picker open from « Planifier », which keeps « Nouvelle action à faire » closed', async () => {
    theApiAnswers()
    const header = await theHeader()
    await userEvent.click(within(header).getByRole('button', { name: 'Planifier' }))
    const planning = await screen.findByRole('dialog', { name: 'Planifier' })
    await userEvent.click(within(planning).getByLabelText(/^Quand/))
    await screen.findByRole('group', { name: 'Raccourcis' })

    await userEvent.keyboard('a')

    expect(screen.getByRole('group', { name: 'Raccourcis' })).toBeInTheDocument()
    expect(screen.queryByRole('dialog', { name: 'Nouvelle action à faire' })).not.toBeInTheDocument()
  })

  it('closes « Nouvelle action à faire » on Escape, and opens it again on A', async () => {
    theApiAnswers()
    await theHeader()
    await userEvent.keyboard('a')
    await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })

    await userEvent.keyboard('{Escape}')
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    await userEvent.keyboard('a')

    expect(await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })).toBeInTheDocument()
  })

  it('proposes the organization’s address as the place of a meeting planned from « Planifier »', async () => {
    theApiAnswers(
      {},
      {},
      { street: '2 boulevard du Général Martial Valin', postalCode: '75015', city: 'Paris', country: 'FR' },
    )
    const header = await theHeader()

    await userEvent.click(within(header).getByRole('button', { name: 'Planifier' }))
    const planning = await screen.findByRole('dialog', { name: 'Planifier' })
    await userEvent.click(within(planning).getByLabelText('Rendez-vous'))

    expect(within(planning).getByLabelText(/^Lieu/)).toHaveValue(
      '2 boulevard du Général Martial Valin, 75015 Paris, France',
    )
  })

  it('warns from « Planifier » that the organization’s school zone is on holiday on the day proposed', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(ONLY_ZONE_C_ON_HOLIDAY)
    theApiAnswers(
      {},
      {},
      { street: '2 boulevard du Général Martial Valin', postalCode: '75015', city: 'Paris', country: 'FR' },
    )
    const header = await theHeader()

    await userEvent.click(within(header).getByRole('button', { name: 'Planifier' }))
    const planning = await screen.findByRole('dialog', { name: 'Planifier' })

    expect(
      await within(planning).findByText('Paris est en zone C, en vacances d’hiver ce jour-là.'),
    ).toBeInTheDocument()
  })

  it('says nothing of school holidays from « Planifier » while the organization has no address', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(ONLY_ZONE_C_ON_HOLIDAY)
    theApiAnswers()
    const header = await theHeader()

    await userEvent.click(within(header).getByRole('button', { name: 'Planifier' }))
    const planning = await screen.findByRole('dialog', { name: 'Planifier' })

    expect(await within(planning).findByLabelText('Quand')).toBeInTheDocument()
    expect(within(planning).queryByText(/ce jour-là/)).not.toBeInTheDocument()
  })

  it.each([
    ['Noter', { note: false }, ['Planifier', 'Action']],
    ['Planifier', { plan: false }, ['Noter', 'Action']],
    ['Action', { toDo: false }, ['Noter', 'Planifier']],
  ])('leaves « %s » out when its link is not in the answer', async (_, offered, shown) => {
    theApiAnswers(offered)
    const header = await theHeader()

    await waitFor(() =>
      expect(
        within(header)
          .getAllByRole('button', { name: /^(Noter|Planifier|Action)/ })
          .map((button) => button.textContent?.trim().split(' ')[0]),
      ).toEqual(shown),
    )
  })
})

describe('the « … » menu in an organization card’s header', () => {
  afterEach(() => theApi.mockReset())

  it('holds « Arrêter de prospecter », which asks for a confirmation first', async () => {
    theApiAnswers({}, { stopProspecting: link(`/api/organizations/${SAFRAN}`, 'DELETE') })
    const header = await theHeader()
    expect(within(header).queryByRole('button', { name: 'Arrêter de prospecter' })).not.toBeInTheDocument()

    await userEvent.click(within(header).getByRole('button', { name: 'Autres actions' }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Arrêter de prospecter' }))

    const confirmation = await screen.findByRole('dialog', { name: /^Arrêter de prospecter Safran SA/ })
    expect(within(confirmation).getByRole('button', { name: 'Arrêter définitivement' })).toBeInTheDocument()
    expect(theApi.mock.calls.some(([request]) => (request as Request).method === 'DELETE')).toBe(false)
  })

  it('stops prospecting once confirmed, and goes back to the organizations', async () => {
    theApiAnswers({}, { stopProspecting: link(`/api/organizations/${SAFRAN}`, 'DELETE') })
    const router = await renderTheSpaAt(`/organizations/${SAFRAN}`)
    const header = (await screen.findByRole('heading', { name: 'Safran SA', level: 1 })).closest('header')

    await userEvent.click(within(header as HTMLElement).getByRole('button', { name: 'Autres actions' }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Arrêter de prospecter' }))
    await userEvent.click(await screen.findByRole('button', { name: 'Arrêter définitivement' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/organizations'))
    const stopping = theApi.mock.calls
      .map(([request]) => request as Request)
      .find(({ method }) => method === 'DELETE')
    expect(stopping && new URL(stopping.url).pathname).toBe(`/api/organizations/${SAFRAN}`)
  })

  it('holds « Mettre à jour depuis l’annuaire », which opens the comparison', async () => {
    theApiAnswers(
      {},
      {
        reviseFromDirectory: link(`/api/organizations/${SAFRAN}/directory-revision`, 'POST'),
        compareWithDirectory: link(`/api/organizations/${SAFRAN}/directory-comparison`),
        searchEstablishments: link(`/api/organizations/${SAFRAN}/establishments`),
      },
    )
    const header = await theHeader()

    await userEvent.click(within(header).getByRole('button', { name: 'Autres actions' }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Mettre à jour depuis l’annuaire' }))

    expect(
      await screen.findByRole('dialog', { name: 'Mettre à jour Safran SA depuis l’annuaire' }),
    ).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Arrêter de prospecter' })).not.toBeInTheDocument()
  })

  it('is left out while the card offers none of its gestures', async () => {
    theApiAnswers()
    const header = await theHeader()

    expect(within(header).queryByRole('button', { name: 'Autres actions' })).not.toBeInTheDocument()
  })
})
