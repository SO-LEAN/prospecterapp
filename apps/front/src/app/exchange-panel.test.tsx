import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { DayExchange } from '@/features/exchanges/my-day/queries'
import type { Exchange, ExchangeDetail } from '@/features/exchanges/queries'
import type { Organization } from '@/features/organizations/queries'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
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
const ACME = '0190a1c0-0000-7000-8000-00000000ac00'
const BETA = '0190a1c0-0000-7000-8000-00000000be00'
const GRACE = '0190a1c0-0000-7000-8000-000000000002'
const AUDIT = '0190a1c0-0000-7000-8000-0000000000a1'
const TMA = '0190a1c0-0000-7000-8000-0000000000a2'
const self = { href: `/api/exchanges/${VIDEO_CALL}`, method: 'GET' }

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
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
  contactDetails: { email: 'ada@acme.test', phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: {
    self: { href: `/api/contacts/${ADA}`, method: 'GET' },
    exchanges: { href: `/api/contacts/${ADA}/exchanges`, method: 'GET' },
  },
}

const acme: Organization = {
  id: ACME,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'ACME',
  legalIdentity: { corporateName: 'ACME' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  holdingId: null,
  createdByAnAI: false,
  createdAt: '2026-11-17T09:00:00+00:00',
  modifiedAt: '2026-11-17T09:00:00+00:00',
  _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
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
  opportunities: [],
  _links: {
    self,
    interlocutor: { href: `/api/contacts/${ADA}`, method: 'GET' },
    markDone: { href: `${self.href}/done`, method: 'POST' },
  },
}

/** The same video call, with the organization ACME itself. */
const theVideoCallWithAcme: ExchangeDetail = {
  ...itsDetail,
  interlocutor: { kind: 'organization', id: ACME, name: 'ACME', presence: null },
  _links: { ...itsDetail._links, interlocutor: { href: `/api/organizations/${ACME}`, method: 'GET' } },
}

/** The video call to come, as my day, what I have to process and my calendar list it. */
const theVideoCallOfMyDay: DayExchange = {
  exchange: theVideoCall,
  interlocutor: itsDetail.interlocutor,
  organization: null,
}

const nothingYet = {
  stats: { leadingRegions: [], exchangesByMonth: [], opportunities: NO_OPPORTUNITY_FIGURES },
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
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: {} },
      [`/api/contacts/${ADA}`]: ada,
      [`/api/contacts/${ADA}/upcoming-exchanges`]: { items: [theVideoCall], _links: {} },
      [`/api/exchanges/${VIDEO_CALL}`]: itsDetail,
      ...lists,
    }
    return Response.json(answers[pathname] ?? nothingYet)
  })
}

beforeEach(() => theApiAnswers())

afterEach(() => {
  theApi.mockReset()
  vi.restoreAllMocks()
})

/** Spies on the window's scrolls from now on, which jsdom does not implement. */
function theWindowScrolls() {
  return vi.spyOn(window, 'scrollTo').mockImplementation(() => undefined)
}

/** The window scrolls, as far as jsdom can tell: it does not lay the page out. */
function iScrollTheWindowTo(top: number) {
  vi.spyOn(window, 'scrollY', 'get').mockReturnValue(top)
  document.dispatchEvent(new Event('scroll'))
}

/**
 * The API serves my account, Ada, ACME and the exchange given, which offers to open an opportunity. It keeps the
 * commands sent, and opens what it is sent. It never answers the addresses left pending.
 */
function theApiOpensAnOpportunityFrom(detail: ExchangeDetail, pending: string[] = []) {
  const sent: Array<{ path: string; body: unknown }> = []
  const answers: Record<string, unknown> = {
    '/api/me': me,
    '/api/me/connections': { connections: [], _links: {} },
    [`/api/contacts/${ADA}`]: ada,
    [`/api/organizations/${ACME}`]: acme,
    [`/api/exchanges/${VIDEO_CALL}`]: {
      ...detail,
      _links: { ...detail._links, openOpportunity: { href: '/api/opportunities', method: 'POST' } },
    },
  }
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (pending.includes(pathname)) return new Promise<Response>(() => {})
    if (request.method === 'POST') {
      sent.push({ path: pathname, body: await request.json() })
      return Response.json({ name: 'Migration cloud' }, { status: 201 })
    }
    return Response.json(answers[pathname] ?? nothingYet)
  })
  return sent
}

describe('the exchange’s panel', () => {
  it('opens an exchange of a card’s timeline, its address naming it', async () => {
    const router = await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('button', { name: /Visio/ }))

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    expect(router.state.location.pathname).toBe(`/contacts/${ADA}`)
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL }))
  })

  it('leaves the card where I scrolled it when it opens an exchange of its timeline', async () => {
    const router = await renderTheSpaAt(`/contacts/${ADA}`)
    const line = await screen.findByRole('button', { name: /Visio/ })
    iScrollTheWindowTo(1200)
    const scrolls = theWindowScrolls()

    await userEvent.click(line)

    await screen.findByRole('dialog', { name: 'Échange' })
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL }))
    expect(scrolls).not.toHaveBeenCalled()
  })

  it('closes over the card where I scrolled it, its focus back on the exchange I opened', async () => {
    await renderTheSpaAt(`/contacts/${ADA}`)
    const line = await screen.findByRole('button', { name: /Visio/ })
    iScrollTheWindowTo(1200)
    await userEvent.click(line)
    await screen.findByRole('dialog', { name: 'Échange' })
    const scrolls = theWindowScrolls()
    const focus = vi.spyOn(line, 'focus')

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Échange' })).not.toBeInTheDocument())
    await waitFor(() => expect(line).toHaveFocus())
    expect(focus).toHaveBeenCalledWith({ preventScroll: true })
    expect(scrolls).not.toHaveBeenCalled()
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
    expect(within(theContact).queryByRole('heading', { name: 'Derniers échanges' })).not.toBeInTheDocument()
    expect(within(panel).getByRole('link', { name: 'Ouvrir la fiche' })).toHaveAttribute(
      'href',
      `/contacts/${ADA}`,
    )
  })

  it('closes on Échap, leaving the page as it was and its address without the exchange or what it opened on', async () => {
    const router = await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}&on=report`)
    await screen.findByRole('dialog', { name: 'Échange' })

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Échange' })).not.toBeInTheDocument())
    expect(router.state.location.pathname).toBe('/organizations')
    expect(router.state.location.search).not.toHaveProperty('exchange')
    expect(router.state.location.search).not.toHaveProperty('on')
  })

  it('closes on a click outside, leaving the page as it was and its address without the exchange or what it opened on', async () => {
    const router = await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}&on=report`)
    await screen.findByRole('dialog', { name: 'Échange' })

    await userEvent.click(document.querySelector('[data-slot="sheet-overlay"]') as HTMLElement)

    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Échange' })).not.toBeInTheDocument())
    expect(router.state.location.pathname).toBe('/organizations')
    expect(router.state.location.search).not.toHaveProperty('exchange')
    expect(router.state.location.search).not.toHaveProperty('on')
  })

  it('opens on the exchange itself when its address names something else to open on', async () => {
    const router = await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}&on=anything`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    expect(within(panel).queryByLabelText(/Ce qui s’est dit/)).not.toBeInTheDocument()
    expect(router.state.location.search).toEqual({ q: '', tags: '', view: 'list', exchange: VIDEO_CALL })
  })

  it('shows the contact’s last three exchanges only', async () => {
    const past = ['Premier', 'Deuxième', 'Troisième', 'Quatrième'].map((text, index) => ({
      ...theVideoCall,
      id: `0190a1c0-0000-7000-8000-00000000003${index}`,
      status: 'done',
      text: `${text} appel`,
      _links: { self: { href: `/api/exchanges/0190a1c0-0000-7000-8000-00000000003${index}`, method: 'GET' } },
    }))
    theApiAnswers({ [`/api/contacts/${ADA}/exchanges`]: { items: past, _links: {} } })
    await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}`)

    const theContact = within(await screen.findByRole('region', { name: 'Le contact' }))
    expect(await theContact.findByText('Troisième appel')).toBeInTheDocument()
    expect(theContact.getByRole('heading', { name: 'Derniers échanges' })).toBeInTheDocument()
    expect(theContact.getByText('Premier appel')).toBeInTheDocument()
    expect(theContact.queryByText('Quatrième appel')).not.toBeInTheDocument()
  })

  it('leaves a past planned call that nobody handled out of the contact’s last exchanges', async () => {
    const exchange = (index: number, status: string, text: string) => ({
      ...theVideoCall,
      id: `0190a1c0-0000-7000-8000-00000000004${index}`,
      status,
      text,
      _links: { self: { href: `/api/exchanges/0190a1c0-0000-7000-8000-00000000004${index}`, method: 'GET' } },
    })
    const past = [
      exchange(0, 'planned', 'Appel à traiter'),
      exchange(1, 'done', 'Premier appel'),
      exchange(2, 'done', 'Deuxième appel'),
      exchange(3, 'done', 'Troisième appel'),
    ]
    theApiAnswers({ [`/api/contacts/${ADA}/exchanges`]: { items: past, _links: {} } })
    await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}`)

    const theContact = within(await screen.findByRole('region', { name: 'Le contact' }))
    expect(await theContact.findByText('Troisième appel')).toBeInTheDocument()
    expect(theContact.getByText('Premier appel')).toBeInTheDocument()
    expect(theContact.queryByText('Appel à traiter')).not.toBeInTheDocument()
  })

  it('shows the whole message of the exchange opened on « Aujourd’hui », its line breaks kept', async () => {
    const message =
      'Bonjour,\n\nVoici le cahier des charges : https://exemple.test/un/tres/long/chemin\n\nCordialement'
    theApiAnswers({ [`/api/exchanges/${VIDEO_CALL}`]: { ...itsDetail, text: message } })
    await renderTheSpaAt(`/?exchange=${VIDEO_CALL}`)

    const panel = within(await screen.findByRole('dialog', { name: 'Échange' }))
    const shown = await panel.findByText(
      (_, element) =>
        element?.tagName === 'P' && element.textContent === message && !element.closest('section'),
    )
    expect(shown).toHaveClass('whitespace-pre-wrap', 'break-words')
    expect(shown).not.toHaveClass('line-clamp-2')
  })

  it('shows the whole message of the contact’s last exchanges on « Aujourd’hui », its line breaks kept', async () => {
    const message =
      'Bonjour,\n\nVoici le cahier des charges : https://exemple.test/un/tres/long/chemin\n\nCordialement'
    const anEmail = {
      ...theVideoCall,
      id: '0190a1c0-0000-7000-8000-000000000030',
      channel: 'email',
      direction: 'inbound',
      status: 'done',
      text: message,
      _links: { self: { href: '/api/exchanges/0190a1c0-0000-7000-8000-000000000030', method: 'GET' } },
    }
    theApiAnswers({ [`/api/contacts/${ADA}/exchanges`]: { items: [anEmail], _links: {} } })
    await renderTheSpaAt(`/?exchange=${VIDEO_CALL}`)

    const theContact = within(await screen.findByRole('region', { name: 'Le contact' }))
    const shown = await theContact.findByText(
      (_, element) => element?.tagName === 'P' && element.textContent === message,
    )
    expect(shown).toHaveClass('whitespace-pre-wrap', 'break-words')
    expect(shown).not.toHaveClass('line-clamp-2')
  })

  it('closes over the calendar, which keeps its view and its day', async () => {
    const router = await renderTheSpaAt(`/calendar?view=week&date=2026-11-20&exchange=${VIDEO_CALL}`)
    await screen.findByRole('dialog', { name: 'Échange' })

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Échange' })).not.toBeInTheDocument())
    expect(router.state.location.search).toEqual({ view: 'week', date: '2026-11-20' })
  })

  it('leaves no step back to the exchange once closed: the back button returns to before it opened', async () => {
    const router = await renderTheSpaAt(`/organizations?q=acme`)
    await router.navigate({ to: '/contacts/$contactId', params: { contactId: ADA } })
    await userEvent.click(await screen.findByRole('button', { name: /Visio/ }))
    await screen.findByRole('dialog', { name: 'Échange' })
    await userEvent.keyboard('{Escape}')
    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Échange' })).not.toBeInTheDocument())

    router.history.back()

    await waitFor(() => expect(router.state.location.pathname).toBe(`/contacts/${ADA}`))
    await waitFor(() => expect(router.state.location.search).toEqual({}))
  })

  it('leads to the contact’s card over another contact’s card', async () => {
    theApiAnswers({
      [`/api/contacts/${GRACE}`]: { ...ada, id: GRACE, name: { firstName: 'Grace', lastName: 'Hopper' } },
    })
    await renderTheSpaAt(`/contacts/${GRACE}?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByRole('link', { name: 'Ouvrir la fiche' })).toHaveAttribute(
      'href',
      `/contacts/${ADA}`,
    )
  })

  it('leads to the organization’s card over another organization’s card', async () => {
    theApiAnswers({
      [`/api/organizations/${BETA}`]: {
        ...acme,
        id: BETA,
        name: 'Beta',
        legalIdentity: { corporateName: 'Beta' },
      },
      [`/api/exchanges/${VIDEO_CALL}`]: theVideoCallWithAcme,
    })
    await renderTheSpaAt(`/organizations/${BETA}?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByRole('link', { name: 'Ouvrir la fiche' })).toHaveAttribute(
      'href',
      `/organizations/${ACME}`,
    )
  })

  it('leads to the contact’s card over an organization’s card', async () => {
    theApiAnswers({ [`/api/organizations/${ACME}`]: acme })
    await renderTheSpaAt(`/organizations/${ACME}?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByRole('link', { name: 'Ouvrir la fiche' })).toHaveAttribute(
      'href',
      `/contacts/${ADA}`,
    )
  })

  it('leads to the organization’s card over a contact’s card', async () => {
    theApiAnswers({ [`/api/exchanges/${VIDEO_CALL}`]: theVideoCallWithAcme })
    await renderTheSpaAt(`/contacts/${ADA}?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByRole('link', { name: 'Ouvrir la fiche' })).toHaveAttribute(
      'href',
      `/organizations/${ACME}`,
    )
  })

  it('does not lead to the organization’s card over that card', async () => {
    theApiAnswers({
      [`/api/organizations/${ACME}`]: acme,
      [`/api/exchanges/${VIDEO_CALL}`]: theVideoCallWithAcme,
    })
    await renderTheSpaAt(`/organizations/${ACME}?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    expect(within(panel).queryByRole('link', { name: 'Ouvrir la fiche' })).not.toBeInTheDocument()
  })

  it('does not show the contact again over their own card', async () => {
    await renderTheSpaAt(`/contacts/${ADA}?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    expect(within(panel).queryByRole('region', { name: 'Le contact' })).not.toBeInTheDocument()
    expect(within(panel).queryByRole('link', { name: 'Ouvrir la fiche' })).not.toBeInTheDocument()
  })

  it('opens an exchange of my day on « Aujourd’hui », its address naming it', async () => {
    theApiAnswers({ '/api/me/day': { today: [], next: [theVideoCallOfMyDay], upcoming: 1, _links: {} } })
    const router = await renderTheSpaAt('/')

    await userEvent.click(await screen.findByRole('button', { name: /Ada Lovelace/ }))

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByText('Présenter la démonstration')).toBeInTheDocument()
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL }))
  })

  it('leaves « Aujourd’hui » where I scrolled it when it opens an exchange of my day', async () => {
    theApiAnswers({ '/api/me/day': { today: [], next: [theVideoCallOfMyDay], upcoming: 1, _links: {} } })
    const router = await renderTheSpaAt('/')
    const line = await screen.findByRole('button', { name: /Ada Lovelace/ })
    iScrollTheWindowTo(1200)
    const scrolls = theWindowScrolls()

    await userEvent.click(line)

    await screen.findByRole('dialog', { name: 'Échange' })
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL }))
    expect(scrolls).not.toHaveBeenCalled()
  })

  it('opens an exchange to process on its report from its « Fait », its address saying so', async () => {
    theApiAnswers({
      '/api/me/exchanges-to-process': { ...nothingYet, items: [theVideoCallOfMyDay] },
      '/api/me/day': { today: [], next: [], upcoming: 0, _links: {} },
    })
    const router = await renderTheSpaAt('/')

    await userEvent.click(await screen.findByRole('button', { name: 'Fait' }))

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(panel).findByLabelText(/Ce qui s’est dit/)).toHaveValue('Présenter la démonstration')
    await waitFor(() => expect(router.state.location.search).toEqual({ exchange: VIDEO_CALL, on: 'report' }))
  })

  it("ticks the opportunities whose timeline shows the exchange, among its organizations' ones", async () => {
    const opportunity = (id: string, name: string, linked: boolean) => ({
      id,
      name,
      outcome: null,
      linked,
      _links: { self: { href: `/api/opportunities/${id}`, method: 'GET' } },
    })
    theApiAnswers({
      [`/api/exchanges/${VIDEO_CALL}`]: {
        ...itsDetail,
        organizationIds: [ACME],
        opportunities: [opportunity(AUDIT, 'Audit SI 2027', true), opportunity(TMA, 'TMA 2027', false)],
      },
    })
    await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    const theOpportunities = await within(panel).findByRole('list', { name: 'Lier à une opportunité' })
    expect(within(theOpportunities).getByRole('checkbox', { name: 'Audit SI 2027' })).toBeChecked()
    expect(within(theOpportunities).getByRole('checkbox', { name: 'TMA 2027' })).not.toBeChecked()
  })

  it('opens an opportunity from the exchange, proposing its organization and its contact', async () => {
    const sent = theApiOpensAnOpportunityFrom({ ...itsDetail, organizationIds: [ACME] })
    await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}`)
    const panel = await screen.findByRole('dialog', { name: 'Échange' })

    const open = await within(panel).findByRole('button', { name: 'Ouvrir une opportunité' })
    await waitFor(() => expect(open).toBeEnabled())
    await userEvent.click(open)
    const opening = await screen.findByRole('dialog', { name: 'Ouvrir une opportunité' })
    expect(await within(opening).findByText('ACME')).toBeInTheDocument()
    expect(within(opening).getByText('Interlocuteur').nextElementSibling).toHaveTextContent(/^Ada Lovelace$/)
    await userEvent.type(within(opening).getByLabelText('Nom'), 'Migration cloud')
    await userEvent.click(within(opening).getByRole('button', { name: 'Ouvrir l’opportunité' }))

    await waitFor(() => expect(sent).toHaveLength(1))
    expect(sent[0]).toEqual({
      path: '/api/opportunities',
      body: {
        name: 'Migration cloud',
        organizationId: ACME,
        interlocutorId: ADA,
        exchangeId: VIDEO_CALL,
        endClientId: null,
        dailyRate: null,
        startsOn: null,
        days: null,
      },
    })
  })

  it('waits for the name of the organization the exchange is kept for before opening an opportunity', async () => {
    theApiOpensAnOpportunityFrom({ ...itsDetail, organizationIds: [ACME] }, [`/api/organizations/${ACME}`])
    await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}`)
    const panel = await screen.findByRole('dialog', { name: 'Échange' })

    expect(await within(panel).findByRole('button', { name: 'Ouvrir une opportunité' })).toBeDisabled()
  })

  it('proposes no interlocutor once the exchange’s contact left its organization', async () => {
    const sent = theApiOpensAnOpportunityFrom({
      ...itsDetail,
      organizationIds: [ACME],
      interlocutor: { ...itsDetail.interlocutor, presence: 'removed' },
    })
    await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}`)
    const panel = await screen.findByRole('dialog', { name: 'Échange' })

    const open = await within(panel).findByRole('button', { name: 'Ouvrir une opportunité' })
    await waitFor(() => expect(open).toBeEnabled())
    await userEvent.click(open)
    const opening = await screen.findByRole('dialog', { name: 'Ouvrir une opportunité' })
    expect(within(opening).queryByText('Interlocuteur')).not.toBeInTheDocument()
    await userEvent.type(within(opening).getByLabelText('Nom'), 'Migration cloud')
    await userEvent.click(within(opening).getByRole('button', { name: 'Ouvrir l’opportunité' }))

    await waitFor(() => expect(sent).toHaveLength(1))
    expect(sent[0]?.body).toMatchObject({
      organizationId: ACME,
      interlocutorId: null,
      exchangeId: VIDEO_CALL,
    })
  })

  it('offers to open no opportunity from an exchange that does not link it', async () => {
    theApiAnswers({ [`/api/exchanges/${VIDEO_CALL}`]: { ...itsDetail, organizationIds: [ACME] } })
    await renderTheSpaAt(`/organizations?exchange=${VIDEO_CALL}`)

    const panel = await screen.findByRole('dialog', { name: 'Échange' })
    await within(panel).findByText('Présenter la démonstration')
    expect(within(panel).queryByRole('button', { name: 'Ouvrir une opportunité' })).not.toBeInTheDocument()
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

  it('leaves my calendar where I scrolled it when it opens one of its exchanges', async () => {
    theApiAnswers({ '/api/me/calendar': { ...nothingYet, items: [theVideoCallOfMyDay] } })
    const router = await renderTheSpaAt('/calendar?view=week&date=2026-11-20')
    const pill = await screen.findByRole('button', { name: /Visio avec Ada Lovelace/ })
    iScrollTheWindowTo(1200)
    const scrolls = theWindowScrolls()

    await userEvent.click(pill)

    await screen.findByRole('dialog', { name: 'Échange' })
    await waitFor(() => expect(router.state.location.search).toMatchObject({ exchange: VIDEO_CALL }))
    expect(scrolls).not.toHaveBeenCalled()
  })
})
