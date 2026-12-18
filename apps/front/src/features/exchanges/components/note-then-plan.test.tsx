import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { type ReactNode, useState } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { withMySalesCalendar } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { chooseTheShortcut } from '@/test/sales-date-picker'
import { chooseInTheSentence } from '@/test/sentence'
import {
  type OrganizationTimeline,
  organizationTimelineQuery,
  organizationUpcomingQuery,
  type Timeline,
  timelineQuery,
  upcomingQuery,
} from '../queries'
import { NoteAnExchangeWithTheContact, PlanAnExchangeWithTheContact } from './contact-activity-feed'
import {
  NoteAnExchangeWithTheOrganization,
  NoteTheExchangeWithTheOrganization,
  PlanAnExchangeWithTheOrganization,
} from './organization-activity-feed'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ADA = '0190a1c0-0000-7000-8000-000000000001'
const ACME = '0190a1c0-0000-7000-8000-000000000002'
const NOTED = '0190a1c0-0000-7000-8000-000000000010'

/** Where an interlocutor's exchanges are logged, and where they are planned, from either of their timelines' paths. */
const loggedAt = (path: string) => path.replace(/\/upcoming-exchanges$/, '/exchanges')
const plannedAt = (path: string) => loggedAt(path).replace(/\/exchanges$/, '/upcoming-exchanges')

/** A timeline with no exchange yet, which offers to log and to plan. */
const anEmptyTimeline = (path: string): Timeline => ({
  items: [],
  _links: {
    self: { href: path, method: 'GET' },
    noteExchange: { href: loggedAt(path), method: 'POST' },
    planExchange: { href: plannedAt(path), method: 'POST' },
  },
})

/** The API logs and plans. The timelines are empty, and any other reading returns nothing. */
function theApiAnswers() {
  theApi.mockImplementation(async (request) => {
    const { method, url } = request as Request
    const path = new URL(url).pathname
    if (method === 'POST')
      return Response.json(
        { ...anEmptyTimeline(path), toRedact: 0 },
        { status: 201, headers: { Location: `/api/exchanges/${NOTED}` } },
      )
    if (path.endsWith('exchanges')) return Response.json({ ...anEmptyTimeline(path), toRedact: 0 })
    return Response.json({ items: [], _links: { self: { href: path, method: 'GET' } } })
  })
}

async function renderWith(card: ReactNode, queryClient: QueryClient) {
  await renderInARouter(<QueryClientProvider client={queryClient}>{card}</QueryClientProvider>)
  return userEvent.setup()
}

/** Logs the meeting, then plans what follows for tomorrow at 9. */
async function noteThenPlan(user: ReturnType<typeof userEvent.setup>) {
  await noteThenChooseToPlan(user)
  await chooseTheShortcut(user, 'Demain', 'Quand')
  await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
}

/** The logging that the API received. */
async function notingSent() {
  const noting = theApi.mock.calls
    .map(([request]) => request as Request)
    .find((request) => request.method === 'POST' && request.url.endsWith('/exchanges'))
  return noting && { path: new URL(noting.url).pathname, body: JSON.parse(await noting.clone().text()) }
}

/** The planning that the API received after the logging. */
async function planningSent() {
  const planning = theApi.mock.calls
    .map(([request]) => request as Request)
    .find((request) => request.method === 'POST' && request.url.endsWith('/upcoming-exchanges'))
  return planning && { path: new URL(planning.url).pathname, body: JSON.parse(await planning.clone().text()) }
}

const aCache = () =>
  withMySalesCalendar(
    new QueryClient({ defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } } }),
  )

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

/** The contact's card, its timeline empty. */
async function renderTheContactCard() {
  const queryClient = aCache()
  const timeline = anEmptyTimeline(`/api/contacts/${ADA}/exchanges`)
  queryClient.setQueryData(timelineQuery(ADA).queryKey, { pages: [timeline], pageParams: [undefined] })
  queryClient.setQueryData(upcomingQuery(ADA).queryKey, { pages: [timeline], pageParams: [undefined] })
  return renderWith(<TheContactCardsGestures />, queryClient)
}

/** The gestures the contact card's header opens, each from its button. */
function TheContactCardsGestures() {
  const [started, setStarted] = useState<'note' | 'plan' | null>(null)
  const openedBy = (gesture: 'note' | 'plan') => ({
    open: started === gesture,
    onClose: () => setStarted(null),
  })

  return (
    <>
      <button type="button" onClick={() => setStarted('note')}>
        Noter un échange
      </button>
      <button type="button" onClick={() => setStarted('plan')}>
        Planifier
      </button>
      <NoteAnExchangeWithTheContact
        contactId={ADA}
        contactName="Ada Lovelace"
        mayPlan
        openedByThePage={openedBy('note')}
      />
      <PlanAnExchangeWithTheContact
        contactId={ADA}
        contactName="Ada Lovelace"
        openedByThePage={openedBy('plan')}
      />
    </>
  )
}

/** The organization's card, its timeline empty. */
async function renderTheOrganizationCard() {
  const queryClient = aCache()
  const timeline: OrganizationTimeline = {
    items: [],
    toRedact: 0,
    _links: anEmptyTimeline(`/api/organizations/${ACME}/exchanges`)._links,
  }
  queryClient.setQueryData(organizationTimelineQuery(ACME).queryKey, {
    pages: [timeline],
    pageParams: [undefined],
  })
  queryClient.setQueryData(organizationUpcomingQuery(ACME).queryKey, {
    pages: [timeline],
    pageParams: [undefined],
  })
  return renderWith(<TheOrganizationCardsGestures />, queryClient)
}

/** The gestures the organization card's header opens, each from its button. */
function TheOrganizationCardsGestures() {
  const [started, setStarted] = useState<'note' | 'plan' | null>(null)
  const interlocutors = { organization: 'ACME', contacts: [] }
  const openedBy = (gesture: 'note' | 'plan') => ({
    open: started === gesture,
    onClose: () => setStarted(null),
  })

  return (
    <>
      <button type="button" onClick={() => setStarted('note')}>
        Noter un échange
      </button>
      <button type="button" onClick={() => setStarted('plan')}>
        Planifier
      </button>
      <NoteAnExchangeWithTheOrganization
        organizationId={ACME}
        interlocutors={interlocutors}
        mayPlan
        openedByThePage={openedBy('note')}
      />
      <PlanAnExchangeWithTheOrganization
        organizationId={ACME}
        interlocutors={interlocutors}
        openedByThePage={openedBy('plan')}
      />
    </>
  )
}

/** Logs the meeting, then chooses to plan what follows. */
async function noteThenChooseToPlan(user: ReturnType<typeof userEvent.setup>) {
  await user.click(screen.getByRole('button', { name: 'Noter un échange' }))
  await chooseInTheSentence(user, 'Canal', 'Rendez-vous')
  await user.click(screen.getByRole('button', { name: /^Enregistrer/ }))
  await user.click(await screen.findByRole('button', { name: 'Planifier la suite' }))
}

describe('noting an exchange, then planning what follows', () => {
  it('titles the window after the planning of what follows', async () => {
    theApiAnswers()
    const user = await renderTheContactCard()

    await noteThenChooseToPlan(user)

    const window = screen.getByRole('dialog', { name: 'Planifier la suite' })
    expect(window).toHaveAccessibleDescription(
      'Un appel, un rendez-vous ou une visio à venir avec Ada Lovelace.',
    )
    expect(screen.queryByRole('dialog', { name: 'Noter un échange' })).not.toBeInTheDocument()
  })

  it('titles the window after the planning of what follows on the organization card too', async () => {
    theApiAnswers()
    const user = await renderTheOrganizationCard()

    await noteThenChooseToPlan(user)

    expect(screen.getByRole('dialog', { name: 'Planifier la suite' })).toHaveAccessibleDescription(
      'Un appel, un rendez-vous ou une visio à venir avec ACME.',
    )
  })

  it('titles and describes the planning window opened from the card', async () => {
    theApiAnswers()
    const user = await renderTheContactCard()

    await user.click(screen.getByRole('button', { name: 'Planifier' }))

    expect(screen.getByRole('dialog', { name: 'Planifier' })).toHaveAccessibleDescription(
      'Un appel, un rendez-vous ou une visio à venir avec Ada Lovelace.',
    )
  })

  it('titles the window after the noting again once it is opened again', async () => {
    theApiAnswers()
    const user = await renderTheContactCard()

    await noteThenChooseToPlan(user)
    await user.click(screen.getByRole('button', { name: 'Annuler' }))
    await user.click(screen.getByRole('button', { name: 'Noter un échange' }))

    expect(screen.getByRole('dialog', { name: 'Noter un échange' })).toHaveAccessibleDescription(
      'Un appel, un message ou un rendez-vous avec Ada Lovelace.',
    )
  })

  it('plans with the contact of the card', async () => {
    theApiAnswers()
    const user = await renderTheContactCard()

    await noteThenPlan(user)

    await expect.poll(planningSent).toMatchObject({
      path: `/api/contacts/${ADA}/upcoming-exchanges`,
      body: { channel: 'meeting' },
    })
  })

  it('plans with the organization of the card, the interlocutor the exchange was noted with', async () => {
    theApiAnswers()
    const user = await renderTheOrganizationCard()

    await noteThenPlan(user)

    await expect.poll(planningSent).toMatchObject({
      path: `/api/organizations/${ACME}/upcoming-exchanges`,
      body: { personId: null, exchange: { channel: 'meeting' } },
    })
  })

  it('notes the exchange with the organization of the card', async () => {
    theApiAnswers()
    const user = await renderTheOrganizationCard()

    await noteThenChooseToPlan(user)

    await expect.poll(notingSent).toMatchObject({
      path: `/api/organizations/${ACME}/exchanges`,
      body: { personId: null, exchange: { channel: 'meeting' } },
    })
  })

  it('plans an exchange with the contact from the card’s « Planifier », then closes', async () => {
    theApiAnswers()
    const user = await renderTheContactCard()

    await user.click(screen.getByRole('button', { name: 'Planifier' }))
    await user.click(await screen.findByLabelText('Rendez-vous'))
    await chooseTheShortcut(user, 'Demain', 'Quand')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await expect.poll(planningSent).toMatchObject({
      path: `/api/contacts/${ADA}/upcoming-exchanges`,
      body: { channel: 'meeting' },
    })
    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Planifier' })).not.toBeInTheDocument())
  })

  it('plans an exchange with the organization from the card’s « Planifier »', async () => {
    theApiAnswers()
    const user = await renderTheOrganizationCard()

    await user.click(screen.getByRole('button', { name: 'Planifier' }))
    await user.click(screen.getByLabelText('Rendez-vous'))
    await chooseTheShortcut(user, 'Demain', 'Quand')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await expect.poll(planningSent).toMatchObject({
      path: `/api/organizations/${ACME}/upcoming-exchanges`,
      body: { personId: null, exchange: { channel: 'meeting' } },
    })
    expect(screen.queryByRole('dialog', { name: 'Planifier' })).not.toBeInTheDocument()
  })

  it.each([
    ['the contact’s', renderTheContactCard],
    ['the organization’s', renderTheOrganizationCard],
  ])(
    'warns, planning what follows on %s card, that the prospect’s zone is on holiday',
    async (_card, renderTheCard) => {
      vi.useFakeTimers({ toFake: ['Date'] })
      vi.setSystemTime(ONLY_ZONE_C_ON_HOLIDAY)
      theApiAnswersWithTheProspectInParis()
      const user = await renderTheCard()

      await noteThenChooseToPlan(user)

      expect(
        await screen.findByText('Paris est en zone C, en vacances d’hiver ce jour-là.'),
      ).toBeInTheDocument()
    },
  )
})

/** A Monday morning of zone C's winter holidays, before zone A's and zone B's. */
const ONLY_ZONE_C_ON_HOLIDAY = new Date('2027-02-08T08:00')

const PARIS = { postalCode: '75015', city: 'Paris', country: 'FR' }

/** The API answers as `theApiAnswers`, with Ada's organization and ACME in Paris. */
function theApiAnswersWithTheProspectInParis() {
  theApiAnswers()
  const answers = theApi.getMockImplementation() as typeof fetch
  theApi.mockImplementation(async (request) => {
    const path = new URL((request as Request).url).pathname
    if (path === `/api/contacts/${ADA}/organizations`)
      return Response.json({ items: [{ id: ACME, ...PARIS }] })
    if (path === `/api/organizations/${ACME}`) return Response.json({ id: ACME, address: PARIS })
    return answers(request)
  })
}

describe('the exchange a gesture on an organization’s card led to', () => {
  async function propose(personId: string | null, onClose = vi.fn()) {
    theApiAnswers()
    const user = await renderWith(
      <NoteTheExchangeWithTheOrganization
        organizationId={ACME}
        interlocutors={{ organization: 'ACME', contacts: [{ id: ADA, name: 'Ada Lovelace' }] }}
        personId={personId}
        open
        onClose={onClose}
      />,
      aCache(),
    )
    return { user, dialog: screen.getByRole('dialog', { name: 'Noter un échange' }) }
  }

  it('proposes the exchange with the contact the gesture was for', async () => {
    const { dialog } = await propose(ADA)

    expect(within(dialog).getByRole('button', { name: /^Avec.+Ada Lovelace$/ })).toBeInTheDocument()
  })

  it('proposes the exchange with the organization itself when the gesture was for no contact', async () => {
    const { dialog } = await propose(null)

    expect(within(dialog).getByRole('button', { name: /^Avec.+ACME$/ })).toBeInTheDocument()
  })

  it('notes the exchange with the contact chosen, then closes', async () => {
    const onClose = vi.fn()
    const { user, dialog } = await propose(ADA, onClose)

    await chooseInTheSentence(user, 'Canal', 'Rendez-vous')
    await user.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    await expect.poll(notingSent).toMatchObject({
      path: `/api/organizations/${ACME}/exchanges`,
      body: { personId: ADA, exchange: { channel: 'meeting' } },
    })
    await expect.poll(() => onClose.mock.calls.length).toBe(1)
  })
})
