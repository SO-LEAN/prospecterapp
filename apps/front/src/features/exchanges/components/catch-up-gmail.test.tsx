import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { organizationTimelineQuery, timelineQuery } from '../queries'
import { CatchUpGmail } from './catch-up-gmail'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

const ADA = '0190a1c0-0000-7000-8000-000000000001'
const GLOBEX = '0190a1c0-0000-7000-8000-000000000002'

/** The link to catch up the e-mails, as the contact or the organization's timeline gives it. */
const reimportGmail = (correspondent: { contactId: string } | { organizationId: string }) => ({
  href:
    'contactId' in correspondent
      ? `/api/contacts/${correspondent.contactId}/gmail-reimports`
      : `/api/organizations/${correspondent.organizationId}/gmail-reimports`,
  method: 'POST',
})

function renderTheButton(correspondent: { contactId: string } | { organizationId: string }) {
  const queryClient = new QueryClient()
  const invalidated = vi.spyOn(queryClient, 'invalidateQueries')
  render(
    <QueryClientProvider client={queryClient}>
      <CatchUpGmail {...correspondent} reimportGmail={reimportGmail(correspondent)} />
    </QueryClientProvider>,
  )

  return { user: userEvent.setup(), invalidated }
}

const sent = async () => {
  const request = theApi.mock.calls[0]?.[0] as Request

  return { path: new URL(request.url).pathname, method: request.method, body: await request.json() }
}

afterEach(() => {
  theApi.mockReset()
  vi.mocked(toast.success).mockReset()
})

describe('CatchUpGmail', () => {
  it('offers the periods to catch up, the 200 newest e-mails of each', async () => {
    const { user } = renderTheButton({ contactId: ADA })

    await user.click(screen.getByRole('button', { name: 'Rattraper Gmail' }))

    expect(await screen.findByRole('menu')).toHaveTextContent(/^Les 200 e-mails les plus récents de\s:/)
    expect(screen.getAllByRole('menuitem').map((item) => item.textContent)).toEqual([
      '12 derniers mois',
      '24 derniers mois',
      '36 derniers mois',
      'Toute la boîte',
    ])
  })

  it('catches up the e-mails exchanged with the contact over the period chosen, says so and reads the timeline again', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 202 }))
    const { user, invalidated } = renderTheButton({ contactId: ADA })

    await user.click(screen.getByRole('button', { name: 'Rattraper Gmail' }))
    await user.click(await screen.findByRole('menuitem', { name: '24 derniers mois' }))

    expect(await sent()).toEqual({
      path: `/api/contacts/${ADA}/gmail-reimports`,
      method: 'POST',
      body: { period: 'last24Months' },
    })
    expect(toast.success).toHaveBeenCalledWith(
      'Rattrapage des 24 derniers mois lancé : les e-mails arrivent dans le fil.',
    )
    expect(invalidated).toHaveBeenCalledWith(
      expect.objectContaining({ queryKey: timelineQuery(ADA).queryKey }),
      expect.anything(),
    )
  })

  it('catches up the whole mailbox for the organization itself into its timeline', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 202 }))
    const { user, invalidated } = renderTheButton({ organizationId: GLOBEX })

    await user.click(screen.getByRole('button', { name: 'Rattraper Gmail' }))
    await user.click(await screen.findByRole('menuitem', { name: 'Toute la boîte' }))

    expect(await sent()).toEqual({
      path: `/api/organizations/${GLOBEX}/gmail-reimports`,
      method: 'POST',
      body: { period: 'wholeMailbox' },
    })
    expect(toast.success).toHaveBeenCalledWith(
      'Rattrapage de toute la boîte lancé : les e-mails arrivent dans le fil.',
    )
    expect(invalidated).toHaveBeenCalledWith(
      expect.objectContaining({ queryKey: organizationTimelineQuery(GLOBEX).queryKey }),
      expect.anything(),
    )
  })

  it.each([12, 36])('says the last %i months’ e-mails arrive in the feed', async (months) => {
    theApi.mockResolvedValue(new Response(null, { status: 202 }))
    const { user } = renderTheButton({ contactId: ADA })

    await user.click(screen.getByRole('button', { name: 'Rattraper Gmail' }))
    await user.click(await screen.findByRole('menuitem', { name: `${months} derniers mois` }))

    await vi.waitFor(() =>
      expect(toast.success).toHaveBeenCalledWith(
        `Rattrapage des ${months} derniers mois lancé : les e-mails arrivent dans le fil.`,
      ),
    )
  })

  it('shows that Gmail is being read while the catch-up is asked', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    const { user } = renderTheButton({ contactId: ADA })

    await user.click(screen.getByRole('button', { name: 'Rattraper Gmail' }))
    await user.click(await screen.findByRole('menuitem', { name: '12 derniers mois' }))

    expect(await screen.findByRole('button', { name: 'Lecture de Gmail…' })).toBeDisabled()
  })
})
