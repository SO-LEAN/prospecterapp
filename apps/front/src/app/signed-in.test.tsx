import { focusManager } from '@tanstack/react-query'
import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { rememberTheCard, theCardsViewed } from '@/app/layout/recently-viewed'
import type { Account } from '@/features/account/mutations'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
import { renderTheSpaAt } from '@/test/render-the-spa'

/**
 * The layout of every signed-in member's page (`routes/_app.tsx`), on the SPA's routes. It shows one thing while the
 * member's profile is being prepared, another once it is ready, and another when their account cannot be read.
 */

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

const theSession = vi.hoisted(() => ({
  accessToken: async () => 'an access token',
  renewedAccessToken: async () => null,
  signOut: vi.fn(async () => {}),
  signOutEverywhere: vi.fn(async () => {}),
}))

vi.mock('@/shared/auth/session', () => ({ session: theSession }))

const link = (href: string) => ({ href, method: 'PATCH' })

const myEmptyProfile: Account = {
  name: { firstName: null, lastName: null },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    changeMyName: link('/api/me/name'),
    changeMyContactDetails: link('/api/me/contact-details'),
    dashboard: { href: '/api/dashboard', method: 'GET' },
    organizations: { href: '/api/organizations', method: 'GET' },
    contacts: { href: '/api/contacts', method: 'GET' },
    calendar: { href: '/api/me/calendar', method: 'GET' },
  },
}

const myNamedProfile: Account = { ...myEmptyProfile, name: { firstName: 'Ada', lastName: 'Lovelace' } }

const json = (body: unknown, status: number) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })

const refused = (status: number, reason: string) =>
  json({ type: 'about:blank', title: 'Refused', status, detail: `Refused: ${reason}`, reason }, status)

type Answer = () => Response

const anEmptyDay = () =>
  Promise.resolve(
    json({ today: [], next: [], upcoming: 0, _links: { self: { href: '/api/me/day', method: 'GET' } } }, 200),
  )
const aDayNeverRead = () => new Promise<Response>(() => {})
let myDay: () => Promise<Response> = anEmptyDay

const theDocumentsServed = () => new Response(null, { status: 200 })
const noDocuments = () => new Response(null, { status: 404 })
let theInstance: Answer = noDocuments

const anEmptyDashboard = {
  organizationName: 'Babbage & Co',
  markers: [],
  stats: {
    activeOrganizations: 0,
    locatedOrganizations: 0,
    unlocatedOrganizations: 0,
    leadingRegions: [],
    otherLocatedOrganizations: 0,
    contacts: 0,
    exchanges: 0,
    exchangesThisMonth: 0,
    exchangesByMonth: [],
    opportunities: NO_OPPORTUNITY_FIGURES,
  },
}

/**
 * The API answers my account with each `myAccount` answer in turn, then keeps the last one. My account gets a name
 * once I give it. The API also serves what I sign in with, accepts my contact details, and serves an empty dashboard,
 * an empty day and nothing to process. It serves nothing else.
 */
function theApiAnswers(...myAccount: Answer[]) {
  theApi.mockImplementation(async (input, init) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    if (pathname === '/docs/event-storming/' && init?.method === 'HEAD') {
      return theInstance()
    }
    if (pathname === '/api/me/name') {
      myAccount.splice(0, myAccount.length, myProfileNamed)
      return myProfileNamed()
    }
    if (pathname === '/api/me') {
      const answer = myAccount.length > 1 ? myAccount.shift() : myAccount[0]
      return answer ? answer() : refused(404, 'unknownMember')
    }
    if (pathname === '/api/me/sign-in') {
      return json({ loginEmail: 'ada@babbage.test' }, 200)
    }
    if (pathname === '/api/me/contact-details') {
      return json(myEmptyProfile, 200)
    }
    if (pathname === '/api/dashboard') {
      return json(anEmptyDashboard, 200)
    }
    if (pathname === '/api/organizations') {
      return json({ items: [], _links: {} }, 200)
    }
    if (pathname === '/api/me/day') {
      return myDay()
    }
    if (pathname === '/api/me/exchanges-to-process') {
      return json(
        {
          items: [],
          toDos: [],
          contactsToAttach: [],
          toFollowUp: 0,
          sleepingOpportunities: 0,
          _links: { self: { href: pathname, method: 'GET' } },
        },
        200,
      )
    }
    if (pathname === '/api/me/organizations-to-follow-up') {
      return json({ quietForDays: 14, items: [], _links: { self: { href: pathname, method: 'GET' } } }, 200)
    }
    if (pathname === '/api/me/sleeping-opportunities') {
      return json(
        { asleepAfterDays: 14, items: [], _links: { self: { href: pathname, method: 'GET' } } },
        200,
      )
    }
    return refused(404, 'notFound')
  })
}

/** Signs in on the home page. */
async function signIn() {
  await renderTheSpaAt('/')
}

const myProfileNotCreatedYet = () => refused(404, 'unknownPerson')
const myProfileCreated = () => json(myEmptyProfile, 200)
const myProfileNamed = () => json(myNamedProfile, 200)

describe('the layout of a member signed in', () => {
  beforeEach(() => {
    theApi.mockReset()
    theSession.signOut.mockClear()
    theSession.signOutEverywhere.mockClear()
    myDay = anEmptyDay
    theInstance = noDocuments
  })

  it('tells a member whose profile is not created yet that it is being prepared, and lets them sign out', async () => {
    theApiAnswers(myProfileNotCreatedYet)
    await signIn()

    expect(await screen.findByRole('status')).toHaveTextContent('Votre profil est en cours de préparation…')
    expect(screen.getByRole('button', { name: 'Se déconnecter' })).toBeInTheDocument()
    expect(screen.queryByText('Une erreur est survenue')).not.toBeInTheDocument()
  })

  it('asks their name, without a reload, once their profile is created', async () => {
    theApiAnswers(myProfileNotCreatedYet, myProfileCreated)
    await signIn()
    await screen.findByRole('status')

    expect(
      await screen.findByRole('heading', { name: 'Complétez votre profil' }, { timeout: 3_000 }),
    ).toBeInTheDocument()
    expect(screen.getByLabelText('Prénom')).toBeInTheDocument()
  })

  it('shows any other failure to read the account as an error, offering to sign out', async () => {
    theApiAnswers(() => refused(404, 'unknownMember'))
    await signIn()

    expect(await screen.findByText('Une erreur est survenue')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Réessayer' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Se déconnecter' })).toBeInTheDocument()
  })

  it("greets a member by their first name, and their name's menu offers their settings", async () => {
    theApiAnswers(myProfileNamed)
    await signIn()

    expect(await screen.findByRole('heading', { name: 'Bonjour Ada' })).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Ada Lovelace, menu du compte' }))
    expect(await screen.findByRole('menuitem', { name: 'Réglages' })).toHaveAttribute('href', '/settings')
    expect(screen.getByRole('menuitem', { name: 'Se déconnecter' })).toBeInTheDocument()
  })

  it('sums up their day under the greeting', async () => {
    theApiAnswers(myProfileNamed)
    await signIn()

    const greeting = await screen.findByRole('heading', { name: 'Bonjour Ada' })
    expect(
      await within(greeting.parentElement as HTMLElement).findByText(
        /, semaine \d+\. Rien à traiter, aucun échange prévu aujourd’hui\.$/,
      ),
    ).toBeInTheDocument()
  })

  it("opens the architecture's walls in a new tab from the menu of their name, where the instance serves them", async () => {
    theInstance = theDocumentsServed
    theApiAnswers(myProfileNamed)
    await signIn()
    await userEvent.click(await screen.findByRole('button', { name: 'Ada Lovelace, menu du compte' }))

    const architecture = await screen.findByRole('menuitem', { name: 'Architecture' })
    expect(architecture).toHaveAttribute('href', '/docs/event-storming/')
    expect(architecture).toHaveAttribute('target', '_blank')
    expect(architecture).toHaveAttribute('rel', 'noreferrer')
  })

  it("asks the instance once in the session whether it serves the architecture's walls", async () => {
    theInstance = theDocumentsServed
    theApiAnswers(myProfileNamed)
    await signIn()
    await userEvent.click(await screen.findByRole('button', { name: 'Ada Lovelace, menu du compte' }))
    await screen.findByRole('menuitem', { name: 'Architecture' })

    focusManager.setFocused(false)
    focusManager.setFocused(true)

    expect(await screen.findByRole('menuitem', { name: 'Architecture' })).toBeInTheDocument()
    const askedTheInstance = theApi.mock.calls.filter(([, init]) => init?.method === 'HEAD')
    expect(askedTheInstance).toHaveLength(1)
  })

  it('offers no link to the architecture where the instance does not serve its walls', async () => {
    theApiAnswers(myProfileNamed)
    await signIn()
    await userEvent.click(await screen.findByRole('button', { name: 'Ada Lovelace, menu du compte' }))

    expect(await screen.findByRole('menuitem', { name: 'Se déconnecter' })).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Architecture' })).not.toBeInTheDocument()
  })

  it('signs a member out everywhere from the menu of their name, their AIs included', async () => {
    theApiAnswers(myProfileNamed)
    const router = await renderTheSpaAt('/')
    await userEvent.click(await screen.findByRole('button', { name: 'Ada Lovelace, menu du compte' }))

    await userEvent.click(await screen.findByRole('menuitem', { name: 'Se déconnecter partout' }))

    expect(theSession.signOutEverywhere).toHaveBeenCalledOnce()
    expect(theSession.signOut).not.toHaveBeenCalled()
    expect(router.state.location.pathname).toBe('/auth/sign-in')
  })

  it('forgets on sign-out the cards the tab viewed, which another member signing in the tab would see', async () => {
    theApiAnswers(myProfileNamed)
    rememberTheCard({ kind: 'organization', id: '0190a1c0-0000-7000-8000-00000000a001' })
    await renderTheSpaAt('/')
    await userEvent.click(await screen.findByRole('button', { name: 'Ada Lovelace, menu du compte' }))

    await userEvent.click(await screen.findByRole('menuitem', { name: 'Se déconnecter' }))

    expect(theSession.signOut).toHaveBeenCalledOnce()
    expect(theCardsViewed()).toEqual([])
  })

  it('greets a member while their day is still being read, saying the day and its week alone', async () => {
    myDay = aDayNeverRead
    theApiAnswers(myProfileNamed)
    await signIn()

    const greeting = await screen.findByRole('heading', { name: 'Bonjour Ada' })
    expect(
      within(greeting.parentElement as HTMLElement).getByText(
        /^\p{Lu}\p{Ll}+ \d+ \p{Ll}+ \d{4}, semaine \d+$/u,
      ),
    ).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'Ouvrir le jour' })).not.toBeInTheDocument()
  })

  it('leads by the main navigation to « Aujourd’hui », the organizations, the contacts and the calendar', async () => {
    theApiAnswers(myProfileNamed)
    await signIn()

    const mainNavigation = await screen.findByRole('navigation', { name: 'Navigation principale' })
    const linkTo = (name: string) => within(mainNavigation).getByRole('link', { name })
    expect(linkTo('Aujourd’hui')).toHaveAttribute('href', '/')
    expect(linkTo('Organisations')).toHaveAttribute('href', '/organizations')
    expect(linkTo('Contacts')).toHaveAttribute('href', '/contacts')
    expect(linkTo('Calendrier')).toHaveAttribute('href', '/calendar')
  })

  it('leads a member who completed their profile to the home page, greeted by their first name', async () => {
    theApiAnswers(myProfileCreated)
    const router = await renderTheSpaAt('/calendar')

    await userEvent.type(await screen.findByLabelText('Prénom'), 'Ada')
    await userEvent.type(screen.getByLabelText('Nom'), 'Lovelace')
    await userEvent.click(screen.getByRole('button', { name: 'Continuer' }))

    expect(await screen.findByRole('heading', { name: 'Bonjour Ada' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/')
  })
})
