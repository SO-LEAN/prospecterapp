import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { BookingPage } from '@/features/booking/mutations'
import type { Connections } from '@/features/connectors/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { theMomentOfTheTest } from '@/test/the-moment-of-the-tests'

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
    authenticatorAppIsOn: async () => false,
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
  twoFactorRequired: false,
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
  slotMinutes: 15,
  _links: {
    self: link('/api/me/booking-page', 'GET'),
    setWindows: link('/api/me/booking-page/windows', 'PATCH'),
    addInactivePeriod: link('/api/me/booking-page/inactive-periods', 'POST'),
    offerChannels: link('/api/me/booking-page/channels', 'PATCH'),
    chooseSlotDuration: link('/api/me/booking-page/slot-duration', 'PATCH'),
  },
}

const mySignIn = { loginEmail: 'grace@babbage.example', _links: { self: link('/api/me/sign-in', 'GET') } }

const myReminders = { enabled: false, minutesBefore: 15, _links: { self: link('/api/me/reminders', 'GET') } }

const myPlatforms = {
  platforms: [{ address: 'https://www.malt.fr/', host: 'malt.fr' }],
  _links: { self: link('/api/me/platforms', 'GET'), changeMyPlatforms: link('/api/me/platforms', 'PATCH') },
}

const myTeam = {
  members: [
    {
      name: { firstName: 'Grace', lastName: 'Hopper' },
      email: 'grace@babbage.example',
      picture: null,
      roles: ['prospector', 'administrator'],
      _links: {},
    },
  ],
  _links: { self: link('/api/me/team', 'GET') },
}

const noConnection: Connections = {
  connections: [],
  _links: {
    self: link('/api/me/connections', 'GET'),
    check: link('/api/me/connections/checks', 'POST'),
  },
}

/** The sections that read their own data, and the request each one reads it by. */
const SECTIONS_THAT_LOAD = [
  ['/settings/sign-in', '/api/me/sign-in'],
  ['/settings/reminders', '/api/me/reminders'],
  ['/settings/platforms', '/api/me/platforms'],
  ['/settings/team', '/api/me/team'],
  ['/settings/booking', '/api/me/booking-page'],
  ['/settings/connectors', '/api/me/connections/checks'],
] as const

/** The booking's and the platforms' sections' data come with the shell, which reads them before any page opens. */
const READ_BY_THE_SHELL = ['/settings/booking', '/settings/platforms']
const SECTIONS_THAT_LOAD_AFTER_THE_SHELL = SECTIONS_THAT_LOAD.filter(
  ([address]) => !READ_BY_THE_SHELL.includes(address),
)

/**
 * The router shows a section's pending state once its loader has run for a second, on the clock it reads. The test's
 * clock stands still, so the test moves it past that second.
 */
const PAST_THE_PENDING_DELAY_MS = 2_000

function aMomentLater() {
  vi.setSystemTime(theMomentOfTheTest().getTime() + PAST_THE_PENDING_DELAY_MS)
}

function theApiAnswers(otherwise: Record<string, () => Promise<Response> | Response> = {}) {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const answer = otherwise[pathname]
    if (answer) return answer()
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/booking-page': myBookingPage,
      '/api/me/sign-in': mySignIn,
      '/api/me/reminders': myReminders,
      '/api/me/platforms': myPlatforms,
      '/api/me/team': myTeam,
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

  it('shows the slots’ duration I chose once it is saved', async () => {
    const chosen: BookingPage = { ...myBookingPage, slotMinutes: 60 }
    let mine = myBookingPage
    theApiAnswers({
      '/api/me/booking-page/slot-duration': () => {
        mine = chosen
        return Response.json(chosen)
      },
      '/api/me/booking-page': () => Response.json(mine),
    })
    const user = userEvent.setup()
    await renderTheSpaAt('/settings/booking')

    await user.click(await screen.findByRole('combobox', { name: 'Durée des créneaux' }))
    await user.click(await screen.findByRole('option', { name: '1 heure' }))

    await waitFor(() =>
      expect(screen.getByRole('combobox', { name: 'Durée des créneaux' })).toHaveTextContent('1 heure'),
    )
  })

  it('leaves N to the open list of the slots’ duration, which keeps « Nouveau » closed', async () => {
    theApiAnswers()
    const user = userEvent.setup()
    await renderTheSpaAt('/settings/booking')
    await user.click(await screen.findByRole('combobox', { name: 'Durée des créneaux' }))
    await screen.findByRole('listbox')

    await user.keyboard('n')

    expect(screen.getByRole('listbox')).toBeInTheDocument()
    expect(screen.queryByRole('menu')).not.toBeInTheDocument()
  })

  it('shows my profile in « Réglages › Profil »: my picture, my name and my contact details', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/profile')

    expect(await screen.findByText('Photo de profil')).toBeInTheDocument()
    expect(theSectionShown()).toBe('Profil')
    expect(theCardsShown()).toEqual(['Photo de profil', 'Nom', 'Coordonnées'])
  })

  it('shows my team in « Réglages › Équipe »: its members with their e-mail and roles', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/team')

    const team = await screen.findByRole('list', { name: 'Membres de l’équipe' })
    expect(theSectionShown()).toBe('Équipe')
    expect(within(team).getByText('Grace Hopper')).toBeInTheDocument()
    expect(within(team).getByText('grace@babbage.example')).toBeInTheDocument()
    expect(theCardsShown()).toEqual(['Équipe', 'Double authentification'])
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

  it('shows how I sign in in « Réglages › Connexion »: my login email, my password and my second factor', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/sign-in')

    expect(await screen.findByText('grace@babbage.example')).toBeInTheDocument()
    expect(theSectionShown()).toBe('Connexion')
    expect(theCardsShown()).toEqual(['E-mail', 'Mot de passe', 'Double authentification'])
  })

  it('shows my reminders in « Réglages › Rappels »', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/reminders')

    expect(await screen.findByLabelText('Me rappeler mes échanges planifiés')).not.toBeChecked()
    expect(theSectionShown()).toBe('Rappels')
    expect(theCardsShown()).toEqual(['Rappels'])
  })

  it('shows my platforms in « Réglages › Plateformes »', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/platforms')

    expect(await within(screen.getByRole('main')).findByRole('link', { name: 'Malt' })).toHaveAttribute(
      'href',
      'https://www.malt.fr/',
    )
    expect(theSectionShown()).toBe('Plateformes')
    expect(theCardsShown()).toEqual(['Mes plateformes'])
  })

  it('says a refused platform on its field only, without a toast', async () => {
    theApiAnswers()
    const answerAsBefore = theApi.getMockImplementation()
    theApi.mockImplementation(async (input, init) =>
      (input as Request).method === 'PATCH'
        ? Response.json(
            { title: 'Validation failed', status: 422, reason: 'notAWebAddress', violations: [] },
            { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
          )
        : (answerAsBefore?.(input, init) ?? Response.error()),
    )
    await renderTheSpaAt('/settings/platforms')
    const address = await screen.findByRole('textbox', { name: 'Adresse de la plateforme' })

    await userEvent.type(address, 'malt')
    await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }))

    await waitFor(() => expect(address).toHaveAccessibleDescription('Ce n’est pas l’adresse d’une page web.'))
    expect(screen.getAllByText('Ce n’est pas l’adresse d’une page web.')).toHaveLength(1)
  })

  it('shows the school holidays zones in « Réglages › Calendrier »', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/calendar')

    expect(await screen.findByRole('checkbox', { name: 'Zone B' })).toBeChecked()
    expect(theSectionShown()).toBe('Calendrier')
    expect(theCardsShown()).toEqual(['Vacances scolaires'])
  })

  it('leads back from a section to the settings by the breadcrumb', async () => {
    theApiAnswers()
    await renderTheSpaAt('/settings/booking')

    const breadcrumb = await screen.findByRole('navigation', { name: "Fil d'Ariane" })
    expect(within(breadcrumb).getByRole('link', { name: 'Réglages' })).toHaveAttribute('href', '/settings')
  })

  it.each(SECTIONS_THAT_LOAD)(
    'says %s failed to load inside the settings, its sections still offered',
    async (address, failing) => {
      theApiAnswers({ [failing]: () => Response.json({ detail: 'down' }, { status: 500 }) })
      await renderTheSpaAt(address)

      expect(await screen.findByText('Une erreur est survenue')).toBeInTheDocument()
      expect(screen.getByRole('button', { name: 'Réessayer' })).toBeInTheDocument()
      expect(theSections()).toBeInTheDocument()
    },
  )

  it.each(SECTIONS_THAT_LOAD_AFTER_THE_SHELL)(
    'shows %s loading inside the settings while its data comes',
    async (address, slow) => {
      theApiAnswers({ [slow]: () => new Promise<Response>(() => {}) })
      const router = await renderTheSpaAt('/settings/profile')
      await screen.findByText('Photo de profil')

      void router.navigate({ to: address })
      aMomentLater()

      await waitFor(
        () => expect(screen.getByRole('main').querySelector('[aria-busy="true"]')).not.toBeNull(),
        {
          timeout: PAST_THE_PENDING_DELAY_MS,
        },
      )
      expect(theSections()).toBeInTheDocument()
    },
  )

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
      ['Plateformes', '/settings/platforms'],
      ['Équipe', '/settings/team'],
      ['Calendrier', '/settings/calendar'],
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
