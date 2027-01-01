import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { i18n } from '@/shared/i18n'
import { rememberLanguage, startingLanguage } from '@/shared/i18n/language'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The SPA speaks my language: the one my account chose, or else the one this browser remembers. */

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
    authenticatorAppIsOn: async () => false,
  },
}))

const link = (href: string, method: string) => ({ href, method })

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  language: null,
  _links: { self: link('/api/me', 'GET'), changeMyLanguage: link('/api/me/language', 'PUT') },
}

/** What the shell reads before any page opens. */
const THE_SHELLS_READS: Record<string, unknown> = {
  '/api/me/booking-page': {
    open: false,
    windows: [],
    timeZone: null,
    inactivePeriods: [],
    channels: [],
    code: null,
    calendarConnected: true,
    suspended: false,
    slotMinutes: 15,
    _links: { self: link('/api/me/booking-page', 'GET') },
  },
  '/api/me/platforms': { platforms: [], _links: { self: link('/api/me/platforms', 'GET') } },
  '/api/me/reminders': {
    enabled: false,
    minutesBefore: 15,
    _links: { self: link('/api/me/reminders', 'GET') },
  },
  '/api/me/connections': { connections: [], _links: { self: link('/api/me/connections', 'GET') } },
  '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
}

function theApiAnswers(account: Account, languageChanged: (body: unknown) => Account = () => account) {
  theApi.mockImplementation(async (input) => {
    const request = input instanceof Request ? input : new Request(String(input))
    const { pathname } = new URL(request.url)
    if (pathname === '/api/me/language') return Response.json(languageChanged(await request.json()))
    if (pathname === '/api/me') return Response.json(account)
    return Response.json(THE_SHELLS_READS[pathname] ?? { items: [], _links: {} })
  })
}

describe('the language the SPA speaks', () => {
  afterEach(() => {
    theApi.mockReset()
  })

  it('is the one my account chose', async () => {
    theApiAnswers({ ...me, language: 'en' })
    await renderTheSpaAt('/settings/profile')

    expect(await screen.findByRole('heading', { name: 'Settings' })).toBeInTheDocument()
  })

  it('stays the one this browser remembers while my account chose none', async () => {
    rememberLanguage('en')
    theApiAnswers(me)
    await renderTheSpaAt('/settings/profile')

    expect(await screen.findByRole('heading', { name: 'Settings' })).toBeInTheDocument()
  })

  it('is remembered in this browser once my account gives it', async () => {
    theApiAnswers({ ...me, language: 'en' })
    await renderTheSpaAt('/settings/profile')
    await screen.findByRole('heading', { name: 'Settings' })

    expect(startingLanguage('fr-FR')).toBe('en')
  })

  it('changes once I choose another one in my profile', async () => {
    const sent: unknown[] = []
    theApiAnswers(me, (body) => {
      sent.push(body)
      return { ...me, language: 'en' }
    })
    const user = userEvent.setup()
    await renderTheSpaAt('/settings/profile')

    await user.click(await screen.findByRole('combobox', { name: 'Langue' }))
    await user.click(await screen.findByRole('option', { name: 'English' }))

    expect(await screen.findByRole('heading', { name: 'Settings' })).toBeInTheDocument()
    expect(i18n.language).toBe('en')
    expect(sent).toEqual([{ language: 'en' }])
    expect(await screen.findByText('Changes saved')).toBeInTheDocument()
  })

  it('names each language in its own words', async () => {
    const user = userEvent.setup()
    theApiAnswers(me)
    await renderTheSpaAt('/settings/profile')

    await user.click(await screen.findByRole('combobox', { name: 'Langue' }))

    expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual(['English', 'Français'])
  })

  it('cannot be chosen without the link my account offers for it', async () => {
    theApiAnswers({ ...me, _links: { self: me._links.self } })
    await renderTheSpaAt('/settings/profile')
    await screen.findByRole('heading', { name: 'Réglages' })

    expect(screen.queryByRole('combobox', { name: 'Langue' })).not.toBeInTheDocument()
  })
})
