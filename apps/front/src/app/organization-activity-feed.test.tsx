import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { Exchange, ExchangeDetail, OrganizationTimeline } from '@/features/exchanges/queries'
import type { Organization, OrganizationContact } from '@/features/organizations/queries'
import type { ToDo } from '@/features/to-dos/queries'
import { tileOf } from '@/shared/lib/tile'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { chooseInTheSentence } from '@/test/sentence'

/** An organization's card, on the SPA's routes: its activity told in one feed, at the heart of the card. */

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

const SAFRAN = '0190a1c0-0000-7000-8000-000000000001'
const NICOLAS = '0190a1c0-0000-7000-8000-000000000002'
const PLANNED = '0190a1c0-0000-7000-8000-000000000010'
const MISSED = '0190a1c0-0000-7000-8000-000000000011'
const TO_DO = '0190a1c0-0000-7000-8000-000000000020'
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
  contactIds: [NICOLAS],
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

const nicolas = { kind: 'person', id: NICOLAS, name: 'Nicolas Bonnet', presence: 'present' } as const

const nicolasCard: Contact = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: NICOLAS,
  revision: 1,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'mr',
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: link(`/api/contacts/${NICOLAS}`) },
}

const anExchange = (exchange: Partial<Exchange>): Exchange => ({
  id: PLANNED,
  channel: 'meeting',
  direction: 'outbound',
  canceller: null,
  occurredAt: '2026-12-01T09:00:00+00:00',
  status: 'planned',
  durationInMinutes: 60,
  text: null,
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [SAFRAN],
  attachmentCount: 0,
  contactToAttach: false,
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self: link(`/api/exchanges/${exchange.id ?? PLANNED}`) },
  ...exchange,
})

const theMeeting = anExchange({
  _links: {
    self: link(`/api/exchanges/${PLANNED}`),
    markDone: link(`/api/exchanges/${PLANNED}/done`, 'POST'),
    markMissed: link(`/api/exchanges/${PLANNED}/missed`, 'POST'),
    move: link(`/api/exchanges/${PLANNED}/moves`, 'POST'),
    cancel: link(`/api/exchanges/${PLANNED}/cancellation`, 'POST'),
  },
})

const theMissedCall = anExchange({
  id: MISSED,
  channel: 'call',
  status: 'missed',
  occurredAt: '2026-11-06T10:05:00+00:00',
  durationInMinutes: null,
})

const aSlice = (items: OrganizationTimeline['items'], path: string): OrganizationTimeline => ({
  items,
  toRedact: 0,
  _links: { self: link(path) },
})

const theToDo: ToDo = {
  id: TO_DO,
  text: 'Envoyer le CV à Nicolas Bonnet',
  dueOn: '2026-11-30',
  dueAt: null,
  doneAt: null,
  heldBy: { name: { firstName: 'Grace', lastName: 'Hopper' }, email: null },
  contact: null,
  _links: {
    self: link(`/api/to-dos/${TO_DO}`),
    tickOff: link(`/api/to-dos/${TO_DO}/done`, 'POST'),
  },
}

const theMeetingInDetail: ExchangeDetail = {
  revision: 1,
  id: PLANNED,
  interlocutor: nicolas,
  channel: 'meeting',
  direction: 'outbound',
  canceller: null,
  occurredAt: '2026-12-01T09:00:00+00:00',
  status: 'planned',
  durationInMinutes: 60,
  text: 'Périmètre de la mission',
  place: null,
  link: null,
  linkAwaited: false,
  phoneNumber: null,
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [SAFRAN],
  noted: { at: '2026-11-17T09:05:00+00:00', by: { name: { firstName: 'Grace', lastName: 'Hopper' } } },
  corrected: null,
  redacted: null,
  attachments: [],
  hiddenAttachments: 0,
  opportunities: [],
  bookedByLink: false,
  createdByAnAI: false,
  campaign: null,
  _links: { self: link(`/api/exchanges/${PLANNED}`) },
}

/** Its past exchanges offer to log one with the organization or its contacts. */
const offersNoting = (path: string) => ({ noteExchange: link(path, 'POST') })

/**
 * The API serves my account, with nothing to process, and Safran SA: a meeting to come, a to-do, a missed call. Its
 * past exchanges offer what is given. It ticks the to-do off.
 */
function theApiAnswers(offered: (path: string) => object = () => ({})) {
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (request.method === 'POST' && pathname === `/api/to-dos/${TO_DO}/done`) {
      return Response.json({
        ...theToDo,
        doneAt: '2026-11-18T09:00:00+00:00',
        _links: { self: theToDo._links.self },
      })
    }
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections') } },
      '/api/me/reminders': { enabled: false, minutesBefore: 10, _links: { self: link('/api/me/reminders') } },
      '/api/me/day': { today: [], next: [], upcoming: 0, _links: { self: link('/api/me/day') } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      [`/api/organizations/${SAFRAN}`]: safran,
      [`/api/organizations/${SAFRAN}/upcoming-exchanges`]: aSlice(
        [{ exchange: theMeeting, interlocutor: nicolas }],
        `/api/organizations/${SAFRAN}/upcoming-exchanges`,
      ),
      [`/api/organizations/${SAFRAN}/exchanges`]: {
        ...aSlice(
          [{ exchange: theMissedCall, interlocutor: nicolas }],
          `/api/organizations/${SAFRAN}/exchanges`,
        ),
        _links: {
          self: link(`/api/organizations/${SAFRAN}/exchanges`),
          ...offered(`/api/organizations/${SAFRAN}/exchanges`),
        },
      },
      [`/api/organizations/${SAFRAN}/to-dos`]: {
        toDos: [theToDo],
        _links: { self: link(`/api/organizations/${SAFRAN}/to-dos`) },
      },
      [`/api/exchanges/${PLANNED}`]: theMeetingInDetail,
      [`/api/contacts/${NICOLAS}`]: nicolasCard,
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

/** The API serves Safran SA as theApiAnswers does, its to-dos linked as given, but never answers them. */
function theApiNeverAnswersTheToDos({ toDos = true } = {}) {
  theApiAnswers()
  const theCard = theApi.getMockImplementation()
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL((input as Request).url)
    if (pathname === `/api/organizations/${SAFRAN}/to-dos`) return new Promise<Response>(() => {})
    if (pathname === `/api/organizations/${SAFRAN}` && !toDos) {
      const { toDos: _, ...withoutToDos } = safran._links
      return Response.json({ ...safran, _links: withoutToDos })
    }
    return theCard ? theCard(input) : Response.error()
  })
}

/** The API serves Safran SA as theApiAnswers does, but answers the given path as given. */
function theApiAnswersThePathWith(path: string, answer: () => Promise<Response>) {
  theApiAnswers()
  const theCard = theApi.getMockImplementation()
  theApi.mockImplementation(async (input) => {
    if (new URL((input as Request).url).pathname === path) return answer()
    return theCard ? theCard(input) : Response.error()
  })
}

describe('an organization’s activity feed', () => {
  afterEach(() => {
    theApi.mockReset()
    vi.restoreAllMocks()
  })

  it('comes first on the card, and tells what is to come, then what is to do, then what is past', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    const feed = await screen.findByRole('region', { name: 'Fil d’activité', busy: false })
    const parts = await Promise.all(
      ['À venir', 'À faire', 'Passés'].map((name) => within(feed).findByRole('region', { name })),
    )
    expect(parts[0]).toHaveTextContent('Rendez-vous avec Nicolas Bonnet')
    expect(parts[1]).toHaveTextContent('Envoyer le CV à Nicolas Bonnet')
    expect(parts[2]).toHaveTextContent('Appel émis, manqué')
    for (const [index, part] of parts.slice(1).entries()) {
      expect(parts[index]?.compareDocumentPosition(part)).toBe(Node.DOCUMENT_POSITION_FOLLOWING)
    }
    const rail = screen.getByRole('complementary', { name: 'L’organisation et ses contacts' })
    expect(feed.compareDocumentPosition(rail)).toBe(Node.DOCUMENT_POSITION_FOLLOWING)
  })

  it('holds its place under a skeleton, and keeps the rail back, while the to-dos are still loading', async () => {
    theApiNeverAnswersTheToDos()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    const feed = await screen.findByRole('region', { name: 'Fil d’activité' })
    await theAnswersRead()
    expect(feed).toHaveAttribute('aria-busy', 'true')
    expect(within(feed).queryByRole('region')).not.toBeInTheDocument()
    expect(theRail()).not.toBeInTheDocument()
  })

  it('keeps the rail back while the past exchanges are still loading', async () => {
    theApiAnswersThePathWith(`/api/organizations/${SAFRAN}/exchanges`, () => new Promise<Response>(() => {}))
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await screen.findByRole('region', { name: 'Fil d’activité' })
    await theAnswersRead()
    expect(theRail()).not.toBeInTheDocument()
  })

  it('keeps the rail back while the exchanges to come are still loading', async () => {
    theApiAnswersThePathWith(
      `/api/organizations/${SAFRAN}/upcoming-exchanges`,
      () => new Promise<Response>(() => {}),
    )
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await screen.findByRole('region', { name: 'Fil d’activité' })
    await theAnswersRead()
    expect(theRail()).not.toBeInTheDocument()
  })

  it('shows the rail when the feed could not be read', async () => {
    theApiAnswersThePathWith(`/api/organizations/${SAFRAN}/exchanges`, async () =>
      Response.json({ title: 'Erreur' }, { status: 500 }),
    )
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    expect(
      await screen.findByRole('complementary', { name: 'L’organisation et ses contacts' }, { timeout: 5000 }),
    ).toBeInTheDocument()
  })

  it('gathers in the rail, once the feed is read, the contacts, then the contact details, the identity, the address, the holding and the observations, with no logo card', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await screen.findByRole('region', { name: 'Fil d’activité', busy: false })
    const rail = screen.getByRole('complementary', { name: 'L’organisation et ses contacts' })
    expect(
      within(rail)
        .getAllByText(/^(Contacts|Coordonnées|Identité|Adresse|Holding|Observations|Logo)$/)
        .map((title) => title.textContent),
    ).toEqual(['Contacts', 'Coordonnées', 'Identité', 'Adresse', 'Holding', 'Observations'])
  })

  it('shows the organization’s initials on its tile, left of its name in its header', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    const title = await screen.findByRole('heading', { level: 1, name: 'Safran SA' })
    const header = title.closest('header') as HTMLElement
    const initials = within(header).getByText('SS')
    expect(initials.parentElement).toHaveClass(...tileOf(SAFRAN).split(' '))
    expect(initials.compareDocumentPosition(title) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
  })

  it('offers in the rail to call and to write to a contact, in one click', async () => {
    theApiAnswersThePathWith(`/api/organizations/${SAFRAN}/contacts`, async () =>
      Response.json({
        items: [
          {
            ...nicolasAmongTheContacts,
            contactDetails: {
              ...nicolasAmongTheContacts.contactDetails,
              email: 'n.bonnet@safran.test',
              phoneNumber: '+33 6 12 00 00 00',
            },
          },
        ],
      }),
    )
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    const rail = await screen.findByRole('complementary', { name: 'L’organisation et ses contacts' })
    expect(await within(rail).findByRole('link', { name: 'Appeler Nicolas Bonnet' })).toHaveAttribute(
      'href',
      'tel:+33612000000',
    )
    expect(within(rail).getByRole('link', { name: 'Écrire à Nicolas Bonnet' })).toHaveAttribute(
      'href',
      'mailto:n.bonnet@safran.test',
    )
  })

  it('waits for no to-do on a card that links none', async () => {
    theApiNeverAnswersTheToDos({ toDos: false })
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    expect(await screen.findByRole('region', { name: 'Passés' })).toBeInTheDocument()
    expect(theRail()).toBeInTheDocument()
  })

  it('shows the rail at once on a card that links no exchange', async () => {
    const { exchanges: _, ...withoutExchanges } = safran._links
    theApiAnswersThePathWith(`/api/organizations/${SAFRAN}`, async () =>
      Response.json({ ...safran, _links: withoutExchanges }),
    )
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    expect(
      await screen.findByRole('complementary', { name: 'L’organisation et ses contacts' }),
    ).toBeInTheDocument()
    expect(screen.queryByRole('region', { name: 'Fil d’activité' })).not.toBeInTheDocument()
  })

  it('lands on the section its link names once the rail shows it', async () => {
    const theSectionInView = theSectionScrolledIntoView()
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}#address`)

    await screen.findByRole('complementary', { name: 'L’organisation et ses contacts' })

    await vi.waitFor(() => expect(theSectionInView()).toHaveAttribute('id', 'address'))
    expect(theSectionInView()).toHaveTextContent(/^Adresse/)
  })

  it('keeps on each line the gestures its links offer', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    const toCome = await screen.findByRole('region', { name: 'À venir' })
    for (const gesture of ['Fait', 'Manqué', 'Déplacer', 'Annulé']) {
      expect(within(toCome).getByRole('button', { name: gesture })).toBeInTheDocument()
    }
    const toDo = await screen.findByRole('region', { name: 'À faire' })
    expect(
      within(toDo).getByRole('checkbox', { name: /^Cocher.+Envoyer le CV à Nicolas Bonnet/ }),
    ).toBeEnabled()
  })

  it('opens an exchange in its panel, and closes it leaving the card as it was', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)
    const toCome = await screen.findByRole('region', { name: 'À venir' })

    await userEvent.click(within(toCome).getByRole('button', { name: /Rendez-vous avec/ }))

    const sheet = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(sheet).findByText('Périmètre de la mission')).toBeInTheDocument()
    await userEvent.keyboard('{Escape}')
    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Échange' })).not.toBeInTheDocument())
    expect(screen.getByRole('region', { name: 'Fil d’activité' })).toBeInTheDocument()
  })

  it('opens the exchange’s panel from a line’s « Fait »', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)
    const toCome = await screen.findByRole('region', { name: 'À venir' })

    await userEvent.click(within(toCome).getByRole('button', { name: 'Fait' }))

    const sheet = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(sheet).findByText('Périmètre de la mission')).toBeInTheDocument()
  })
})

/** Leaves the page the time to act on the answers it was given. */
const theAnswersRead = () => new Promise((resolve) => setTimeout(resolve, 50))

/** The element the page last scrolled into view, or null. The test's document lays nothing out. */
function theSectionScrolledIntoView() {
  let inView: Element | null = null
  vi.spyOn(Element.prototype, 'scrollIntoView').mockImplementation(function (this: Element) {
    inView = this
  })
  return () => inView
}

/** The rail beside the feed, or null while it is held back. */
const theRail = () => screen.queryByRole('complementary', { name: 'L’organisation et ses contacts' })

describe('a to-do ticked off in an organization’s activity feed', () => {
  afterEach(async () => {
    act(() => {
      toast.dismiss()
    })
    await waitFor(() => expect(document.querySelector('[data-sonner-toast]')).toBeNull())
    theApi.mockReset()
  })

  it('offers to log the exchange it led to while the past exchanges offer to log one', async () => {
    theApiAnswers(offersNoting)
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await userEvent.click(
      await screen.findByRole('checkbox', { name: /^Cocher.+Envoyer le CV à Nicolas Bonnet/ }),
    )

    expect(await screen.findByText('Noter l’échange ?')).toBeInTheDocument()
  })

  it('offers nothing to log while the past exchanges do not offer it', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await userEvent.click(
      await screen.findByRole('checkbox', { name: /^Cocher.+Envoyer le CV à Nicolas Bonnet/ }),
    )

    expect(await screen.findByText('Envoyer le CV à Nicolas Bonnet : fait')).toBeInTheDocument()
    await theAnswersRead()
    expect(screen.queryByText('Noter l’échange ?')).not.toBeInTheDocument()
  })
})

const nicolasAmongTheContacts: OrganizationContact = {
  id: NICOLAS,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  title: 'mr',
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: {
    self: link(`/api/contacts/${NICOLAS}`),
    noteToDo: link(`/api/contacts/${NICOLAS}/to-dos`, 'POST'),
  },
}

/**
 * Safran SA's only contact is Nicolas Bonnet, for whom a to-do can be noted unless told otherwise. Its own to-dos offer
 * to note one as given. The API takes the exchange and the to-do.
 */
function theApiTakesTheNoting({ forTheOrganizationToo = false, forNicolas = true } = {}) {
  theApiAnswers(offersNoting)
  const theCard = theApi.getMockImplementation()
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (pathname === `/api/organizations/${SAFRAN}/contacts`) {
      const { noteToDo, ...withoutToDos } = nicolasAmongTheContacts._links
      const nicolas = forNicolas
        ? nicolasAmongTheContacts
        : { ...nicolasAmongTheContacts, _links: withoutToDos }
      return Response.json({ items: [nicolas] })
    }
    if (request.method === 'GET' && pathname === `/api/organizations/${SAFRAN}/to-dos`) {
      const offered = forTheOrganizationToo ? { noteToDo: link(pathname, 'POST') } : {}
      return Response.json({ toDos: [], _links: { self: link(pathname), ...offered } })
    }
    if (request.method === 'POST' && pathname === `/api/organizations/${SAFRAN}/to-dos`) {
      return Response.json(theToDo, { status: 201 })
    }
    if (request.method === 'POST' && pathname === `/api/organizations/${SAFRAN}/exchanges`) {
      const theTimelineStillOffersNoting = {
        ...aSlice([], pathname),
        _links: { self: link(pathname), ...offersNoting(pathname) },
      }
      return Response.json(theTimelineStillOffersNoting, {
        status: 201,
        headers: { Location: `/api/exchanges/${MISSED}` },
      })
    }
    if (request.method === 'POST' && pathname === `/api/contacts/${NICOLAS}/to-dos`) {
      return Response.json(theToDo, { status: 201 })
    }
    return theCard ? theCard(input) : Response.error()
  })
}

/** What the API received to note a to-do. */
async function toDoSent() {
  const noting = theApi.mock.calls
    .map(([request]) => request as Request)
    .find((request) => request.method === 'POST' && request.url.endsWith('/to-dos'))
  return noting && { path: new URL(noting.url).pathname, body: JSON.parse(await noting.clone().text()) }
}

describe('logging an exchange from an organization card’s header', () => {
  afterEach(() => theApi.mockReset())

  it('logs it with the only contact, then adds a to-do for them', async () => {
    theApiTakesTheNoting()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await userEvent.click(await screen.findByRole('button', { name: 'Noter' }))
    const noting = await screen.findByRole('dialog', { name: 'Noter un échange' })
    expect(await within(noting).findByRole('button', { name: /^Avec.+Nicolas Bonnet$/ })).toBeInTheDocument()
    await userEvent.click(within(noting).getByRole('button', { name: /^Enregistrer/ }))
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter une action' }))
    const adding = await screen.findByRole('dialog', { name: 'Ajouter une action' })
    await userEvent.type(within(adding).getByLabelText('Ce qu’il y a à faire'), 'Envoyer le CV{Enter}')

    await expect.poll(toDoSent).toMatchObject({
      path: `/api/contacts/${NICOLAS}/to-dos`,
      body: { text: 'Envoyer le CV' },
    })
  })

  it('adds a to-do for the organization itself when the exchange was with it', async () => {
    theApiTakesTheNoting({ forTheOrganizationToo: true })
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await userEvent.click(await screen.findByRole('button', { name: 'Noter' }))
    await chooseInTheSentence(userEvent, 'Avec', 'Safran SA')
    await userEvent.click(screen.getByRole('button', { name: /^Enregistrer/ }))
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter une action' }))
    const adding = await screen.findByRole('dialog', { name: 'Ajouter une action' })
    await userEvent.type(within(adding).getByLabelText('Ce qu’il y a à faire'), 'Envoyer le CV{Enter}')

    await expect.poll(toDoSent).toMatchObject({ path: `/api/organizations/${SAFRAN}/to-dos` })
  })

  it('offers no to-do for the organization itself while its to-dos offer none', async () => {
    theApiTakesTheNoting()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await userEvent.click(await screen.findByRole('button', { name: 'Noter' }))
    await chooseInTheSentence(userEvent, 'Avec', 'Safran SA')
    await userEvent.click(screen.getByRole('button', { name: /^Enregistrer/ }))

    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument(),
    )
    expect(screen.queryByRole('button', { name: 'Ajouter une action' })).not.toBeInTheDocument()
  })

  it('offers no to-do for a contact the organization’s card may not give one to', async () => {
    theApiTakesTheNoting({ forTheOrganizationToo: true, forNicolas: false })
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    await userEvent.click(await screen.findByRole('button', { name: 'Noter' }))
    await screen.findByRole('button', { name: /^Avec.+Nicolas Bonnet$/ })
    await userEvent.click(screen.getByRole('button', { name: /^Enregistrer/ }))

    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument(),
    )
    expect(screen.queryByRole('button', { name: 'Ajouter une action' })).not.toBeInTheDocument()
  })
})
