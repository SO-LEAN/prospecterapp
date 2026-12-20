import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, onTestFinished, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Contact, ContactInList } from '@/features/contacts/queries'
import type { Exchange, ExchangeDetail } from '@/features/exchanges/queries'
import { onAWideScreen } from '@/test/a-screen'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** A contact's preview beside the contacts list, on the SPA's routes. */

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

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'
const JULIE = '0190a1c0-0000-7000-8000-000000000008'

const me: Account = {
  name: { firstName: 'Alan', lastName: 'Turing' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const aContact = (id: string, firstName: string, lastName: string, jobTitle: string): ContactInList => ({
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id,
  name: { firstName, lastName },
  title: 'x',
  jobTitle,
  contactDetails: { email: null, phoneNumber: null, links: [] },
  masked: false,
  organizations: [],
  tags: { own: [], inherited: [], automatic: [], toAttach: false },
  _links: { self: { href: `/api/contacts/${id}`, method: 'GET' } },
})

const nicolas = aContact(NICOLAS, 'Nicolas', 'Bonnet', 'Engineering Manager')
const julie = aContact(JULIE, 'Julie', 'Martin', 'CTO')

const aCallWithNicolas: Exchange = {
  id: '0190a1c0-0000-7000-8000-000000000030',
  channel: 'call',
  direction: 'outbound',
  canceller: null,
  occurredAt: '2026-11-16T14:00:00+00:00',
  status: 'done',
  durationInMinutes: null,
  text: null,
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [],
  attachmentCount: 0,
  contactToAttach: false,
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self: { href: '/api/exchanges/0190a1c0-0000-7000-8000-000000000030', method: 'GET' } },
}

const A_MEETING = '0190a1c0-0000-7000-8000-000000000031'

const aMeetingWithNicolas: Exchange = {
  ...aCallWithNicolas,
  id: A_MEETING,
  channel: 'meeting',
  occurredAt: '2026-12-01T09:00:00+00:00',
  status: 'planned',
  durationInMinutes: 60,
  _links: { self: { href: `/api/exchanges/${A_MEETING}`, method: 'GET' } },
}

/** Nicolas's card, which the exchange's panel sums up. */
const nicolasCard: Contact = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: NICOLAS,
  revision: 1,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  possibleDuplicates: [],
  createdByAnAI: false,
  title: 'mr',
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: { href: `/api/contacts/${NICOLAS}`, method: 'GET' } },
}

/** An exchange with Nicolas in detail, as its panel reads it. */
const inDetail = (exchange: Exchange, text: string): ExchangeDetail => ({
  ...exchange,
  revision: 1,
  interlocutor: { kind: 'person', id: NICOLAS, name: 'Nicolas Bonnet', presence: 'present' },
  text,
  place: null,
  link: null,
  linkAwaited: false,
  phoneNumber: null,
  noted: { at: '2026-11-17T09:05:00+00:00', by: { name: { firstName: 'Grace', lastName: 'Hopper' } } },
  corrected: null,
  redacted: null,
  attachments: [],
  hiddenAttachments: 0,
  opportunities: [],
  campaign: null,
})

/** A contact's timeline, which offers to note and to plan. */
const aTimelineOffering = (path: string) => ({
  items: [],
  toRedact: 0,
  _links: {
    self: { href: path, method: 'GET' },
    noteExchange: { href: path, method: 'POST' },
    planExchange: { href: path, method: 'POST' },
  },
})

/** The paths the SPA asked the API for. */
function theApiAnswers() {
  const asked: string[] = []
  theApi.mockImplementation(async (input) => {
    const url = new URL(input instanceof Request ? input.url : String(input))
    asked.push(url.pathname)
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
      '/api/contacts': {
        items: [nicolas, julie],
        _links: {
          self: { href: '/api/contacts', method: 'GET' },
          search: { href: '/api/contacts', method: 'GET' },
        },
      },
      [`/api/contacts/${NICOLAS}/exchanges`]: {
        items: [aCallWithNicolas],
        _links: { self: { href: `/api/contacts/${NICOLAS}/exchanges`, method: 'GET' } },
      },
      [`/api/contacts/${NICOLAS}/upcoming-exchanges`]: {
        items: [aMeetingWithNicolas],
        _links: { self: { href: `/api/contacts/${NICOLAS}/upcoming-exchanges`, method: 'GET' } },
      },
      [`/api/contacts/${NICOLAS}`]: nicolasCard,
      [`/api/contacts/${JULIE}/exchanges`]: aTimelineOffering(`/api/contacts/${JULIE}/exchanges`),
      [`/api/contacts/${NICOLAS}/to-dos`]: {
        toDos: [],
        _links: {
          self: { href: `/api/contacts/${NICOLAS}/to-dos`, method: 'GET' },
          noteToDo: { href: `/api/contacts/${NICOLAS}/to-dos`, method: 'POST' },
        },
      },
      [`/api/exchanges/${A_MEETING}`]: inDetail(aMeetingWithNicolas, 'Périmètre de la mission'),
      [`/api/exchanges/${aCallWithNicolas.id}`]: inDetail(aCallWithNicolas, 'Premier appel'),
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
  return asked
}

const rowOf = (name: string) => screen.getByRole('link', { name }).closest('tr') as HTMLElement

describe("a contact's preview beside the contacts list", () => {
  afterEach(() => theApi.mockReset())

  it('opens on a click on their row, with their exchanges read then, the list kept as searched and the contact named in the address', async () => {
    const asked = theApiAnswers()
    const router = await renderTheSpaAt('/contacts?q=bo')
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })
    expect(asked).not.toContain(`/api/contacts/${NICOLAS}/exchanges`)

    await userEvent.click(within(rowOf('Nicolas Bonnet')).getByText('Engineering Manager'))

    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })
    const last = await within(preview).findByRole('region', { name: 'Derniers échanges' })
    expect(within(last).getByText('lun. 16 nov.')).toBeInTheDocument()
    expect(screen.getByRole('searchbox')).toHaveValue('bo')
    expect(router.state.location.search).toEqual({ q: 'bo', tags: '', selected: NICOLAS })
    expect(rowOf('Julie Martin')).toBeInTheDocument()
  })

  it('leaves the list at once on going back, however many contacts the member chose', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/')
    await router.navigate({ to: '/contacts' })
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    await userEvent.click(screen.getByRole('button', { name: 'Aperçu de Julie Martin' }))
    await waitFor(() => expect(router.state.location.search).toMatchObject({ selected: JULIE }))

    router.history.back()

    await waitFor(() => expect(router.state.location.pathname).toBe('/'))
  })

  it('leaves the list where the member scrolled it once a contact is chosen', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts')
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })
    const scrolled = vi.spyOn(window, 'scrollTo').mockImplementation(() => {})
    onTestFinished(() => scrolled.mockRestore())

    await userEvent.click(screen.getByRole('button', { name: 'Aperçu de Julie Martin' }))

    await waitFor(() => expect(router.state.location.search).toMatchObject({ selected: JULIE }))
    expect(scrolled).not.toHaveBeenCalled()
  })

  it('loads the list no more once a contact is chosen: its loader depends on the search only', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts?q=bo')

    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Julie Martin' }))

    await waitFor(() => expect(router.state.location.search).toMatchObject({ selected: JULIE }))
    expect(router.state.matches.at(-1)?.loaderDeps).toEqual({ q: 'bo', tags: '' })
  })

  it('chooses the contact whose card the member opens from their row, for going back to it', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts?q=bo')

    await userEvent.click(await screen.findByRole('link', { name: 'Julie Martin' }))
    await waitFor(() => expect(router.state.location.pathname).toBe(`/contacts/${JULIE}`))
    router.history.back()

    await waitFor(() => expect(router.state.location.search).toEqual({ q: 'bo', tags: '', selected: JULIE }))
  })

  it('moves to the next contact with the down arrow, then opens their card with Enter', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })

    await userEvent.keyboard('{ArrowDown}')

    expect(await screen.findByRole('complementary', { name: 'Aperçu de Julie Martin' })).toBeInTheDocument()
    await userEvent.keyboard('{Enter}')
    await waitFor(() => expect(router.state.location.pathname).toBe(`/contacts/${JULIE}`))
  })

  it('closes with Escape', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })

    await userEvent.keyboard('{Escape}')

    expect(screen.queryByRole('complementary', { name: /^Aperçu/ })).not.toBeInTheDocument()
  })

  it('closes with its cross', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })

    await userEvent.click(within(preview).getByRole('button', { name: 'Fermer l’aperçu' }))

    expect(screen.queryByRole('complementary', { name: /^Aperçu/ })).not.toBeInTheDocument()
  })

  it('opens their next exchange in its panel, the list kept as searched', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts?q=bo')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })
    const next = await within(preview).findByRole('region', { name: 'Prochain échange' })

    await userEvent.click(within(next).getByRole('button', { name: /Rendez-vous/ }))

    const sheet = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(sheet).findByText('Périmètre de la mission')).toBeInTheDocument()
    expect(router.state.location.search).toEqual({
      q: 'bo',
      tags: '',
      selected: NICOLAS,
      exchange: A_MEETING,
    })
    expect(screen.getByRole('searchbox', { hidden: true })).toHaveValue('bo')
  })

  it('opens one of their last exchanges in its panel', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts?q=bo')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })
    const last = await within(preview).findByRole('region', { name: 'Derniers échanges' })

    await userEvent.click(within(last).getByRole('button', { name: /Appel émis/ }))

    const sheet = await screen.findByRole('dialog', { name: 'Échange' })
    expect(await within(sheet).findByText('Premier appel')).toBeInTheDocument()
    expect(router.state.location.search).toEqual({
      q: 'bo',
      tags: '',
      selected: NICOLAS,
      exchange: aCallWithNicolas.id,
    })
  })

  it('stays open once the exchange opened from it is closed', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/contacts?q=bo')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Nicolas Bonnet' }))
    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })
    const next = await within(preview).findByRole('region', { name: 'Prochain échange' })
    await userEvent.click(within(next).getByRole('button', { name: /Rendez-vous/ }))
    await screen.findByRole('dialog', { name: 'Échange' })

    await userEvent.keyboard('{Escape}')

    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Échange' })).not.toBeInTheDocument())
    expect(screen.getByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })).toBeInTheDocument()
    expect(router.state.location.search).toEqual({ q: 'bo', tags: '', selected: NICOLAS })
  })
})

describe("a contact's preview as a reading pane, on a wide screen", () => {
  onAWideScreen()
  afterEach(() => theApi.mockReset())

  it('shows the first contact from the first display', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')

    expect(await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })).toBeInTheDocument()
  })

  it('moves along with J', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })

    await userEvent.keyboard('j')

    expect(await screen.findByRole('complementary', { name: 'Aperçu de Julie Martin' })).toBeInTheDocument()
  })

  it('stays closed once Escape closed it, while J moves the active row, until Enter opens it again', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await screen.findByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })

    await userEvent.keyboard('{Escape}j')

    expect(screen.queryByRole('complementary', { name: /^Aperçu/ })).not.toBeInTheDocument()
    await userEvent.keyboard('{Enter}')
    expect(await screen.findByRole('complementary', { name: 'Aperçu de Julie Martin' })).toBeInTheDocument()
  })
})

describe('the gestures on the contacts list', () => {
  afterEach(() => theApi.mockReset())

  it('plans an exchange with the contact of the row the pointer moved over, on P', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await screen.findByRole('link', { name: 'Julie Martin' })

    await userEvent.hover(rowOf('Julie Martin'))
    await userEvent.keyboard('p')

    const dialog = await screen.findByRole('dialog', { name: 'Planifier un échange' })
    expect(
      within(dialog).getByText('Un appel, un rendez-vous ou une visio à venir avec Julie Martin.'),
    ).toBeInTheDocument()
  })

  it.each([
    ['p', 'Planifier un échange'],
    ['a', 'Nouvelle action à faire'],
  ])(
    'gives the focus back to the row once the dialog of %s closes, for its keys to go on',
    async (key, dialog) => {
      theApiAnswers()
      await renderTheSpaAt('/contacts')
      await screen.findByRole('link', { name: 'Julie Martin' })
      await userEvent.hover(rowOf('Julie Martin'))
      await userEvent.keyboard(key)
      await screen.findByRole('dialog', { name: dialog })

      await userEvent.keyboard('{Escape}')

      await waitFor(() =>
        expect(screen.getByRole('button', { name: 'Aperçu de Julie Martin' })).toHaveFocus(),
      )
    },
  )

  it('offers in the preview the gestures the contact’s answers carry, and no other', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Julie Martin' }))
    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Julie Martin' })

    expect(await within(preview).findByRole('button', { name: 'Noter' })).toBeInTheDocument()
    expect(within(preview).getByRole('button', { name: 'Planifier' })).toBeInTheDocument()
    expect(within(preview).queryByRole('button', { name: 'Action' })).not.toBeInTheDocument()
  })

  it('notes an exchange with the previewed contact from the preview’s « Noter »', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await userEvent.click(await screen.findByRole('button', { name: 'Aperçu de Julie Martin' }))
    const preview = await screen.findByRole('complementary', { name: 'Aperçu de Julie Martin' })

    await userEvent.click(await within(preview).findByRole('button', { name: 'Noter' }))

    const dialog = await screen.findByRole('dialog', { name: 'Noter un échange' })
    expect(
      within(dialog).getByText('Un appel, un message ou un rendez-vous avec Julie Martin.'),
    ).toBeInTheDocument()
  })

  it('says on A that the member may not note a to-do for the active contact whose to-dos do not offer it', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await screen.findByRole('link', { name: 'Julie Martin' })

    await userEvent.hover(rowOf('Julie Martin'))
    await userEvent.keyboard('a')

    const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    expect(
      await within(dialog).findByText('Vous ne pouvez pas noter d’action à faire pour Julie Martin.'),
    ).toBeInTheDocument()
    expect(within(dialog).queryByLabelText('Ce qu’il y a à faire')).not.toBeInTheDocument()
  })

  it('opens on A the to-do form for the active contact whose to-dos offer it', async () => {
    theApiAnswers()
    await renderTheSpaAt('/contacts')
    await screen.findByRole('link', { name: 'Nicolas Bonnet' })

    await userEvent.keyboard('a')

    const dialog = await screen.findByRole('dialog', { name: 'Nouvelle action à faire' })
    expect(within(dialog).getByText('Pour Nicolas Bonnet')).toBeInTheDocument()
    expect(await within(dialog).findByLabelText('Ce qu’il y a à faire')).toBeInTheDocument()
  })
})
