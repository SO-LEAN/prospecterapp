import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { queryKeys } from '@/shared/api/keys'
import { type ExchangeOpportunity, OPPORTUNITY } from '../queries'
import { ExchangeOpportunities } from './exchange-opportunities'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const EXCHANGE = '0190a1c0-0000-7000-8000-000000000010'
const AUDIT = '0190a1c0-0000-7000-8000-0000000000a1'
const TMA = '0190a1c0-0000-7000-8000-0000000000a2'
const linkOf = (opportunity: string, method: string) => ({
  href: `/api/opportunities/${opportunity}/exchanges/${EXCHANGE}`,
  method,
})
const selfOf = (opportunity: string) => ({ href: `/api/opportunities/${opportunity}`, method: 'GET' })

/** The exchange shows on the timeline of « Audit SI 2027 », not on that of « TMA 2027 ». */
const twoOpportunities: ExchangeOpportunity[] = [
  {
    id: AUDIT,
    name: 'Audit SI 2027',
    outcome: null,
    linked: true,
    _links: { self: selfOf(AUDIT), unlink: linkOf(AUDIT, 'DELETE') },
  },
  {
    id: TMA,
    name: 'TMA 2027',
    outcome: null,
    linked: false,
    _links: { self: selfOf(TMA), link: linkOf(TMA, 'POST') },
  },
]

function renderTheChoice(opportunities: ExchangeOpportunity[], queryClient = new QueryClient()) {
  render(
    <QueryClientProvider client={queryClient}>
      <ExchangeOpportunities opportunities={opportunities} />
    </QueryClientProvider>,
  )
  return userEvent.setup()
}

/** The methods and paths of the requests sent. */
function requestsSent() {
  const sent: Array<{ method: string; path: string }> = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    sent.push({ method: request.method, path: new URL(request.url).pathname })
    return Response.json({})
  })
  return sent
}

/** On an exchange's panel, the opportunities of its organizations that it may join. */
describe('ExchangeOpportunities', () => {
  it('ticks each opportunity whose timeline shows the exchange', () => {
    renderTheChoice(twoOpportunities)

    expect(screen.getByRole('checkbox', { name: 'Audit SI 2027' })).toBeChecked()
    expect(screen.getByRole('checkbox', { name: 'TMA 2027' })).not.toBeChecked()
  })

  it('links the exchange to another opportunity by the link of that opportunity', async () => {
    const sent = requestsSent()
    const user = renderTheChoice(twoOpportunities)

    await user.click(screen.getByRole('checkbox', { name: 'TMA 2027' }))

    await vi.waitFor(() => expect(sent).toContainEqual({ method: 'POST', path: linkOf(TMA, 'POST').href }))
  })

  it('unlinks the exchange from an opportunity by the link of that opportunity', async () => {
    const sent = requestsSent()
    const user = renderTheChoice(twoOpportunities)

    await user.click(screen.getByRole('checkbox', { name: 'Audit SI 2027' }))

    await vi.waitFor(() =>
      expect(sent).toContainEqual({ method: 'DELETE', path: linkOf(AUDIT, 'DELETE').href }),
    )
  })

  it.each([
    ['linking', 'TMA 2027'],
    ['unlinking', 'Audit SI 2027'],
  ])('reads the exchange and the opportunities again after %s', async (_gesture, name) => {
    requestsSent()
    const queryClient = new QueryClient()
    const exchangeKey = [...queryKeys.exchange, { params: { path: { id: EXCHANGE } } }]
    const opportunityKey = [...OPPORTUNITY, { params: { path: { id: TMA } } }]
    queryClient.setQueryData(exchangeKey, {})
    queryClient.setQueryData(opportunityKey, {})
    const user = renderTheChoice(twoOpportunities, queryClient)

    await user.click(screen.getByRole('checkbox', { name }))

    await vi.waitFor(() =>
      expect(
        [exchangeKey, opportunityKey].map((key) => queryClient.getQueryState(key)?.isInvalidated),
      ).toEqual([true, true]),
    )
  })

  it('may not tick an opportunity that offers no link, and names how it was closed', () => {
    renderTheChoice([
      { id: AUDIT, name: 'Audit SI 2027', outcome: 'lost', linked: false, _links: { self: selfOf(AUDIT) } },
    ])

    expect(screen.getByRole('checkbox', { name: 'Audit SI 2027' })).toBeDisabled()
    expect(screen.getByText('Perdue')).toBeInTheDocument()
  })

  it('offers nothing while the exchange has no opportunity to join', () => {
    renderTheChoice([])

    expect(screen.queryByText('Lier à une opportunité')).not.toBeInTheDocument()
  })
})
