import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Campaign } from '@/features/campaigns/queries'
import { THE_RECORDS_TEMPLATES } from '@/test/my-account'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** A campaign's daily cap. The member sets this guard on the campaign's sheet. While the campaign runs, the page shows the recipients processed today. */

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

const CAMPAIGN = '0190a1c0-0000-7000-8000-00000000ca00'

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: {
    self: { href: '/api/me', method: 'GET' },
    ...THE_RECORDS_TEMPLATES,
    campaigns: { href: '/api/campaigns', method: 'GET' },
  },
}

const started: Campaign = {
  id: CAMPAIGN,
  name: 'Relance PHP',
  channel: 'linkedIn',
  tags: ['#PHP'],
  targetedTags: ['#PHP', '#LINKEDIN'],
  message: 'Bonjour {firstName}',
  subject: null,
  messageMode: 'asIs',
  status: 'started',
  author: { name: { firstName: 'Alan', lastName: 'Turing' }, email: null },
  progress: { processed: 12, dismissed: 0 },
  targeted: 40,
  startedAt: '2026-11-16T17:00:00+00:00',
  stoppedAt: null,
  endedAt: null,
  dailyCap: 30,
  processedToday: 12,
  _links: {
    self: { href: `/api/campaigns/${CAMPAIGN}`, method: 'GET' },
    stop: { href: `/api/campaigns/${CAMPAIGN}/stop`, method: 'POST' },
    setDailyCap: { href: `/api/campaigns/${CAMPAIGN}/daily-cap`, method: 'PATCH' },
    recipients: { href: `/api/campaigns/${CAMPAIGN}/recipients`, method: 'GET' },
  },
}

type Call = { method: string; url: URL; body: unknown }

function theApiAnswers(campaign: Campaign = started) {
  const calls: Call[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const url = new URL(request.url)
    const body = request.method === 'GET' ? null : await request.text()
    calls.push({ method: request.method, url, body: body ? JSON.parse(body) : null })
    if (request.method === 'PATCH') {
      return Response.json(campaign)
    }
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': {
        connections: [],
        _links: { self: { href: '/api/me/connections', method: 'GET' } },
      },
      '/api/me/reminders': {
        enabled: false,
        minutesBefore: 10,
        _links: { self: { href: '/api/me/reminders', method: 'GET' } },
      },
      '/api/me/day': {
        today: [],
        next: [],
        upcoming: 0,
        _links: { self: { href: '/api/me/day', method: 'GET' } },
      },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      [`/api/campaigns/${CAMPAIGN}`]: campaign,
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
  return calls
}

describe('the daily cap of a campaign', () => {
  afterEach(() => {
    act(() => toast.dismiss())
    theApi.mockReset()
  })

  it('shows the recipients processed today out of the cap while the campaign is led', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByText('12 / 30 aujourd’hui')).toBeInTheDocument()
  })

  it('shows a bar of how far the campaign went: its recipients handled out of those targeted', async () => {
    theApiAnswers({ ...started, progress: { processed: 9, dismissed: 3 } })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    const bar = await screen.findByRole('progressbar', { name: 'Progression de la campagne' })
    expect(bar).toHaveAttribute('aria-valuenow', '12')
    expect(bar).toHaveAttribute('aria-valuemax', '40')
    expect(bar).toHaveAttribute('aria-valuetext', '12 traités sur 40 ciblés')
    expect(within(bar).getByTestId('progress-fill')).toHaveStyle({ width: '30%' })
    expect(screen.getByText('traités ou écartés').parentElement).toHaveTextContent(
      /^12 \/ 40 traités ou écartés$/,
    )
  })

  it('sets the cap beside the bar, with the count of the day', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    const pace = await screen.findByRole('region', { name: 'Progression' })
    expect(within(pace).getByRole('progressbar')).toBeInTheDocument()
    expect(within(pace).getByText('12 / 30 aujourd’hui')).toBeInTheDocument()
    expect(within(pace).getByLabelText('Plafond par jour')).toHaveValue(30)
  })

  it('shows no pace for a campaign neither started nor capped by the member', async () => {
    const { setDailyCap: _, ...links } = started._links
    theApiAnswers({ ...started, status: 'frozen', startedAt: null, _links: links })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect((await screen.findAllByRole('heading', { name: 'Relance PHP' })).length).toBeGreaterThan(0)
    expect(screen.queryByRole('region', { name: 'Progression' })).not.toBeInTheDocument()
  })

  it('offers the cap of a campaign not started yet without a bar of its progress', async () => {
    theApiAnswers({ ...started, status: 'frozen', startedAt: null })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    const pace = await screen.findByRole('region', { name: 'Progression' })
    expect(within(pace).getByLabelText('Plafond par jour')).toBeInTheDocument()
    expect(within(pace).queryByRole('progressbar')).not.toBeInTheDocument()
  })

  it('counts the recipients processed today on the reader’s clock', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    await screen.findByText('12 / 30 aujourd’hui')
    const read = calls.find(
      ({ method, url }) => method === 'GET' && url.pathname === `/api/campaigns/${CAMPAIGN}`,
    )
    expect(read?.url.searchParams.get('timeZone')).toBe(Intl.DateTimeFormat().resolvedOptions().timeZone)
  })

  it('sets the cap on the sheet of the campaign', async () => {
    const calls = theApiAnswers()
    const user = userEvent.setup()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    const field = await screen.findByLabelText('Plafond par jour')
    await user.clear(field)
    await user.type(field, '20')
    await user.click(screen.getByRole('button', { name: 'Enregistrer le plafond' }))

    await waitFor(() =>
      expect(calls).toContainEqual(expect.objectContaining({ method: 'PATCH', body: { dailyCap: 20 } })),
    )
  })

  it('takes the cap off when the field is left empty', async () => {
    const calls = theApiAnswers()
    const user = userEvent.setup()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    await user.clear(await screen.findByLabelText('Plafond par jour'))
    await user.click(screen.getByRole('button', { name: 'Enregistrer le plafond' }))

    await waitFor(() =>
      expect(calls).toContainEqual(expect.objectContaining({ method: 'PATCH', body: { dailyCap: null } })),
    )
  })

  it('no longer offers to change the cap of a stopped campaign', async () => {
    const { setDailyCap: _, ...links } = started._links
    theApiAnswers({ ...started, status: 'stopped', _links: links })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect((await screen.findAllByRole('heading', { name: 'Relance PHP' })).length).toBeGreaterThan(0)
    expect(screen.queryByLabelText('Plafond par jour')).not.toBeInTheDocument()
  })

  it('still shows how far a stopped campaign went, without its count of the day', async () => {
    const { setDailyCap: _, ...links } = started._links
    theApiAnswers({ ...started, status: 'stopped', _links: links })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    const pace = await screen.findByRole('region', { name: 'Progression' })
    expect(within(pace).getByRole('progressbar', { name: 'Progression de la campagne' })).toBeInTheDocument()
    expect(within(pace).queryByText('12 / 30 aujourd’hui')).not.toBeInTheDocument()
  })

  it('shows the count in orange beyond the cap', async () => {
    theApiAnswers({ ...started, processedToday: 31 })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByText('31 / 30 aujourd’hui')).toHaveClass('text-warning')
  })

  it('shows the count as any other figure at the cap', async () => {
    theApiAnswers({ ...started, processedToday: 30 })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByText('30 / 30 aujourd’hui')).not.toHaveClass('text-warning')
  })
})
