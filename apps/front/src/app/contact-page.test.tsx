import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { Exchange } from '@/features/exchanges/queries'
import type { ToDo } from '@/features/to-dos/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** A contact's card header, on the SPA's routes: what its reader may see, and what comes next. */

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
const NOW = new Date('2026-11-16T15:00:00')
const TOMORROW_AT_9 = new Date('2026-11-17T09:00:00').toISOString()

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const theContact = (contact: Partial<Contact>): Contact => ({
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
  _links: { self: { href: `/api/contacts/${ADA}`, method: 'GET' } },
  ...contact,
})

const aVideoCallTomorrowAt9: Exchange = {
  id: '0190a1c0-0000-7000-8000-000000000020',
  channel: 'videoCall',
  direction: 'outbound',
  canceller: null,
  occurredAt: TOMORROW_AT_9,
  status: 'planned',
  durationInMinutes: 60,
  text: null,
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [],
  attachmentCount: 0,
  contactToAttach: false,
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self: { href: '/api/exchanges/0190a1c0-0000-7000-8000-000000000020', method: 'GET' } },
}

const withItsExchanges = { exchanges: { href: `/api/contacts/${ADA}/exchanges`, method: 'GET' } }

const ADA_ON_LINKEDIN = 'https://www.linkedin.com/in/ada-lovelace'
/**
 * The API serves my account and my connections, the contact and the upcoming exchanges with them. Their other lists
 * are empty.
 */
function theApiAnswers(contact: Contact, upcoming: Exchange[]) {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: { self: { href: pathname, method: 'GET' } } },
      [`/api/contacts/${ADA}`]: contact,
      [`/api/contacts/${ADA}/upcoming-exchanges`]: { items: upcoming, _links: {} },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

const TO_DO = '0190a1c0-0000-7000-8000-000000000040'

const theCV: ToDo = {
  id: TO_DO,
  text: 'Envoyer mon CV',
  dueOn: '2026-11-30',
  dueAt: null,
  doneAt: null,
  heldBy: { name: { firstName: 'Grace', lastName: 'Hopper' }, email: null },
  contact: null,
  _links: {
    self: { href: `/api/to-dos/${TO_DO}`, method: 'GET' },
    tickOff: { href: `/api/to-dos/${TO_DO}/done`, method: 'POST' },
  },
}

/** The contact's timeline, which offers to log an exchange with them, or not. */
const aTimeline = (offerNoting: boolean) => ({
  items: [],
  toRedact: 0,
  _links: {
    self: { href: `/api/contacts/${ADA}/exchanges`, method: 'GET' },
    ...(offerNoting && { noteExchange: { href: `/api/contacts/${ADA}/exchanges`, method: 'POST' } }),
  },
})

/** The contact links their exchanges and their to-dos. */
const linksOfTheContact = {
  self: { href: `/api/contacts/${ADA}`, method: 'GET' },
  ...withItsExchanges,
  toDos: { href: `/api/contacts/${ADA}/to-dos`, method: 'GET' },
}

/** The API serves the contact, their exchanges and their to-do, then ticks the to-do off. */
function theApiServesTheToDo(timeline: ReturnType<typeof aTimeline>) {
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (request.method === 'POST') {
      return Response.json({
        ...theCV,
        doneAt: '2026-11-18T09:00:00+00:00',
        _links: { self: theCV._links.self },
      })
    }
    const answers: Record<string, unknown> = {
      '/api/me': me,
      [`/api/contacts/${ADA}`]: theContact({ _links: linksOfTheContact }),
      [`/api/contacts/${ADA}/exchanges`]: timeline,
      [`/api/contacts/${ADA}/to-dos`]: {
        toDos: [theCV],
        _links: { self: { href: pathname, method: 'GET' } },
      },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/me/connections': { connections: [], _links: { self: { href: pathname, method: 'GET' } } },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: pathname, method: 'GET' } },
      },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

/** Leaves the page the time to act on the answers it was given. */
const theAnswersRead = () => new Promise((resolve) => setTimeout(resolve, 50))

describe('a to-do ticked off on the card of a contact', () => {
  afterEach(async () => {
    act(() => {
      toast.dismiss()
    })
    await waitFor(() => expect(document.querySelector('[data-sonner-toast]')).toBeNull())
    theApi.mockReset()
  })

  it('offers to log the exchange it led to while the timeline offers to log one', async () => {
    theApiServesTheToDo(aTimeline(true))
    await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('checkbox', { name: /^Cocher.+Envoyer mon CV/ }))

    expect(await screen.findByText('Noter l’échange ?')).toBeInTheDocument()
  })

  /** Ticks the to-do off, then accepts to log the exchange it led to. */
  async function tickOffThenNote() {
    theApiServesTheToDo(aTimeline(true))
    const theCard = theApi.getMockImplementation() as typeof fetch
    theApi.mockImplementation(async (input) => {
      const request = input as Request
      return request.method === 'POST' && request.url.endsWith('/exchanges')
        ? Response.json(aTimeline(true), { status: 201 })
        : theCard(input)
    })
    await renderTheSpaAt(`/contacts/${ADA}`)
    await userEvent.click(await screen.findByRole('checkbox', { name: /^Cocher.+Envoyer mon CV/ }))
    await userEvent.click(await screen.findByRole('button', { name: 'Noter l’échange' }))
    return screen.findByRole('dialog', { name: 'Noter un échange' })
  }

  it('logs the exchange it led to with the contact, then closes', async () => {
    const proposed = await tickOffThenNote()
    expect(proposed).toHaveAccessibleDescription('Un appel, un message ou un rendez-vous avec Ada Lovelace.')

    await userEvent.click(within(proposed).getByRole('button', { name: /^Enregistrer/ }))

    await expect.poll(exchangeSent).toBe(`/api/contacts/${ADA}/exchanges`)
    await waitFor(() => expect(proposed).not.toBeInTheDocument())
  })

  it('closes the exchange it led to on Escape, logging nothing', async () => {
    const proposed = await tickOffThenNote()

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(proposed).not.toBeInTheDocument())
    expect(exchangeSent()).toBeUndefined()
  })

  it('offers nothing to log while the timeline does not offer it', async () => {
    theApiServesTheToDo(aTimeline(false))
    await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('checkbox', { name: /^Cocher.+Envoyer mon CV/ }))

    expect(await screen.findByText('Envoyer mon CV : fait')).toBeInTheDocument()
    await theAnswersRead()
    expect(screen.queryByText('Noter l’échange ?')).not.toBeInTheDocument()
  })
})

describe('the card of a contact', () => {
  afterEach(() => {
    vi.useRealTimers()
    theApi.mockReset()
  })

  it('says in its header the next exchange planned with the contact', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(NOW)
    theApiAnswers(theContact({ _links: { ...theContact({})._links, ...withItsExchanges } }), [
      aVideoCallTomorrowAt9,
    ])

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(
      await screen.findByText('Prochain échange : Visio mar. 17 nov. · 9h00 (demain)'),
    ).toBeInTheDocument()
  })

  it('offers to catch up Gmail on the exchanges of the contact when they link it', async () => {
    theApiAnswers(
      theContact({
        _links: {
          self: { href: `/api/contacts/${ADA}`, method: 'GET' },
          ...withItsExchanges,
          reimportGmail: { href: `/api/contacts/${ADA}/gmail-reimports`, method: 'POST' },
        },
      }),
      [],
    )

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByRole('button', { name: 'Rattraper Gmail' })).toBeInTheDocument()
  })

  it('offers to transfer a contact to attach to a colleague when the page links it, naming the contact', async () => {
    theApiAnswers(
      theContact({
        toAttach: {
          lastMeetingAt: NOW.toISOString(),
          erasableFrom: new Date('2026-12-20T00:00:00').toISOString(),
          colleagues: [],
        },
        _links: {
          self: { href: `/api/contacts/${ADA}`, method: 'GET' },
          transfer: { href: `/api/contacts/${ADA}/transfers`, method: 'POST' },
        },
      }),
      [],
    )

    await renderTheSpaAt(`/contacts/${ADA}`)
    await userEvent.click(await screen.findByRole('button', { name: 'Transférer à un collègue' }))

    expect(
      await screen.findByRole('dialog', { name: 'Transférer Ada Lovelace à un collègue' }),
    ).toBeInTheDocument()
  })

  it('offers no transfer of a contact to attach that a colleague holds', async () => {
    theApiAnswers(
      theContact({
        toAttach: {
          lastMeetingAt: NOW.toISOString(),
          erasableFrom: new Date('2026-12-20T00:00:00').toISOString(),
          colleagues: [],
        },
      }),
      [],
    )

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByRole('status')).toHaveTextContent('Contact à rattacher')
    expect(screen.queryByRole('button', { name: 'Transférer à un collègue' })).not.toBeInTheDocument()
  })

  it('flags the contact as a possible duplicate of another of their organization', async () => {
    const other = '0190a1c0-0000-7000-8000-000000000030'
    theApiAnswers(
      theContact({
        possibleDuplicates: [
          {
            id: other,
            name: { firstName: 'ada', lastName: 'LOVELACE' },
            _links: { self: { href: `/api/contacts/${other}`, method: 'GET' } },
          },
        ],
      }),
      [],
    )

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByText('Doublon possible')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'ada LOVELACE' })).toHaveAttribute('href', `/contacts/${other}`)
  })

  it('shows the contact’s picture left of their name in its header', async () => {
    const picture = 'https://static.test/medium/persons/ada.png'
    theApiAnswers(theContact({ picture: { url: picture, smallUrl: picture, mediumUrl: picture } }), [])

    await renderTheSpaAt(`/contacts/${ADA}`)

    const title = await screen.findByRole('heading', { level: 1, name: 'Ada Lovelace' })
    const image = within(title.closest('header') as HTMLElement).getByRole('presentation')
    expect(image).toHaveAttribute('src', picture)
    expect(image.compareDocumentPosition(title) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
  })

  it('says its data are masked to a reader without the right to manage personal data', async () => {
    theApiAnswers(theContact({ masked: true }), [])

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByRole('heading', { name: 'Ada Lovelace' })).toBeInTheDocument()
    expect(screen.getByText('Données masquées')).toBeInTheDocument()
  })

  it('badges in its header a contact an AI collected, without naming the AI', async () => {
    theApiAnswers(theContact({ createdByAnAI: true }), [])

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByTitle('Créé par une IA')).toHaveTextContent('IA')
  })

  it('says in its header how warm the relation is with the contact', async () => {
    theApiAnswers(theContact({ temperature: 'hot' }), [])

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByText('Opportunité ouverte')).toBeInTheDocument()
  })

  it('does not badge a contact collected by hand', async () => {
    theApiAnswers(theContact({ createdByAnAI: false }), [])

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByRole('heading', { name: 'Ada Lovelace' })).toBeInTheDocument()
    expect(screen.queryByTitle('Créé par une IA')).not.toBeInTheDocument()
  })

  it('opens the links of the contact in a new tab', async () => {
    theApiAnswers(
      theContact({
        contactDetails: {
          links: [{ source: 'linkedInProfile', identifier: 'ada-lovelace', address: ADA_ON_LINKEDIN }],
        },
      }),
      [],
    )

    await renderTheSpaAt(`/contacts/${ADA}`)

    const profile = await screen.findByRole('link', { name: /linkedin\.com\/in\/ada-lovelace$/ })
    expect(profile).toHaveAttribute('href', ADA_ON_LINKEDIN)
    expect(profile).toHaveAttribute('target', '_blank')
    expect(profile).toHaveAttribute('rel', 'noopener noreferrer')
  })

  it('shows the links masked, no link to follow, to a reader without the right', async () => {
    theApiAnswers(
      theContact({
        masked: true,
        contactDetails: { links: [{ source: '***', identifier: '***', address: '***' }] },
      }),
      [],
    )

    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByText('***')).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: /linkedin/i })).not.toBeInTheDocument()
  })

  it('opens the sheet of the contact holding a link refused, its own contact details closed', async () => {
    const user = userEvent.setup()
    const GRACE = '0190a1c0-0000-7000-8000-000000000002'
    const grace = theContact({
      id: GRACE,
      name: { firstName: 'Grace', lastName: 'Hopper' },
      contactDetails: { email: 'grace@acme.test', phoneNumber: null, language: null, links: [] },
      _links: {
        self: { href: `/api/contacts/${GRACE}`, method: 'GET' },
        changeContactDetails: { href: `/api/contacts/${GRACE}/contact-details`, method: 'PATCH' },
      },
    })
    const heldByAda = {
      title: 'Validation Failed',
      status: 422,
      violations: [
        {
          propertyPath: 'links',
          title: 'Ada Lovelace already has this link',
          reason: 'referenceAlreadyUsed',
          context: { holder: 'Ada Lovelace', holderId: ADA },
        },
      ],
    }
    theApi.mockImplementation(async (input, init) => {
      const { pathname } = new URL(input instanceof Request ? input.url : String(input))
      if ((input instanceof Request ? input.method : init?.method) === 'PATCH') {
        return Response.json(heldByAda, { status: 422 })
      }
      const answers: Record<string, unknown> = {
        '/api/me': me,
        [`/api/contacts/${ADA}`]: theContact({
          _links: {
            self: { href: `/api/contacts/${ADA}`, method: 'GET' },
            changeContactDetails: { href: `/api/contacts/${ADA}/contact-details`, method: 'PATCH' },
          },
        }),
        [`/api/contacts/${GRACE}`]: grace,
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
      }
      return Response.json(answers[pathname] ?? { items: [], _links: {} })
    })
    await renderTheSpaAt(`/contacts/${GRACE}`)

    await user.click(await screen.findByRole('button', { name: /^Modifier\s:\sCoordonnées$/ }))
    await user.type(await screen.findByLabelText(/^Ajouter un lien/), `${ADA_ON_LINKEDIN}{Enter}`)
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
    await user.click(await screen.findByRole('link', { name: 'Voir la fiche d’Ada Lovelace' }))

    expect(await screen.findByRole('heading', { name: 'Ada Lovelace' })).toBeInTheDocument()
    expect(screen.getByText('ada@acme.test')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Enregistrer' })).not.toBeInTheDocument()
  })
})

/**
 * The API serves the contact, whose timeline offers to log an exchange, and whose to-dos offer to note one unless
 * told otherwise. It takes the exchange and the to-do.
 */
function theApiTakesTheNoting({ toDoOffered = true } = {}) {
  theApiServesTheToDo(aTimeline(true))
  const theCard = theApi.getMockImplementation()
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname } = new URL(request.url)
    if (request.method === 'POST' && pathname === `/api/contacts/${ADA}/exchanges`) {
      return Response.json(aTimeline(true), { status: 201 })
    }
    if (request.method === 'POST' && pathname === `/api/contacts/${ADA}/to-dos`) {
      return Response.json(theCV, { status: 201 })
    }
    if (pathname === `/api/contacts/${ADA}/to-dos`) {
      return Response.json({
        toDos: [],
        _links: {
          self: { href: pathname, method: 'GET' },
          ...(toDoOffered && { noteToDo: { href: pathname, method: 'POST' } }),
        },
      })
    }
    return theCard ? theCard(input) : Response.error()
  })
}

/** Where the API received an exchange to log. */
const exchangeSent = () => {
  const noting = theApi.mock.calls
    .map(([request]) => request as Request)
    .find((request) => request.method === 'POST' && request.url.endsWith('/exchanges'))
  return noting && new URL(noting.url).pathname
}

/** What the API received to note a to-do. */
async function toDoSent() {
  const noting = theApi.mock.calls
    .map(([request]) => request as Request)
    .find((request) => request.method === 'POST' && request.url.endsWith('/to-dos'))
  return noting && { path: new URL(noting.url).pathname, body: JSON.parse(await noting.clone().text()) }
}

describe('an exchange logged on a contact’s card', () => {
  afterEach(() => theApi.mockReset())

  it('is followed by a to-do for the contact, when the member adds one', async () => {
    theApiTakesTheNoting()
    await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('button', { name: /^Noter/ }))
    await userEvent.click(await screen.findByRole('button', { name: /^Enregistrer/ }))
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter une action' }))
    const adding = await screen.findByRole('dialog', { name: 'Ajouter une action' })
    expect(adding).toHaveAccessibleDescription('Ce qu’il reste à faire après cet échange avec Ada Lovelace.')
    await userEvent.type(within(adding).getByLabelText('Ce qu’il y a à faire'), 'Envoyer le CV{Enter}')

    await expect
      .poll(toDoSent)
      .toMatchObject({ path: `/api/contacts/${ADA}/to-dos`, body: { text: 'Envoyer le CV' } })
  })

  it('is sent for the contact, then the dialog closes', async () => {
    theApiTakesTheNoting({ toDoOffered: false })
    await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('button', { name: /^Noter/ }))
    await userEvent.click(await screen.findByRole('button', { name: /^Enregistrer/ }))

    await expect.poll(exchangeSent).toBe(`/api/contacts/${ADA}/exchanges`)
    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument(),
    )
  })

  it('offers no to-do while the contact’s to-dos offer none', async () => {
    theApiTakesTheNoting({ toDoOffered: false })
    await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('button', { name: /^Noter/ }))
    await userEvent.click(await screen.findByRole('button', { name: /^Enregistrer/ }))

    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument(),
    )
    expect(screen.queryByRole('button', { name: 'Ajouter une action' })).not.toBeInTheDocument()
  })
})

type Offered = { note?: boolean; plan?: boolean; toDo?: boolean }

const link = (href: string, method = 'GET') => ({ href, method })

/**
 * The API serves my account and the contact, with their exchanges, their to-dos and the links given. Their timeline
 * and their to-dos offer the gestures given. Their other lists are empty.
 */
function theApiServesTheCard(
  { note = true, plan = true, toDo = true }: Offered = {},
  contact: Partial<Contact> = {},
  links: Partial<Contact['_links']> = {},
  upcoming: Exchange[] = [],
) {
  const exchanges = `/api/contacts/${ADA}/exchanges`
  const toDos = `/api/contacts/${ADA}/to-dos`
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL((input as Request).url)
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections') } },
      '/api/me/reminders': { enabled: false, minutesBefore: 10, _links: { self: link('/api/me/reminders') } },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      [`/api/contacts/${ADA}`]: theContact({
        ...contact,
        _links: {
          self: link(`/api/contacts/${ADA}`),
          exchanges: link(exchanges),
          toDos: link(toDos),
          ...links,
        },
      }),
      [exchanges]: {
        items: [],
        _links: {
          self: link(exchanges),
          ...(note && { noteExchange: link(exchanges, 'POST') }),
          ...(plan && { planExchange: link(`/api/contacts/${ADA}/upcoming-exchanges`, 'POST') }),
        },
      },
      [toDos]: { toDos: [], _links: { self: link(toDos), ...(toDo && { noteToDo: link(toDos, 'POST') }) } },
      [`/api/contacts/${ADA}/upcoming-exchanges`]: {
        items: upcoming,
        _links: { self: link(`/api/contacts/${ADA}/upcoming-exchanges`) },
      },
      [`/api/contacts/${ADA}/tags`]: {
        tags: [],
        inherited: [],
        automatic: [],
        _links: { self: link(`/api/contacts/${ADA}/tags`) },
      },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

/** The card's header, once the feed is read. */
async function theHeader() {
  await renderTheSpaAt(`/contacts/${ADA}`)
  await screen.findByRole('region', { name: 'Fil d’activité', busy: false })
  const heading = screen.getByRole('heading', { name: 'Ada Lovelace', level: 1 })
  return heading.closest('header') as HTMLElement
}

describe('the gestures in a contact card’s header', () => {
  afterEach(() => {
    vi.useRealTimers()
    theApi.mockReset()
  })

  it('offers « Noter » first, then « Planifier » and « Action », each with its key', async () => {
    theApiServesTheCard()
    const header = await theHeader()

    await waitFor(() =>
      expect(
        within(header)
          .getAllByRole('button', { name: /^(Noter|Planifier|Action)/ })
          .map((button) => [button.textContent?.trim(), button.getAttribute('aria-keyshortcuts')]),
      ).toEqual([
        ['Noter L', 'L'],
        ['Planifier P', 'P'],
        ['Action A', 'A'],
      ]),
    )
  })

  it.each([
    ['Noter', { note: false }, ['Planifier', 'Action']],
    ['Planifier', { plan: false }, ['Noter', 'Action']],
    ['Action', { toDo: false }, ['Noter', 'Planifier']],
  ])('leaves « %s » out when its link is not in the answer', async (_, offered, shown) => {
    theApiServesTheCard(offered)
    const header = await theHeader()

    await waitFor(() =>
      expect(
        within(header)
          .getAllByRole('button', { name: /^(Noter|Planifier|Action)/ })
          .map((button) => button.textContent?.trim().split(' ')[0]),
      ).toEqual(shown),
    )
  })

  it('logs an exchange with the contact from « Noter »', async () => {
    theApiServesTheCard()
    const header = await theHeader()

    await userEvent.click(await within(header).findByRole('button', { name: /^Noter/ }))

    expect(await screen.findByRole('dialog', { name: 'Noter un échange' })).toHaveAccessibleDescription(
      'Un appel, un message ou un rendez-vous avec Ada Lovelace.',
    )
  })

  it('plans an exchange with the contact from « Planifier »', async () => {
    theApiServesTheCard()
    const header = await theHeader()

    await userEvent.click(await within(header).findByRole('button', { name: /^Planifier/ }))

    expect(await screen.findByRole('dialog', { name: 'Planifier' })).toHaveAccessibleDescription(
      'Un appel, un rendez-vous ou une visio à venir avec Ada Lovelace.',
    )
  })

  it('proposes the address of the contact’s organization as the place of a meeting planned from « Planifier »', async () => {
    theApiServesTheCard()
    const theCard = theApi.getMockImplementation() as typeof fetch
    theApi.mockImplementation(async (input) =>
      new URL((input as Request).url).pathname === `/api/contacts/${ADA}/meeting-place`
        ? Response.json({
            address: {
              street: '2 boulevard du Général Martial Valin',
              postalCode: '75015',
              city: 'Paris',
              country: 'FR',
            },
          })
        : theCard(input),
    )
    const header = await theHeader()

    await userEvent.click(await within(header).findByRole('button', { name: /^Planifier/ }))
    const planning = await screen.findByRole('dialog', { name: 'Planifier' })
    await userEvent.click(await within(planning).findByLabelText('Rendez-vous'))

    expect(within(planning).getByLabelText(/^Lieu/)).toHaveValue(
      '2 boulevard du Général Martial Valin, 75015 Paris, France',
    )
  })

  it('warns from « Planifier » that the zone of one of the contact’s organizations is on holiday that day', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2027-02-08T08:00'))
    theApiServesTheCard()
    const theCard = theApi.getMockImplementation() as typeof fetch
    theApi.mockImplementation(async (input) =>
      new URL((input as Request).url).pathname === `/api/contacts/${ADA}/organizations`
        ? Response.json({
            items: [
              { id: ADA, name: 'Safran', postalCode: '75015', city: 'Paris', country: 'FR', _links: {} },
              {
                id: ADA,
                name: 'Alsatis',
                postalCode: '67000',
                city: 'Strasbourg',
                country: 'FR',
                _links: {},
              },
            ],
          })
        : theCard(input),
    )
    const header = await theHeader()

    await userEvent.click(await within(header).findByRole('button', { name: /^Planifier/ }))
    const planning = await screen.findByRole('dialog', { name: 'Planifier' })

    expect(
      await within(planning).findByText('Paris est en zone C, en vacances d’hiver ce jour-là.'),
    ).toBeInTheDocument()
    expect(within(planning).queryByText(/Strasbourg/)).not.toBeInTheDocument()
  })

  it('closes « Nouvelle action à faire » on Escape, and opens it again on A', async () => {
    theApiServesTheCard()
    const header = await theHeader()
    await within(header).findByRole('button', { name: /^Action/ })
    await userEvent.keyboard('a')
    await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })

    await userEvent.keyboard('{Escape}')
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    await userEvent.keyboard('a')

    expect(await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })).toBeInTheDocument()
  })

  it('notes a to-do for the contact on A', async () => {
    theApiServesTheCard()
    const header = await theHeader()
    await within(header).findByRole('button', { name: /^Action/ })

    await userEvent.keyboard('a')

    const adding = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    expect(adding).toHaveTextContent('Pour Ada Lovelace')
    expect(await within(adding).findByLabelText('Ce qu’il y a à faire')).toHaveFocus()
  })

  it('offers no gesture on a contact who does not link their exchanges', async () => {
    theApiAnswers(theContact({}), [])
    await renderTheSpaAt(`/contacts/${ADA}`)

    const heading = await screen.findByRole('heading', { name: 'Ada Lovelace', level: 1 })
    await theAnswersRead()
    expect(
      within(heading.closest('header') as HTMLElement).queryByRole('button', {
        name: /^(Noter|Planifier|Action)/,
      }),
    ).not.toBeInTheDocument()
  })
})

describe('the « … » menu in a contact card’s header', () => {
  afterEach(() => theApi.mockReset())

  const forget = { forget: link(`/api/contacts/${ADA}`, 'DELETE') }

  it('holds « Oublier ce contact », which asks for a confirmation first', async () => {
    theApiServesTheCard({}, {}, forget)
    const header = await theHeader()
    expect(within(header).queryByRole('button', { name: 'Oublier ce contact' })).not.toBeInTheDocument()

    await userEvent.click(within(header).getByRole('button', { name: 'Autres actions' }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Oublier ce contact' }))

    const confirmation = await screen.findByRole('dialog', { name: /^Effacer la fiche.+Ada Lovelace/ })
    expect(within(confirmation).getByRole('button', { name: 'Effacer définitivement' })).toBeInTheDocument()
    expect(theApi.mock.calls.some(([request]) => (request as Request).method === 'DELETE')).toBe(false)
  })

  it('forgets the contact once confirmed, and goes back to the contacts', async () => {
    theApiServesTheCard({}, {}, forget)
    const router = await renderTheSpaAt(`/contacts/${ADA}`)
    const heading = await screen.findByRole('heading', { name: 'Ada Lovelace', level: 1 })

    await userEvent.click(
      within(heading.closest('header') as HTMLElement).getByRole('button', { name: 'Autres actions' }),
    )
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Oublier ce contact' }))
    await userEvent.click(await screen.findByRole('button', { name: 'Effacer définitivement' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/contacts'))
    const forgetting = theApi.mock.calls
      .map(([request]) => request as Request)
      .find(({ method }) => method === 'DELETE')
    expect(forgetting && new URL(forgetting.url).pathname).toBe(`/api/contacts/${ADA}`)
  })

  it('is left out while the card does not offer to forget the contact', async () => {
    theApiServesTheCard()
    const header = await theHeader()

    expect(within(header).queryByRole('button', { name: 'Autres actions' })).not.toBeInTheDocument()
  })
})

describe('the activity first on a contact’s card', () => {
  afterEach(() => theApi.mockReset())

  const RAIL = 'Le contact et ses coordonnées'
  const theRail = () => screen.queryByRole('complementary', { name: RAIL })

  it('tells in its feed what is to come, what is to do, then what is past', async () => {
    theApiServesTheCard({}, {}, {}, [aVideoCallTomorrowAt9])
    await renderTheSpaAt(`/contacts/${ADA}`)

    const feed = await screen.findByRole('region', { name: 'Fil d’activité', busy: false })
    expect(
      within(feed)
        .getAllByRole('heading', { level: 3 })
        .map((title) => title.textContent),
    ).toEqual(['À venir', 'À faire', 'Passés'])
  })

  it('keeps the feed under its skeleton, and the rail back, while the to-dos are still loading', async () => {
    theApiServesTheCard()
    const theCard = theApi.getMockImplementation() as typeof fetch
    theApi.mockImplementation(async (input) =>
      new URL((input as Request).url).pathname === `/api/contacts/${ADA}/to-dos`
        ? new Promise<Response>(() => {})
        : theCard(input),
    )
    await renderTheSpaAt(`/contacts/${ADA}`)

    await screen.findByRole('heading', { name: 'Ada Lovelace', level: 1 })
    await theAnswersRead()
    expect(screen.getByRole('region', { name: 'Fil d’activité' })).toHaveAttribute('aria-busy', 'true')
    expect(theRail()).not.toBeInTheDocument()
  })

  it('gathers in the rail, once the feed is read, the contact details, the organizations, the name, the job title, then the tags', async () => {
    theApiServesTheCard({}, {}, { tags: link(`/api/contacts/${ADA}/tags`) })
    await renderTheSpaAt(`/contacts/${ADA}`)

    await screen.findByRole('region', { name: 'Fil d’activité', busy: false })
    const rail = await screen.findByRole('complementary', { name: RAIL })
    await waitFor(() =>
      expect(
        within(rail)
          .getAllByText(/^(Coordonnées|Organisations|Nom|Fonction|Tags)$/, {
            selector: '[data-slot="card-title"]',
          })
          .map((title) => title.textContent),
      ).toEqual(['Coordonnées', 'Organisations', 'Nom', 'Fonction', 'Tags']),
    )
  })

  it('keeps the rail back while the feed is still loading', async () => {
    theApiServesTheCard()
    const theCard = theApi.getMockImplementation() as typeof fetch
    theApi.mockImplementation(async (input) =>
      new URL((input as Request).url).pathname === `/api/contacts/${ADA}/exchanges`
        ? new Promise<Response>(() => {})
        : theCard(input),
    )
    await renderTheSpaAt(`/contacts/${ADA}`)

    await screen.findByRole('heading', { name: 'Ada Lovelace', level: 1 })
    await theAnswersRead()
    expect(screen.getByRole('region', { name: 'Fil d’activité' })).toHaveAttribute('aria-busy', 'true')
    expect(theRail()).not.toBeInTheDocument()
  })

  it('shows the rail at once on a card that links no exchange', async () => {
    theApiAnswers(theContact({}), [])
    await renderTheSpaAt(`/contacts/${ADA}`)

    expect(await screen.findByRole('complementary', { name: RAIL })).toBeInTheDocument()
    expect(screen.queryByRole('region', { name: 'Fil d’activité' })).not.toBeInTheDocument()
  })

  it('offers nothing to change and no masked address to follow to a reader without the right to personal data', async () => {
    theApiServesTheCard(
      {},
      { masked: true, contactDetails: { email: '***', phoneNumber: '***', language: null, links: [] } },
    )
    await renderTheSpaAt(`/contacts/${ADA}`)

    const rail = await screen.findByRole('complementary', { name: RAIL })
    expect(within(rail).queryByRole('button', { name: /^Modifier/ })).not.toBeInTheDocument()
    expect(within(rail).queryByRole('link', { name: '***' })).not.toBeInTheDocument()
  })
})
