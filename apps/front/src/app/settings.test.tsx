import { screen, waitFor, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { BookingPage } from '@/features/booking/mutations'
import type { Connections } from '@/features/connectors/queries'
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

const mySignIn = { loginEmail: 'grace@babbage.example', _links: { self: link('/api/me/sign-in', 'GET') } }

const myReminders = { enabled: false, minutesBefore: 15, _links: { self: link('/api/me/reminders', 'GET') } }

const noConnection: Connections = {
  connections: [],
  _links: {
    self: link('/api/me/connections', 'GET'),
    check: link('/api/me/connections/checks', 'POST'),
  },
}

function theApiAnswers() {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/booking-page': myBookingPage,
      '/api/me/sign-in': mySignIn,
      '/api/me/reminders': myReminders,
      '/api/me/connections': noConnection,
      '/api/me/connections/checks': noConnection,
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
}

const theSections = () => screen.getByRole('navigation', { name: 'Sections des réglages' })

const theSectionShown = () =>
  within(theSections())
    .getAllByRole('link')
    .find((section) => section.getAttribute('aria-current') === 'page')?.textContent

const theCardsShown = () =>
  Array.from(
    screen.getByRole('main').querySelectorAll('[data-slot="card-title"]'),
    (title) => title.textContent,
  )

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

  it('shows my profile in « Réglages › Profil »: my picture, my name and my contact details', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/profile')

    expect(await screen.findByText('Photo de profil')).toBeInTheDocument()
    expect(theSectionShown()).toBe('Profil')
    expect(theCardsShown()).toEqual(['Photo de profil', 'Nom', 'Coordonnées'])
  })

  it('shows my organization in « Réglages › Société »: its identity, its address and its logo', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/organization')

    expect(await screen.findByText('Mon organisation')).toBeInTheDocument()
    expect(theSectionShown()).toBe('Société')
    expect(theCardsShown()).toEqual([
      'Mon organisation',
      'Adresse de mon organisation',
      'Logo de mon organisation',
    ])
  })

  it('shows how I sign in in « Réglages › Connexion »: my login email and my password', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/sign-in')

    expect(await screen.findByText('grace@babbage.example')).toBeInTheDocument()
    expect(theSectionShown()).toBe('Connexion')
    expect(theCardsShown()).toEqual(['E-mail de connexion', 'Mot de passe'])
  })

  it('lists the sections in their order, each at its own address', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/profile')
    await screen.findByText('Photo de profil')

    expect(
      within(theSections())
        .getAllByRole('link')
        .map((section) => [section.textContent, section.getAttribute('href')]),
    ).toEqual([
      ['Profil', '/settings/profile'],
      ['Société', '/settings/organization'],
      ['Connexion', '/settings/sign-in'],
      ['Rappels', '/settings/reminders'],
      ['Prise de rendez-vous', '/settings/booking'],
      ['Connecteurs', '/settings/connectors'],
    ])
  })
})

describe("my account's and the configuration's former addresses", () => {
  afterEach(() => {
    theApi.mockReset()
  })

  it.each([
    ['/account', '/settings/profile', 'Profil'],
    ['/settings', '/settings/profile', 'Profil'],
    ['/settings?section=reminders', '/settings/reminders', 'Rappels'],
    ['/settings?section=booking', '/settings/booking', 'Prise de rendez-vous'],
    ['/settings?section=connectors', '/settings/connectors', 'Connecteurs'],
    ['/settings?section=team', '/settings/profile', 'Profil'],
  ])('lead from %s to %s', async (former, address, section) => {
    theApiAnswers()
    const router = await renderTheSpaAt(former)

    await waitFor(() => expect(theSectionShown()).toBe(section))
    expect(router.state.location.pathname).toBe(address)
    expect(router.state.location.searchStr).toBe('')
  })
})
