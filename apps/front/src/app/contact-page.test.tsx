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
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const theContact = (contact: Partial<Contact>): Contact => ({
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

/** The contact links their to-dos, and their exchanges unless told otherwise. */
const linksOfTheContact = (withTheirExchanges: boolean) => ({
  self: { href: `/api/contacts/${ADA}`, method: 'GET' },
  ...(withTheirExchanges && withItsExchanges),
  toDos: { href: `/api/contacts/${ADA}/to-dos`, method: 'GET' },
})

/** The API serves the contact, their exchanges and their to-do, then ticks the to-do off. */
function theApiServesTheToDo(timeline: ReturnType<typeof aTimeline>, withTheirExchanges = true) {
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
      [`/api/contacts/${ADA}`]: theContact({ _links: linksOfTheContact(withTheirExchanges) }),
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

  it('offers nothing to log while the timeline does not offer it', async () => {
    theApiServesTheToDo(aTimeline(false))
    await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('checkbox', { name: /^Cocher.+Envoyer mon CV/ }))

    expect(await screen.findByText('Action faite')).toBeInTheDocument()
    await theAnswersRead()
    expect(screen.queryByText('Noter l’échange ?')).not.toBeInTheDocument()
  })

  it('offers nothing to log while the contact does not link their exchanges', async () => {
    theApiServesTheToDo(aTimeline(true), false)
    await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('checkbox', { name: /^Cocher.+Envoyer mon CV/ }))

    expect(await screen.findByText('Action faite')).toBeInTheDocument()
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

    await userEvent.click(await screen.findByRole('button', { name: 'Noter un échange' }))
    await userEvent.click(await screen.findByRole('button', { name: /^Enregistrer/ }))
    await userEvent.click(await screen.findByRole('button', { name: 'Ajouter une action' }))
    const adding = await screen.findByRole('dialog', { name: 'Ajouter une action' })
    await userEvent.type(within(adding).getByLabelText('Ce qu’il y a à faire'), 'Envoyer le CV{Enter}')

    await expect
      .poll(toDoSent)
      .toMatchObject({ path: `/api/contacts/${ADA}/to-dos`, body: { text: 'Envoyer le CV' } })
  })

  it('offers no to-do while the contact’s to-dos offer none', async () => {
    theApiTakesTheNoting({ toDoOffered: false })
    await renderTheSpaAt(`/contacts/${ADA}`)

    await userEvent.click(await screen.findByRole('button', { name: 'Noter un échange' }))
    await userEvent.click(await screen.findByRole('button', { name: /^Enregistrer/ }))

    await waitFor(() =>
      expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument(),
    )
    expect(screen.queryByRole('button', { name: 'Ajouter une action' })).not.toBeInTheDocument()
  })
})
