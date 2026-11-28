import { screen, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { BookingPage } from '@/features/booking/mutations'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** « Réglages »: my account's settings and my configuration on one page, a section and an address each. */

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

vi.mock('qrcode', () => ({
  default: { toDataURL: async (text: string) => `data:image/png;base64,${btoa(text)}` },
}))

const link = (href: string, method: string) => ({ href, method })

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  _links: { self: link('/api/me', 'GET') },
}

const myBookingPage: BookingPage = {
  open: false,
  windows: [],
  timeZone: null,
  inactivePeriods: [],
  channels: [],
  code: null,
  calendarConnected: true,
  suspended: false,
  _links: {
    self: link('/api/me/booking-page', 'GET'),
    setWindows: link('/api/me/booking-page/windows', 'PATCH'),
    addInactivePeriod: link('/api/me/booking-page/inactive-periods', 'POST'),
    offerChannels: link('/api/me/booking-page/channels', 'PATCH'),
  },
}

function theApiAnswers() {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/booking-page': myBookingPage,
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

const theSections = () => screen.getByRole('navigation', { name: 'Sections des réglages' })

describe('the settings', () => {
  afterEach(() => {
    theApi.mockReset()
  })

  it('opens « Réglages › Prise de rendez-vous » at an address that names the section', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/booking')

    expect(await screen.findByRole('heading', { name: 'Réglages' })).toBeInTheDocument()
    expect(within(theSections()).getByRole('link', { name: 'Prise de rendez-vous' })).toHaveAttribute(
      'aria-current',
      'page',
    )
    expect(within(theSections()).getByRole('link', { name: 'Prise de rendez-vous' })).toHaveAttribute(
      'href',
      '/settings/booking',
    )
    expect(screen.getByText('Lien de prise de rendez-vous coupé')).toBeInTheDocument()
  })
})
