import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { ListedOpportunity, Opportunity } from '../queries'
import { OpportunitiesSection } from './opportunities-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

afterEach(() => theApi.mockReset())

const SAFRAN = '0190a1c0-0000-7000-8000-0000000000b1'
const ALTEN = '0190a1c0-0000-7000-8000-0000000000b2'
const AUDIT = '0190a1c0-0000-7000-8000-0000000000a1'
const TMA = '0190a1c0-0000-7000-8000-0000000000a2'
const CALL = '0190a1c0-0000-7000-8000-0000000000e1'

const anOpportunity = (opportunity: Partial<Opportunity>): Opportunity => ({
  id: TMA,
  name: 'TMA 2027',
  organization: { id: SAFRAN, name: 'Safran SA' },
  endClient: null,
  interlocutor: null,
  stage: 'qualification',
  dailyRate: 65000,
  startsOn: null,
  days: null,
  estimatedAmount: null,
  timeline: [
    { stage: 'discovery', enteredAt: '2026-11-10T09:00:00+00:00' },
    { stage: 'qualification', enteredAt: '2026-11-14T15:30:00+00:00' },
  ],
  outcome: null,
  lossReason: null,
  lossComment: null,
  closedAt: null,
  openedFrom: null,
  exchanges: [],
  createdAt: '2026-11-10T09:00:00+00:00',
  modifiedAt: '2026-11-14T15:30:00+00:00',
  _links: {
    self: { href: `/api/opportunities/${TMA}`, method: 'GET' },
    organization: { href: `/api/organizations/${SAFRAN}`, method: 'GET' },
  },
  ...opportunity,
})

const tma: ListedOpportunity = { opportunity: anOpportunity({}), via: null }

/** « Audit SI 2027 », won after its discovery, with a call linked to it. */
const audit: ListedOpportunity = {
  opportunity: anOpportunity({
    id: AUDIT,
    name: 'Audit SI 2027',
    stage: 'discovery',
    dailyRate: null,
    timeline: [{ stage: 'discovery', enteredAt: '2026-11-02T09:00:00+00:00' }],
    outcome: 'won',
    closedAt: '2026-11-16T10:00:00+00:00',
    exchanges: [
      {
        id: CALL,
        _links: { self: { href: `/api/exchanges/${CALL}`, method: 'GET' } },
      },
    ],
  }),
  via: null,
}

function renderTheSection(opportunities: ListedOpportunity[]) {
  theApi.mockImplementation(async () =>
    Response.json({
      id: CALL,
      channel: 'call',
      occurredAt: '2026-11-09T14:00:00+00:00',
    }),
  )
  render(
    <QueryClientProvider client={new QueryClient()}>
      <OpportunitiesSection opportunities={opportunities} />
    </QueryClientProvider>,
  )
}

const theSection = () => screen.getByRole('region', { name: 'Opportunités' })

const theOpportunities = () =>
  within(within(theSection()).getByRole('list', { name: 'Opportunités' }))
    .getAllByRole('listitem')
    .filter((item) => item.parentElement?.getAttribute('aria-label') === 'Opportunités')

describe('OpportunitiesSection', () => {
  it('lists the opportunities in the order the API gives them', () => {
    renderTheSection([tma, audit])

    expect(theOpportunities().map((item) => within(item).getAllByRole('button')[0]?.textContent)).toEqual([
      'TMA 2027',
      'Audit SI 2027',
    ])
  })

  it('shows each one’s stage, or its outcome once closed', () => {
    renderTheSection([tma, audit])

    const [first, second] = theOpportunities()
    expect(first).toHaveTextContent('Qualification')
    expect(second).toHaveTextContent('Gagnée')
  })

  it('shows each one’s daily rate, when it has one', () => {
    renderTheSection([tma, audit])

    const [first, second] = theOpportunities()
    expect(first).toHaveTextContent('650 €/j')
    expect(second).not.toHaveTextContent('/j')
  })

  it('draws each one’s timeline at a glance: the stages it entered, then its outcome', () => {
    renderTheSection([tma, audit])

    const [first, second] = theOpportunities()
    expect(within(first as HTMLElement).getByRole('img')).toHaveAccessibleName(
      'Frise\u00a0: Découverte, Qualification',
    )
    expect(within(second as HTMLElement).getByRole('img')).toHaveAccessibleName(
      'Frise\u00a0: Découverte, Gagnée',
    )
  })

  it('names the IT services company that brings an opportunity to its end client', () => {
    renderTheSection([{ ...tma, via: { id: ALTEN, name: 'Alten' } }])

    expect(theOpportunities()[0]).toHaveTextContent('via Alten')
  })

  it('unfolds an opportunity on its timeline: each stage with its day, the exchanges linked, its outcome', async () => {
    renderTheSection([tma, audit])

    const name = screen.getByRole('button', { name: 'Audit SI 2027' })
    expect(name).toHaveAttribute('aria-expanded', 'false')
    await userEvent.click(name)

    expect(name).toHaveAttribute('aria-expanded', 'true')
    const unfolded = theOpportunities()[1] as HTMLElement
    expect(
      within(within(unfolded).getByRole('list', { name: 'Frise' }))
        .getAllByRole('listitem')
        .map((entry) => entry.textContent),
    ).toEqual(['DécouverteEntrée le lun. 2 nov. · 9h00', 'GagnéeLe lun. 16 nov. · 10h00'])
    expect(
      await within(within(unfolded).getByRole('list', { name: 'Échanges' })).findByText(
        'Appel · lun. 9 nov. · 14h00',
      ),
    ).toBeInTheDocument()
  })

  it('folds an unfolded opportunity again', async () => {
    renderTheSection([audit])

    await userEvent.click(screen.getByRole('button', { name: 'Audit SI 2027' }))
    await userEvent.click(screen.getByRole('button', { name: 'Audit SI 2027' }))

    expect(screen.queryByRole('list', { name: 'Frise' })).not.toBeInTheDocument()
  })

  it('says when there is no opportunity yet', () => {
    renderTheSection([])

    expect(theSection()).toHaveTextContent('Aucune opportunité pour l’instant.')
  })
})
