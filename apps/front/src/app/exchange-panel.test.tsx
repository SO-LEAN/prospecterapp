import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { DayExchange } from '@/features/exchanges/my-day/queries'
import type { Exchange, ExchangeDetail } from '@/features/exchanges/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The exchange's panel, on the SPA's routes: the same on every page, its address naming the exchange it shows. */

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

const ADA = '0190a1c0-0000-7000-8000-000000000001'
const VIDEO_CALL = '0190a1c0-0000-7000-8000-000000000020'
const self = { href: `/api/exchanges/${VIDEO_CALL}`, method: 'GET' }

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const ada: Contact = {
  id: ADA,
  revision: 1,
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'x',
  contactDetails: { email: 'ada@acme.test', phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: {
    self: { href: `/api/contacts/${ADA}`, method: 'GET' },
    exchanges: { href: `/api/contacts/${ADA}/exchanges`, method: 'GET' },
  },
}

const theVideoCall: Exchange = {
  id: VIDEO_CALL,
  channel: 'videoCall',
  direction: 'outbound',
  canceller: null,
  occurredAt: '2026-11-20T14:00:00+01:00',
  status: 'planned',
  durationInMinutes: 30,
  text: 'Présenter la démonstration',
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [],
  attachmentCount: 0,
  contactToAttach: false,
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self, markDone: { href: `${self.href}/done`, method: 'POST' } },
}

const itsDetail: ExchangeDetail = {
  ...theVideoCall,
  revision: 1,
  interlocutor: { kind: 'person', id: ADA, name: 'Ada Lovelace', presence: 'present' },
  place: null,
  link: 'https://meet.test/ada',
  linkAwaited: false,
  phoneNumber: null,
  noted: { at: '2026-11-13T09:00:00+01:00', by: { name: { firstName: 'Grace', lastName: 'Hopper' } } },
  corrected: null,
  redacted: null,
  attachments: [],
  hiddenAttachments: 0,
  _links: {
    self,
    interlocutor: { href: `/api/contacts/${ADA}`, method: 'GET' },
    markDone: { href: `${self.href}/done`, method: 'POST' },
  },
}

/** The video call to come, as my day, what I have to process and my calendar list it. */
const theVideoCallOfMyDay: DayExchange = {
  exchange: theVideoCall,
  interlocutor: itsDetail.interlocutor,
  organization: null,
}

const nothingYet = {
  stats: {},
  markers: [],
  items: [],
  toDos: [],
  contactsToAttach: [],
  late: [],
  _links: {},
}

/**
 * The API serves my account, Ada, her timeline with the video call to come, and the call's detail. My day, what I have
 * to process and my calendar hold nothing but what the test gives them.
 */
function theApiAnswers(lists: Record<string, unknown> = {}) {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const answers: Record<string, unknown> = {
      ...lists,
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: {} },
      [`/api/contacts/${ADA}`]: ada,
      [`/api/contacts/${ADA}/upcoming-exchanges`]: { items: [theVideoCall], _links: {} },
      [`/api/exchanges/${VIDEO_CALL}`]: itsDetail,
    }
    return Response.json(answers[pathname] ?? nothingYet)
  })
}

beforeEach(() => theApiAnswers())

afterEach(() => {
  theApi.mockReset()
})

describe('the exchange’s panel', () => {
  it('opens an exchange of a card’s timeline, its address naming it', async () => {
    const router = await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('button', { name: /Visio/ }))

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    expect(router.state.location.pathname).toBe(`/contacts/${ADA}`)
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL }))
  })

  it('opens it on its report from its line’s « Fait », its address saying so', async () => {
    const router = await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('button', { name: 'Fait' }))

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByLabelText(/Ce qui s’est dit/)).toHaveValue('Présenter la démonstration')
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL, on: 'report' }))
  })

  it('opens the exchange its address names over any page, with its contact, leading to their card', async () => {
    await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    const theContact = within(panel).getByRole('region', { name: 'Le contact' })
    expect(await within(theContact).findByText('Ada Lovelace')).toBeInTheDocument()
    expect(within(panel).getByRole('link', { name: 'Ouvrir la fiche' })).toHaveAttribute(
      'href',
      `/contacts/${ADA}`,
    )
  })

  it('closes by Échap, the page left as it was, its address without the exchange nor what it opened on', async () => {
    const router = await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}&on=report`)
    await screen.findByRole('dialog', { name: 'Échange' })

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Échange' })).not.toBeInTheDocument())
    expect(router.state.location.pathname).toBe('/organizations')
    expect(router.state.location.search).not.toHaveProperty('exchange')
    expect(router.state.location.search).not.toHaveProperty('on')
  })

  it('does not show the contact again over their own card', async () => {
    await renderTheSpaAt(`/contacts/${ADA}?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    expect(within(panel).queryByRole('region', { name: 'Le contact' })).not.toBeInTheDocument()
    expect(within(panel).queryByRole('link', { name: 'Ouvrir la fiche' })).not.toBeInTheDocument()
  })

  it('opens an exchange of my day on « Aujourd’hui », its address naming it', async () => {
    theApiAnswers({ '/api/me/day': { today: [], next: [theVideoCallOfMyDay], _links: {} } })
    const router = await renderTheSpaAt('/')

    await userEvent.click(await screen.findByRole('button', { name: /Ada Lovelace/ }))

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL }))
  })

  it('opens an exchange to process on its report from its « Fait », its address saying so', async () => {
    theApiAnswers({
      '/api/me/exchanges-to-process': { ...nothingYet, items: [theVideoCallOfMyDay] },
      '/api/me/day': { today: [], next: [], _links: {} },
    })
    const router = await renderTheSpaAt('/')

    await userEvent.click(await screen.findByRole('button', { name: 'Fait' }))

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByLabelText(/Ce qui s’est dit/)).toHaveValue('Présenter la démonstration')
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL, on: 'report' }))
  })

  it('opens an exchange of my calendar, its address naming it beside the view and the day', async () => {
    theApiAnswers({ '/api/me/calendar': { ...nothingYet, items: [theVideoCallOfMyDay] } })
    const router = await renderTheSpaAt('/calendar?view=week&date=2026-11-20')

    await userEvent.click(await screen.findByRole('button', { name: /Visio avec Ada Lovelace/ }))

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    await waitFor(() =>
      expect(router.state.location.search).toEqual({
        view: 'week',
        date: '2026-11-20',
        exchange: VIDEO_CALL,
      }),
    )
  })
})
