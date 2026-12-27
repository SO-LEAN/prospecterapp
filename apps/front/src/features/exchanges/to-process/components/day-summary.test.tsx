import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { startOfDay } from '../../calendar/dates'
import { type MyDay, myDayQuery } from '../../my-day/queries'
import { type ExchangesToProcess, exchangesToProcessQuery } from '../queries'
import { DaySummary } from './day-summary'

/** Friday 13 November 2026, 10:00 in the browser's time zone. */
const NOW = new Date(2026, 10, 13, 10, 0)

const nothingToProcess: ExchangesToProcess = {
  items: [],
  toDos: [],
  contactsToAttach: [],
  toFollowUp: 0,
  sleepingOpportunities: 0,
  _links: { self: { href: '/api/me/exchanges-to-process', method: 'GET' } },
}

const anEmptyDay: MyDay = {
  today: [],
  next: [],
  upcoming: 0,
  _links: { self: { href: '/api/me/day', method: 'GET' } },
}

/** Grace Hopper, waiting to be attached: one thing to process. */
const aContactToAttach = (id: string): ExchangesToProcess['contactsToAttach'][number] => ({
  id,
  name: { firstName: 'Grace', lastName: 'Hopper' },
  email: 'grace@acme.fr',
  lastMeetingAt: NOW.toISOString(),
  erasableFrom: new Date(2026, 11, 13).toISOString(),
  _links: { self: { href: `/api/contacts/${id}`, method: 'GET' } },
})

/** A call planned today with Ada Lovelace. */
const aDayExchange = (id: string): MyDay['today'][number] => ({
  exchange: {
    id,
    channel: 'call',
    direction: 'outbound',
    occurredAt: new Date(2026, 10, 13, 15, 0).toISOString(),
    status: 'planned',
    durationInMinutes: 30,
    textFlagged: false,
    textToRedact: false,
    toRedact: false,
    organizationIds: [],
    attachmentCount: 0,
    contactToAttach: false,
    bookedByLink: false,
    createdByAnAI: false,
    _links: { self: { href: `/api/exchanges/${id}`, method: 'GET' } },
  },
  interlocutor: { kind: 'person', id: `ada-${id}`, name: 'Ada Lovelace', presence: 'present' },
})

function showTheSummary(toProcess: ExchangesToProcess, myDay: MyDay = anEmptyDay) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  queryClient.setQueryData(exchangesToProcessQuery().queryKey, toProcess)
  queryClient.setQueryData(myDayQuery(startOfDay(NOW)).queryKey, myDay)
  render(
    <QueryClientProvider client={queryClient}>
      <DaySummary />
    </QueryClientProvider>,
  )
}

beforeEach(() => {
  vi.setSystemTime(NOW)
})

describe('the summary of my day', () => {
  it('says the day, its week and how many things are to process', () => {
    showTheSummary({
      ...nothingToProcess,
      contactsToAttach: [aContactToAttach('a'), aContactToAttach('b'), aContactToAttach('c')],
    })

    expect(
      screen.getByText(/^Vendredi 13 novembre 2026, semaine 46\. 3 choses à traiter/),
    ).toBeInTheDocument()
  })

  it('says how many exchanges are planned today', () => {
    showTheSummary(nothingToProcess, { ...anEmptyDay, today: [aDayExchange('a'), aDayExchange('b')] })

    expect(screen.getByText(/, 2 échanges prévus aujourd’hui\.$/)).toBeInTheDocument()
  })

  it('says in words that nothing is to process and that no exchange is planned', () => {
    showTheSummary(nothingToProcess)

    expect(screen.getByText(/\. Rien à traiter, aucun échange prévu aujourd’hui\.$/)).toBeInTheDocument()
  })

  it('says in words that one thing is to process and one exchange is planned', () => {
    showTheSummary(
      { ...nothingToProcess, contactsToAttach: [aContactToAttach('a')] },
      { ...anEmptyDay, today: [aDayExchange('a')] },
    )

    expect(screen.getByText(/\. Une chose à traiter, un échange prévu aujourd’hui\.$/)).toBeInTheDocument()
  })

  it('says how many opportunities sleep', () => {
    showTheSummary({ ...nothingToProcess, sleepingOpportunities: 2 })

    expect(
      screen.getByText(/\. Rien à traiter, aucun échange prévu aujourd’hui\. 2 opportunités dorment\.$/),
    ).toBeInTheDocument()
  })

  it('says in words that one opportunity sleeps', () => {
    showTheSummary({ ...nothingToProcess, sleepingOpportunities: 1 })

    expect(screen.getByText(/aujourd’hui\. Une opportunité dort\.$/)).toBeInTheDocument()
  })
})
