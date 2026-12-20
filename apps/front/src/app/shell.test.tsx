import type { QueryClient } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { exchangesToProcessQuery } from '@/features/exchanges/to-process/queries'
import { usePreferences } from '@/shared/stores/preferences'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * The shell around a signed-in member's pages, on the SPA's routes: the ink sidebar with the brand, my account and
 * the navigation, and the top bar.
 */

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

const myAccount: Account = {
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  contactDetails: { email: 'ada@babbage.test', phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    dashboard: { href: '/api/dashboard', method: 'GET' },
    organizations: { href: '/api/organizations', method: 'GET' },
    contacts: { href: '/api/contacts', method: 'GET' },
    calendar: { href: '/api/me/calendar', method: 'GET' },
    campaigns: { href: '/api/campaigns', method: 'GET' },
  },
}

const MY_LOGO = 'https://static.test/medium/accounts/babbage.png'

/** My account with its organization's logo. */
const myAccountWithItsLogo: Account = {
  ...myAccount,
  organization: {
    ...myAccount.organization,
    logo: {
      url: 'https://static.test/accounts/babbage.png',
      smallUrl: 'https://static.test/small/accounts/babbage.png',
      mediumUrl: MY_LOGO,
    },
  },
}

/** My account as it links only the dashboard and the organizations. */
const myAccountLinkingTwoSections: Account = {
  ...myAccount,
  _links: {
    self: myAccount._links.self,
    dashboard: myAccount._links.dashboard,
    organizations: myAccount._links.organizations,
  },
}

/** My account as it links the contacts, the calendar and the campaigns, but neither the dashboard nor the organizations. */
const myAccountLinkingTheOtherSections: Account = {
  ...myAccount,
  _links: {
    self: myAccount._links.self,
    contacts: myAccount._links.contacts,
    calendar: myAccount._links.calendar,
    campaigns: myAccount._links.campaigns,
  },
}

const json = (body: unknown) =>
  new Response(JSON.stringify(body), { status: 200, headers: { 'Content-Type': 'application/json' } })

const aDashboard = {
  organizationName: 'Babbage & Co',
  markers: [],
  stats: {
    activeOrganizations: 66,
    locatedOrganizations: 49,
    unlocatedOrganizations: 17,
    leadingRegions: [],
    otherLocatedOrganizations: 49,
    contacts: 97,
    exchanges: 34,
    exchangesThisMonth: 26,
    exchangesByMonth: [],
    opportunities: NO_OPPORTUNITY_FIGURES,
  },
}

const nothingToProcess = {
  items: [],
  toDos: [],
  contactsToAttach: [],
  toFollowUp: 0,
  sleepingOpportunities: 0,
  _links: { self: { href: '/api/me/exchanges-to-process', method: 'GET' } },
}

const nobodyToFollowUp = {
  quietForDays: 14,
  items: [],
  _links: { self: { href: '/api/me/organizations-to-follow-up', method: 'GET' } },
}

const anEmptyDay = {
  today: [],
  next: [],
  upcoming: 0,
  _links: { self: { href: '/api/me/day', method: 'GET' } },
}

/** A contact met lately, to attach to an organization: one thing left to process. */
const aContactToAttach = (id: string) => ({
  id,
  name: { firstName: 'Grace', lastName: `Hopper ${id.slice(-1)}` },
  email: `grace${id.slice(-1)}@acme.test`,
  lastMeetingAt: '2026-11-17T09:00:00Z',
  erasableFrom: '2026-12-17T09:00:00Z',
  _links: { self: { href: `/api/contacts/${id}`, method: 'GET' } },
})

/** « Aujourd’hui » as its badge names it: three things are left to process. */
const THREE_TO_PROCESS = /^Aujourd’hui\s*3 éléments à traiter$/

const threeThingsToProcess = {
  ...nothingToProcess,
  contactsToAttach: ['1', '2', '3'].map((n) => aContactToAttach(`0190a1c0-0000-7000-8000-00000000c00${n}`)),
}

let answers: Record<string, unknown> = {}

const myPlatforms = {
  platforms: [
    { address: 'https://www.malt.fr/', host: 'malt.fr' },
    { address: 'https://www.annuaire-xyz.com/missions', host: 'annuaire-xyz.com' },
  ],
  _links: { self: { href: '/api/me/platforms', method: 'GET' } },
}

const myPages: Record<string, unknown> = {
  '/api/me': myAccount,
  '/api/dashboard': aDashboard,
  '/api/me/day': anEmptyDay,
  '/api/me/exchanges-to-process': nothingToProcess,
  '/api/me/organizations-to-follow-up': nobodyToFollowUp,
  '/api/me/sleeping-opportunities': {
    asleepAfterDays: 14,
    items: [],
    _links: { self: { href: '/api/me/sleeping-opportunities', method: 'GET' } },
  },
  '/api/organizations': { items: [], _links: {} },
}

function pathOf(input: Parameters<typeof globalThis.fetch>[0]) {
  return new URL(input instanceof Request ? input.url : String(input)).pathname
}

/** Long enough for a member to fold the sidebar before the answer comes. */
const A_NETWORK_DELAY_MS = 300

/** The read whose answer comes after a network's delay. */
let slowly: string | undefined

/** The API answers my account, the dashboard and its organizations, my day and what I have to process. It serves nothing else. */
function theApiAnswersMyPages() {
  theApi.mockImplementation(async (input) => {
    const path = pathOf(input)
    if (path === slowly) {
      await new Promise((resolve) => setTimeout(resolve, A_NETWORK_DELAY_MS))
    }
    const answer = answers[path]
    return answer === undefined ? new Response(null, { status: 404 }) : json(answer)
  })
}

/** A navigation entry, by the name it starts with: a badge would follow it. */
function theEntry(name: string) {
  return within(screen.getByRole('navigation', { name: 'Navigation principale' })).getByRole('link', {
    name: new RegExp(`^${name}`),
  })
}

/** Well past the 300 ms a tooltip waits before it opens (`app/providers.tsx`). */
const PAST_THE_TOOLTIP_DELAY_MS = 600

function theSidebar() {
  return screen.getByRole('complementary')
}

describe('the shell of a signed-in member', () => {
  beforeEach(() => {
    theApi.mockReset()
    localStorage.clear()
    usePreferences.setState({ sidebarCollapsed: false })
    answers = { ...myPages }
    slowly = undefined
    theApiAnswersMyPages()
  })

  it("shows my account's logo, then its name, above the navigation, in place of Prospecter's brand", async () => {
    answers['/api/me'] = myAccountWithItsLogo
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    const myAccountsLogo = within(theSidebar()).getByRole('link', { name: 'Babbage & Co' })
    expect(myAccountsLogo).toHaveAttribute('href', '/')
    expect(myAccountsLogo.querySelector('img')).toHaveAttribute('src', MY_LOGO)
    expect(myAccountsLogo.firstElementChild).toHaveClass('max-w-28')
    expect(within(theSidebar()).getByText('Babbage & Co')).toBeInTheDocument()
    expect(within(theSidebar()).queryByText('Prospecter')).not.toBeInTheDocument()
  })

  it("shows Prospecter's brand, not my account's initials, when my account has no logo", async () => {
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    const myAccountsLogo = within(theSidebar()).getByRole('link', { name: 'Babbage & Co' })
    expect(myAccountsLogo.querySelector('rect')).toHaveAttribute('fill', '#0E7C84')
    expect(myAccountsLogo.textContent).toBe('')
    expect(myAccountsLogo.querySelector('img')).not.toBeInTheDocument()
  })

  it('shows the new logo of my account in the sidebar once I change it, without reloading the page', async () => {
    const CHANGE_MY_LOGO = { href: '/api/me/organization/logo', method: 'POST' }
    answers['/api/me'] = {
      ...myAccount,
      _links: { ...myAccount._links, changeMyOrganizationLogo: CHANGE_MY_LOGO },
    }
    answers[CHANGE_MY_LOGO.href] = myAccountWithItsLogo
    await renderTheSpaAt('/settings/organization')
    await screen.findByText('Logo de mon organisation')

    await userEvent.upload(
      document.querySelector('input[type="file"]') as HTMLInputElement,
      new File(['png'], 'babbage.png', { type: 'image/png' }),
    )

    const myAccountsLogo = within(theSidebar()).getByRole('link', { name: 'Babbage & Co' })
    await vi.waitFor(() => expect(myAccountsLogo.querySelector('img')).toHaveAttribute('src', MY_LOGO))
  })

  it('keeps only the logo of my account in the folded sidebar, narrowed to its width', async () => {
    usePreferences.setState({ sidebarCollapsed: true })
    answers['/api/me'] = myAccountWithItsLogo
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    const myAccountsLogo = within(theSidebar()).getByRole('link', { name: 'Babbage & Co' })
    expect(myAccountsLogo.querySelector('img')).toHaveAttribute('src', MY_LOGO)
    expect(myAccountsLogo.firstElementChild).toHaveClass('max-w-10')
    expect(within(theSidebar()).queryByText('Babbage & Co')).not.toBeInTheDocument()
  })

  it('shows in the navigation only the sections my account links', async () => {
    answers['/api/me'] = myAccountLinkingTwoSections
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    const entries = within(screen.getByRole('navigation', { name: 'Navigation principale' })).getAllByRole(
      'link',
    )
    expect(entries.map((entry) => entry.textContent)).toEqual(['Aujourd’hui', 'Organisations'])
  })

  it('leaves out of the navigation each section my account does not link', async () => {
    answers['/api/me'] = myAccountLinkingTheOtherSections
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    const entries = within(screen.getByRole('navigation', { name: 'Navigation principale' })).getAllByRole(
      'link',
    )
    expect(entries.map((entry) => entry.textContent)).toEqual(['Contacts', 'Calendrier', 'Campagnes'])
  })

  it('shows no badge beside « Organisations » and « Contacts », though the dashboard counted them', async () => {
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    expect(theEntry('Organisations')).toHaveTextContent(/^Organisations$/)
    expect(theEntry('Organisations')).toHaveAccessibleName('Organisations')
    expect(theEntry('Contacts')).toHaveTextContent(/^Contacts$/)
    expect(theEntry('Contacts')).toHaveAccessibleName('Contacts')
  })

  it('shows no badge beside « Organisations » and « Contacts » in the folded sidebar either', async () => {
    usePreferences.setState({ sidebarCollapsed: true })
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    expect(theEntry('Organisations')).toHaveTextContent(/^Organisations$/)
    expect(theEntry('Organisations')).toHaveAccessibleName('Organisations')
    expect(theEntry('Contacts')).toHaveTextContent(/^Contacts$/)
    expect(theEntry('Contacts')).toHaveAccessibleName('Contacts')
  })

  it('shows beside « Aujourd’hui » the badge of what waits to be processed', async () => {
    answers['/api/me/exchanges-to-process'] = threeThingsToProcess
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    await vi.waitFor(() => expect(theEntry('Aujourd’hui')).toHaveAccessibleName(THREE_TO_PROCESS))
    expect(within(theEntry('Aujourd’hui')).getByText('3')).toBeInTheDocument()
  })

  it('keeps the badge of « Aujourd’hui » in the folded sidebar', async () => {
    usePreferences.setState({ sidebarCollapsed: true })
    answers['/api/me/exchanges-to-process'] = threeThingsToProcess
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    await vi.waitFor(() => expect(theEntry('Aujourd’hui')).toHaveAccessibleName(THREE_TO_PROCESS))
    expect(within(theEntry('Aujourd’hui')).getByText('3')).toBeInTheDocument()
  })

  it('drops the badge of « Aujourd’hui » once nothing waits any more', async () => {
    answers['/api/me/exchanges-to-process'] = threeThingsToProcess
    const router = await renderTheSpaAt('/')
    await vi.waitFor(() => expect(theEntry('Aujourd’hui')).toHaveAccessibleName(THREE_TO_PROCESS))

    answers['/api/me/exchanges-to-process'] = nothingToProcess
    await (router.options.context.queryClient as QueryClient).invalidateQueries({
      queryKey: exchangesToProcessQuery().queryKey,
    })

    await vi.waitFor(() => expect(theEntry('Aujourd’hui')).toHaveTextContent(/^Aujourd’hui$/))
    expect(theEntry('Aujourd’hui')).toHaveAccessibleName('Aujourd’hui')
  })

  it('folds the sidebar to its icons, each entry explained by a tooltip', async () => {
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    await userEvent.click(screen.getByRole('button', { name: 'Replier la barre latérale' }))

    expect(within(theSidebar()).queryByText('Babbage & Co')).not.toBeInTheDocument()
    await userEvent.hover(theEntry('Contacts'))
    expect(await screen.findByRole('tooltip', { name: 'Contacts' })).toBeInTheDocument()
  })

  it('explains no entry by a tooltip while the sidebar is unfolded: their names show', async () => {
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    await userEvent.hover(theEntry('Contacts'))

    await new Promise((resolve) => setTimeout(resolve, PAST_THE_TOOLTIP_DELAY_MS))
    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
  })

  it('keeps only my avatar at the foot of the folded sidebar, my name left to its menu', async () => {
    usePreferences.setState({ sidebarCollapsed: true })
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    const myAvatar = within(theSidebar()).getByRole('button', { name: 'Ada Lovelace, menu du compte' })
    expect(myAvatar).toHaveTextContent(/^AL$/)
  })

  it('remembers the sidebar folded at the next visit', async () => {
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    await userEvent.click(screen.getByRole('button', { name: 'Replier la barre latérale' }))

    expect(JSON.parse(localStorage.getItem('prospecter-preferences') ?? '{}').state).toMatchObject({
      sidebarCollapsed: true,
    })
  })

  it('unfolds the sidebar it folded', async () => {
    usePreferences.setState({ sidebarCollapsed: true })
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    await userEvent.click(screen.getByRole('button', { name: 'Déplier la barre latérale' }))

    expect(within(theSidebar()).getByText('Babbage & Co')).toBeInTheDocument()
  })

  it('opens my platforms from the sidebar, each in a new tab', async () => {
    answers['/api/me/platforms'] = myPlatforms
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    const platformsEntries = screen.getByRole('navigation', { name: 'Mes plateformes' })
    expect(within(platformsEntries).getByText('Mes plateformes')).toBeInTheDocument()
    const shown = within(platformsEntries).getAllByRole('link')
    expect(shown).toEqual([
      within(theSidebar()).getByRole('link', { name: 'Malt' }),
      within(theSidebar()).getByRole('link', { name: 'annuaire-xyz.com' }),
    ])
    expect(
      shown.map((link) => [link.getAttribute('href'), link.getAttribute('target'), link.getAttribute('rel')]),
    ).toEqual([
      ['https://www.malt.fr/', '_blank', 'noopener noreferrer'],
      ['https://www.annuaire-xyz.com/missions', '_blank', 'noopener noreferrer'],
    ])
  })

  it('explains each platform by a tooltip in the folded sidebar', async () => {
    usePreferences.setState({ sidebarCollapsed: true })
    answers['/api/me/platforms'] = myPlatforms
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    await userEvent.hover(within(theSidebar()).getByRole('link', { name: 'Malt' }))

    expect(await screen.findByRole('tooltip', { name: 'Malt' })).toBeInTheDocument()
    expect(
      within(screen.getByRole('navigation', { name: 'Mes plateformes' })).queryByText('Mes plateformes'),
    ).not.toBeInTheDocument()
  })

  it('shows no platforms in the sidebar when I have none', async () => {
    answers['/api/me/platforms'] = { platforms: [], _links: {} }
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    expect(screen.queryByRole('navigation', { name: 'Mes plateformes' })).not.toBeInTheDocument()
  })

  it('opens the page without my platforms when they fail to load', async () => {
    await renderTheSpaAt('/')

    expect(await screen.findByRole('heading', { name: 'Bonjour Ada' })).toBeInTheDocument()
    expect(screen.queryByRole('navigation', { name: 'Mes plateformes' })).not.toBeInTheDocument()
  })

  it("leads from the sidebar's foot to the settings", async () => {
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    expect(within(theSidebar()).getByRole('link', { name: 'Réglages' })).toHaveAttribute('href', '/settings')
  })

  it("opens my avatar's menu at the sidebar's foot: the settings, the theme and the sign-out", async () => {
    await renderTheSpaAt('/')
    await screen.findByRole('heading', { name: 'Bonjour Ada' })

    const myAvatar = within(theSidebar()).getByRole('button', { name: 'Ada Lovelace, menu du compte' })
    expect(myAvatar).toHaveTextContent(/^ALAda Lovelace$/)
    await userEvent.click(myAvatar)

    expect(await screen.findByRole('menuitem', { name: 'Réglages' })).toHaveAttribute('href', '/settings')
    expect(screen.getByRole('menuitemradio', { name: 'Clair' })).toBeInTheDocument()
    expect(screen.getByRole('menuitemradio', { name: 'Sombre' })).toBeInTheDocument()
    expect(screen.getByRole('menuitemradio', { name: 'Système' })).toBeInTheDocument()
    expect(screen.getByRole('menuitem', { name: 'Se déconnecter' })).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Mon compte' })).not.toBeInTheDocument()
  })

  it("shows the page's breadcrumb in the top bar, from its section on: the sidebar already names my account", async () => {
    await renderTheSpaAt('/calendar')

    const breadcrumb = await screen.findByRole('navigation', { name: "Fil d'Ariane" })
    expect(breadcrumb).toHaveTextContent(/^Calendrier$/)
    expect(within(breadcrumb).getByText('Calendrier')).toHaveAttribute('aria-current', 'page')
    expect(within(breadcrumb).queryByRole('link', { name: 'Calendrier' })).not.toBeInTheDocument()
  })

  it.each([
    ['/', 'Aujourd’hui'],
    ['/settings/booking', 'Réglages'],
  ])('names the section of %s in the breadcrumb, %s', async (path, section) => {
    await renderTheSpaAt(path)

    const breadcrumb = await screen.findByRole('navigation', { name: "Fil d'Ariane" })
    expect(breadcrumb).toHaveTextContent(new RegExp(`^${section}$`))
  })

  it('leads by the breadcrumb of a page back to its section', async () => {
    await renderTheSpaAt('/organizations/new')

    const breadcrumb = await screen.findByRole('navigation', { name: "Fil d'Ariane" })
    expect(breadcrumb).toHaveTextContent(/^Organisations$/)
    expect(within(breadcrumb).getByRole('link', { name: 'Organisations' })).toHaveAttribute(
      'href',
      '/organizations',
    )
  })

  it('shows the day and its week number in the top bar', async () => {
    await renderTheSpaAt('/')

    const theTopBar = (await screen.findByRole('navigation', { name: "Fil d'Ariane" })).closest('header')
    expect(theTopBar).toContainElement(screen.getByText('mer. 18 nov. · S47'))
  })

  it('offers « Nouveau » in gold in the top bar', async () => {
    await renderTheSpaAt('/')

    const theTopBar = (await screen.findByRole('navigation', { name: "Fil d'Ariane" })).closest('header')
    const theNewButton = within(theTopBar as HTMLElement).getByRole('button', { name: 'Nouveau' })
    expect(theNewButton).toHaveAttribute('data-variant', 'gold')
  })

  it("shows my account's logo in the top bar of a phone, in place of Prospecter's brand", async () => {
    answers['/api/me'] = myAccountWithItsLogo
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    const theTopBar = screen
      .getByRole('navigation', { name: "Fil d'Ariane" })
      .closest('header') as HTMLElement
    const myAccountsLogo = theTopBar.querySelector(`img[src="${MY_LOGO}"]`)
    expect(myAccountsLogo?.parentElement).toHaveClass('md:hidden')
    expect(theTopBar.querySelector('svg[viewBox="0 0 64 64"]')).not.toBeInTheDocument()
  })

  it("shows Prospecter's brand in the top bar of a phone when my account has no logo", async () => {
    await renderTheSpaAt('/')

    await screen.findByRole('heading', { name: 'Bonjour Ada' })
    const theTopBar = screen
      .getByRole('navigation', { name: "Fil d'Ariane" })
      .closest('header') as HTMLElement
    const prospectersBrand = theTopBar.querySelector('svg[viewBox="0 0 64 64"]')
    expect(prospectersBrand?.querySelector('rect')).toHaveAttribute('fill', '#0E7C84')
    expect(prospectersBrand).toHaveClass('md:hidden')
    expect(theTopBar.querySelector('img')).not.toBeInTheDocument()
  })

  it('closes the mobile menu once I pick a page in it', async () => {
    const router = await renderTheSpaAt('/')
    await userEvent.click(await screen.findByRole('button', { name: 'Ouvrir le menu' }))
    const menu = await screen.findByRole('dialog', { name: 'Navigation principale' })

    await userEvent.click(within(menu).getByRole('link', { name: /^Organisations/ }))

    await vi.waitFor(() => expect(router.state.location.pathname).toBe('/organizations'))
    expect(screen.queryByRole('dialog', { name: 'Navigation principale' })).not.toBeInTheDocument()
  })

  describe('while Google no longer grants me its access', () => {
    it('shows the reconnection banner with the page, so that it pushes nothing down once the page shows', async () => {
      answers['/api/me/connections'] = myConnectionToReconnect
      slowly = '/api/me/connections'
      await renderTheSpaAt('/')

      await screen.findByRole('heading', { name: 'Bonjour Ada' })
      expect(screen.getByText(THE_RECONNECTION_BANNER)).toBeInTheDocument()
    })

    it('shows the suspended booking link banner with the page, so that it pushes nothing down once the page shows', async () => {
      answers['/api/me/booking-page'] = mySuspendedBookingPage
      slowly = '/api/me/booking-page'
      await renderTheSpaAt('/')

      await screen.findByRole('heading', { name: 'Bonjour Ada' })
      expect(screen.getByText(THE_SUSPENDED_BOOKING_LINK_BANNER)).toBeInTheDocument()
    })
  })
})

const THE_SUSPENDED_BOOKING_LINK_BANNER =
  'Votre lien de prise de rendez-vous est suspendu : reconnectez Google'

const mySuspendedBookingPage = {
  open: true,
  windows: [],
  timeZone: 'Europe/Paris',
  inactivePeriods: [],
  channels: ['call'],
  code: 'AbCdEfGhIjKlMnOpQrStUv',
  calendarConnected: false,
  suspended: true,
  _links: { self: { href: '/api/me/booking-page', method: 'GET' } },
}

const THE_RECONNECTION_BANNER =
  'Google n’accorde plus l’accès à votre agenda : vos échanges planifiés n’y sont plus ajoutés.'

const myConnectionToReconnect = {
  connections: [
    {
      provider: 'google',
      state: 'toReconnect',
      account: 'ada@babbage.test',
      connectedAt: '2026-11-14T09:30:00+00:00',
      synced: 0,
      failed: 0,
      gmailImport: 'off',
      lastGmailNotificationAt: null,
      _links: {},
    },
  ],
  _links: { self: { href: '/api/me/connections', method: 'GET' } },
}
