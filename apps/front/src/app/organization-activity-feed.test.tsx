import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact } from '@/features/contacts/queries'
import type { Exchange, ExchangeDetail, OrganizationTimeline } from '@/features/exchanges/queries'
import type { Organization } from '@/features/organizations/queries'
import type { ToDo } from '@/features/to-dos/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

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
  _links: { self: link('/api/me') },
}

const safran: Organization = {
  id: SAFRAN,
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

describe('an organization’s activity feed', () => {
  afterEach(() => theApi.mockReset())

  it('comes first on the card, and tells what is to come, then what is to do, then what is past', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/organizations/${SAFRAN}`)

    const feed = await screen.findByRole('region', { name: 'Fil d’activité' })
    const parts = await Promise.all(
      ['À venir', 'À faire', 'Passés'].map((name) => within(feed).findByRole('region', { name })),
    )
    expect(parts[0]).toHaveTextContent('Rendez-vous, À venir')
    expect(parts[1]).toHaveTextContent('Envoyer le CV à Nicolas Bonnet')
    expect(parts[2]).toHaveTextContent('Appel, Manqué')
    for (const [index, part] of parts.slice(1).entries()) {
      expect(parts[index]?.compareDocumentPosition(part)).toBe(Node.DOCUMENT_POSITION_FOLLOWING)
    }
    const identity = screen.getByText('Identité')
    expect(feed.compareDocumentPosition(identity)).toBe(Node.DOCUMENT_POSITION_FOLLOWING)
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

    await userEvent.click(within(toCome).getByRole('button', { name: /Rendez-vous, À venir/ }))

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

    expect(await screen.findByText('Action faite')).toBeInTheDocument()
    await theAnswersRead()
    expect(screen.queryByText('Noter l’échange ?')).not.toBeInTheDocument()
  })
})
