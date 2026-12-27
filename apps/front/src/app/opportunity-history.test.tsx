import { act, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, onTestFinished, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Opportunity, OpportunityHistory } from '@/features/opportunities/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'
import { theMomentOfTheTest } from '@/test/the-moment-of-the-tests'

/** My closed opportunities, on the SPA's routes: the last closed first, the won or the lost ones, in a period. */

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

const AUDIT = '0190a1c0-0000-7000-8000-0000000000a1'
const REFONTE = '0190a1c0-0000-7000-8000-0000000000a2'
const SAFRAN = '0190a1c0-0000-7000-8000-0000000000b1'
const KIABI = '0190a1c0-0000-7000-8000-0000000000b2'
const NICOLAS = '0190a1c0-0000-7000-8000-0000000000c1'
const CALL = '0190a1c0-0000-7000-8000-0000000000e1'

const me: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    organizations: { href: '/api/organizations', method: 'GET' },
    contacts: { href: '/api/contacts', method: 'GET' },
    pipeline: { href: '/api/pipeline', method: 'GET' },
  },
}

/** « Refonte e-commerce », lost for its price with an organization no longer followed. */
const refonte: Opportunity = {
  id: REFONTE,
  name: 'Refonte e-commerce',
  organization: { id: KIABI, name: null },
  endClient: null,
  interlocutor: { id: NICOLAS, name: { firstName: 'Nicolas', lastName: 'Bonnet' } },
  stage: 'proposal',
  dailyRate: null,
  startsOn: null,
  days: null,
  estimatedAmount: null,
  timeline: [{ stage: 'discovery', enteredAt: '2026-10-01T07:00:00+00:00' }],
  outcome: 'lost',
  lossReason: 'price',
  lossComment: null,
  closedAt: '2026-11-03T09:00:00+00:00',
  openedFrom: null,
  exchanges: [],
  createdAt: '2026-10-01T07:00:00+00:00',
  modifiedAt: '2026-11-03T09:00:00+00:00',
  _links: {
    self: { href: `/api/opportunities/${REFONTE}`, method: 'GET' },
    organization: { href: `/api/organizations/${KIABI}`, method: 'GET' },
    revise: { href: `/api/opportunities/${REFONTE}`, method: 'PATCH' },
  },
}

/** « Audit SI 2027 », won with Safran SA after its qualification, opened from a call. */
const audit: Opportunity = {
  id: AUDIT,
  name: 'Audit SI 2027',
  organization: { id: SAFRAN, name: 'Safran SA' },
  endClient: null,
  interlocutor: null,
  stage: 'qualification',
  dailyRate: 65000,
  startsOn: null,
  days: null,
  estimatedAmount: null,
  timeline: [
    { stage: 'discovery', enteredAt: '2026-10-01T07:00:00+00:00' },
    { stage: 'qualification', enteredAt: '2026-10-05T12:30:00+00:00' },
  ],
  outcome: 'won',
  lossReason: null,
  lossComment: null,
  closedAt: '2026-10-10T08:00:00+00:00',
  openedFrom: CALL,
  exchanges: [],
  createdAt: '2026-10-01T07:00:00+00:00',
  modifiedAt: '2026-10-10T08:00:00+00:00',
  _links: {
    self: { href: `/api/opportunities/${AUDIT}`, method: 'GET' },
    organization: { href: `/api/organizations/${SAFRAN}`, method: 'GET' },
    openedFrom: { href: `/api/exchanges/${CALL}`, method: 'GET' },
  },
}

const historyOf = (...items: Opportunity[]): OpportunityHistory => ({
  items,
  _links: { self: { href: '/api/opportunities/closed', method: 'GET' } },
})

type Answers = {
  /** The history read after an opportunity, by the opportunity's id. */
  after?: Record<string, OpportunityHistory>
  /** Whether the call « Audit SI 2027 » was opened from is still kept. */
  callKept?: boolean
  /** « Audit SI 2027 » as its sheet reads it. */
  auditRead?: Opportunity
}

/** The API answers the history given, and records each URL it was asked. */
function theApiAnswers(
  history: OpportunityHistory = historyOf(refonte, audit),
  { after = {}, callKept = true, auditRead = audit }: Answers = {},
) {
  const asked: URL[] = []
  theApi.mockImplementation(async (input) => {
    const url = new URL((input as Request).url)
    asked.push(url)
    if (url.pathname === `/api/exchanges/${CALL}`) {
      return callKept
        ? Response.json({
            id: CALL,
            channel: 'call',
            direction: 'outbound',
            occurredAt: '2026-09-30T14:00:00+00:00',
            _links: { self: { href: `/api/exchanges/${CALL}`, method: 'GET' } },
          })
        : Response.json(
            { type: 'about:blank', title: 'Not Found', status: 404, reason: 'unknownExchange' },
            { status: 404, headers: { 'Content-Type': 'application/problem+json' } },
          )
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
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/opportunities/closed': after[url.searchParams.get('after') ?? ''] ?? history,
      [`/api/opportunities/${AUDIT}`]: auditRead,
      [`/api/opportunities/${REFONTE}`]: refonte,
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
  return asked
}

/** The router shows a page loading after a second (`defaultPendingMs`), on a clock that stands still in the tests. */
const PAST_THE_PENDING_DELAY_MS = 2_000

/** An element's text, its no-break spaces read as spaces. */
const textOf = (element: HTMLElement) => element.textContent?.replace(/\s/g, ' ')

describe('the history of my opportunities', () => {
  afterEach(() => {
    act(() => toast.dismiss())
    theApi.mockReset()
  })

  it('opens from the sidebar, under the pipeline', async () => {
    theApiAnswers()
    await renderTheSpaAt('/calendar')

    const navigation = await screen.findByRole('navigation', { name: 'Navigation principale' })
    expect(
      within(navigation)
        .getAllByRole('link')
        .map((link) => link.textContent),
    ).toEqual(['Organisations', 'Pipeline', 'Historique', 'Contacts'])
    await userEvent.click(within(navigation).getByRole('link', { name: 'Historique' }))

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Historique des opportunités' }),
    ).toBeInTheDocument()
  })

  it('shows itself as the history, apart from the pipeline, in the sidebar', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline/history')

    expect(
      await screen.findByText('Les opportunités gagnées ou perdues, de la dernière close à la première.'),
    ).toBeInTheDocument()
    const navigation = screen.getByRole('navigation', { name: 'Navigation principale' })
    expect(within(navigation).getByRole('link', { name: 'Historique' })).toHaveAttribute(
      'aria-current',
      'page',
    )
    expect(within(navigation).getByRole('link', { name: 'Pipeline' })).not.toHaveAttribute('aria-current')
  })

  it('offers each outcome, the one kept pressed, and the period from its first day', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline/history?from=2020-01-01')

    const outcomes = await screen.findByRole('group', { name: 'Issue' })
    expect(
      within(outcomes)
        .getAllByRole('button')
        .map((button) => [button.textContent, button.getAttribute('aria-pressed'), button.dataset.variant]),
    ).toEqual([
      ['Toutes', 'true', 'secondary'],
      ['Gagnées', 'false', 'ghost'],
      ['Perdues', 'false', 'ghost'],
    ])
    const period = screen.getByRole('group', { name: 'Période de clôture' })
    expect(textOf(period)).toMatch(
      /^Période de clôtureCloses du.*mer\. 1 janv\. 2020.*auChoisir un jourToute la période$/,
    )
  })

  it('takes the period off from its last day alone', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline/history?to=2020-12-31')

    const period = await screen.findByRole('group', { name: 'Période de clôture' })
    expect(within(period).getByRole('button', { name: 'au' })).toHaveTextContent('jeu. 31 déc. 2020')
    expect(within(period).getByRole('button', { name: 'Toute la période' })).toBeInTheDocument()
  })

  it('ignores the filters of a link that holds no outcome and no day', async () => {
    const asked = theApiAnswers()
    await renderTheSpaAt('/pipeline/history?outcome=open&from=yesterday&to=2026-02')

    expect(await screen.findByRole('button', { name: 'Toutes' })).toHaveAttribute('aria-pressed', 'true')
    expect(
      asked
        .filter(({ pathname }) => pathname === '/api/opportunities/closed')
        .map(({ searchParams }) => [...searchParams.keys()]),
    ).toEqual([['timeZone']])
  })

  it('keeps the won ones only, as the API reads them', async () => {
    const asked = theApiAnswers()
    await renderTheSpaAt('/pipeline/history')

    await userEvent.click(await screen.findByRole('button', { name: 'Gagnées' }))

    await vi.waitFor(() =>
      expect(
        asked
          .filter(({ pathname }) => pathname === '/api/opportunities/closed')
          .map(({ searchParams }) => searchParams.get('outcome')),
      ).toEqual([null, 'won']),
    )
  })

  it('says so when the history cannot be read', async () => {
    theApiAnswers()
    const answers = theApi.getMockImplementation()
    theApi.mockImplementation(async (input, init) =>
      new URL((input as Request).url).pathname === '/api/opportunities/closed'
        ? Response.json(
            { type: 'about:blank', title: 'Internal Server Error', status: 500 },
            { status: 500, headers: { 'Content-Type': 'application/problem+json' } },
          )
        : (answers as typeof globalThis.fetch)(input, init),
    )
    await renderTheSpaAt('/pipeline/history')

    expect(await screen.findByText('Une erreur est survenue')).toBeInTheDocument()
  })

  it('shows the history loading while it comes', async () => {
    theApiAnswers()
    const answers = theApi.getMockImplementation()
    theApi.mockImplementation(async (input, init) =>
      new URL((input as Request).url).pathname === '/api/opportunities/closed'
        ? new Promise<Response>(() => {})
        : (answers as typeof globalThis.fetch)(input, init),
    )
    const router = await renderTheSpaAt('/calendar')
    await screen.findByRole('navigation', { name: 'Navigation principale' })

    void router.navigate({ to: '/pipeline/history' })
    vi.setSystemTime(theMomentOfTheTest().getTime() + PAST_THE_PENDING_DELAY_MS)

    await vi.waitFor(
      () => expect(screen.getByRole('main').querySelector('[aria-busy="true"]')).not.toBeNull(),
      { timeout: PAST_THE_PENDING_DELAY_MS },
    )
  })

  it('leaves the page where the member scrolled it when a filter changes', async () => {
    const asked = theApiAnswers()
    await renderTheSpaAt('/pipeline/history')
    await screen.findByRole('list', { name: 'Opportunités closes' })
    const scrolled = vi.spyOn(window, 'scrollTo').mockImplementation(() => {})
    onTestFinished(() => scrolled.mockRestore())

    await userEvent.click(screen.getByRole('button', { name: 'Perdues' }))

    await vi.waitFor(() => expect(asked.at(-1)?.searchParams.get('outcome')).toBe('lost'))
    expect(scrolled).not.toHaveBeenCalled()
  })

  it('leaves the page where the member scrolled it when a closed one opens', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt('/pipeline/history')
    await screen.findByRole('list', { name: 'Opportunités closes' })
    const scrolled = vi.spyOn(window, 'scrollTo').mockImplementation(() => {})
    onTestFinished(() => scrolled.mockRestore())

    await userEvent.click(screen.getByRole('button', { name: /^Refonte e-commerce/ }))

    await vi.waitFor(() => expect(router.state.location.search).toMatchObject({ opportunity: REFONTE }))
    expect(scrolled).not.toHaveBeenCalled()
  })

  it('leaves the page where the member scrolled it when a closed one closes', async () => {
    theApiAnswers()
    const router = await renderTheSpaAt(`/pipeline/history?opportunity=${REFONTE}`)
    await screen.findByRole('dialog', { name: 'Refonte e-commerce' })
    const scrolled = vi.spyOn(window, 'scrollTo').mockImplementation(() => {})
    onTestFinished(() => scrolled.mockRestore())

    await userEvent.keyboard('{Escape}')

    await vi.waitFor(() => expect(router.state.location.search).not.toHaveProperty('opportunity'))
    expect(scrolled).not.toHaveBeenCalled()
  })

  it('closes a closed one, and keeps the filters', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/pipeline/history?outcome=lost&opportunity=${REFONTE}`)

    await screen.findByRole('dialog', { name: 'Refonte e-commerce' })
    await userEvent.keyboard('{Escape}')

    await vi.waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(screen.getByRole('button', { name: 'Perdues' })).toHaveAttribute('aria-pressed', 'true')
  })

  it('shows each closed one, the last closed first, with its organization, its interlocutor, its daily rate, its closing and why it was lost', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline/history')

    const closed = await screen.findByRole('list', { name: 'Opportunités closes' })
    expect(within(closed).getAllByRole('listitem').map(textOf)).toEqual([
      'Refonte e-commerceEntreprise qui n’est plus suivieNicolas BonnetPerdue le mar. 3 nov.Prix',
      'Audit SI 2027Safran SA650 €/jGagnée le sam. 10 oct.',
    ])
  })

  it('keeps the lost ones only, as the API reads them', async () => {
    const asked = theApiAnswers()
    await renderTheSpaAt('/pipeline/history')

    await userEvent.click(await screen.findByRole('button', { name: 'Perdues' }))

    expect(await screen.findByRole('button', { name: 'Perdues', pressed: true })).toBeInTheDocument()
    expect(
      asked
        .filter(({ pathname }) => pathname === '/api/opportunities/closed')
        .map(({ searchParams }) => searchParams.get('outcome')),
    ).toEqual([null, 'lost'])
  })

  it('keeps the ones closed in a period, from its first day to its last', async () => {
    const asked = theApiAnswers()
    await renderTheSpaAt('/pipeline/history')

    await userEvent.click(await screen.findByRole('button', { name: 'Closes du' }))
    await userEvent.type(screen.getByRole('textbox', { name: 'Taper une date' }), '01/10/2026{Enter}')
    await userEvent.click(screen.getByRole('button', { name: 'au' }))
    await userEvent.type(screen.getByRole('textbox', { name: 'Taper une date' }), '31/10/2026{Enter}')

    await vi.waitFor(() =>
      expect(
        asked
          .filter(({ pathname }) => pathname === '/api/opportunities/closed')
          .map(({ searchParams }) => [searchParams.get('from'), searchParams.get('to')]),
      ).toEqual([
        [null, null],
        ['2026-10-01', null],
        ['2026-10-01', '2026-10-31'],
      ]),
    )
  })

  it('shows the next closed ones after the first slice, read with the same filters', async () => {
    const asked = theApiAnswers(
      {
        items: [refonte],
        _links: {
          self: { href: '/api/opportunities/closed?outcome=lost', method: 'GET' },
          next: { href: `/api/opportunities/closed?after=${REFONTE}&outcome=lost`, method: 'GET' },
        },
      },
      { after: { [REFONTE]: historyOf({ ...audit, outcome: 'lost', lossReason: 'timing' }) } },
    )
    await renderTheSpaAt('/pipeline/history?outcome=lost')

    await userEvent.click(await screen.findByRole('button', { name: 'Afficher la suite' }))

    const closed = screen.getByRole('list', { name: 'Opportunités closes' })
    await vi.waitFor(() => expect(within(closed).getAllByRole('listitem')).toHaveLength(2))
    expect(within(closed).getAllByRole('listitem')[1]).toHaveTextContent('Audit SI 2027')
    expect(screen.queryByRole('button', { name: 'Afficher la suite' })).not.toBeInTheDocument()
    expect(asked.at(-1)?.search).toBe(
      `?outcome=lost&timeZone=${encodeURIComponent(Intl.DateTimeFormat().resolvedOptions().timeZone)}&after=${REFONTE}`,
    )
  })

  it('goes on from the last slice read, and starts again from the first one under new filters', async () => {
    theApiAnswers(
      {
        items: [refonte],
        _links: {
          self: { href: '/api/opportunities/closed', method: 'GET' },
          next: { href: `/api/opportunities/closed?after=${REFONTE}`, method: 'GET' },
        },
      },
      {
        after: {
          [REFONTE]: {
            items: [audit],
            _links: {
              self: { href: `/api/opportunities/closed?after=${REFONTE}`, method: 'GET' },
              next: { href: `/api/opportunities/closed?after=${AUDIT}`, method: 'GET' },
            },
          },
        },
      },
    )
    await renderTheSpaAt('/pipeline/history')

    await userEvent.click(await screen.findByRole('button', { name: 'Afficher la suite' }))
    const closed = screen.getByRole('list', { name: 'Opportunités closes' })
    await vi.waitFor(() => expect(within(closed).getAllByRole('listitem')).toHaveLength(2))
    expect(screen.getByRole('button', { name: 'Afficher la suite' })).toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'Gagnées' }))

    await vi.waitFor(() =>
      expect(screen.getByRole('button', { name: 'Gagnées' })).toHaveAttribute('aria-pressed', 'true'),
    )
    expect(
      within(screen.getByRole('list', { name: 'Opportunités closes' }))
        .getAllByRole('listitem')
        .map(textOf),
    ).toEqual(['Refonte e-commerceEntreprise qui n’est plus suivieNicolas BonnetPerdue le mar. 3 nov.Prix'])
  })

  it('explains where the closed ones come from while none is closed', async () => {
    theApiAnswers(historyOf())
    await renderTheSpaAt('/pipeline/history')

    expect(await screen.findByText('Aucune opportunité close')).toBeInTheDocument()
    expect(
      screen.getByText('Une opportunité gagnée ou perdue dans le pipeline quitte le tableau et vient ici.'),
    ).toBeInTheDocument()
  })

  it('says that no closed one matches the filters, and offers to take them off', async () => {
    const asked = theApiAnswers(historyOf())
    await renderTheSpaAt('/pipeline/history?outcome=won')

    expect(
      await screen.findByText('Aucune opportunité close ne correspond à ces critères'),
    ).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Voir toutes les opportunités closes' }))

    await vi.waitFor(() =>
      expect(
        asked
          .filter(({ pathname }) => pathname === '/api/opportunities/closed')
          .map(({ searchParams }) => searchParams.get('outcome')),
      ).toEqual(['won', null]),
    )
  })

  it('takes the period off, and keeps the outcome', async () => {
    const asked = theApiAnswers()
    await renderTheSpaAt('/pipeline/history?outcome=lost&from=2026-10-01&to=2026-10-31')

    await userEvent.click(await screen.findByRole('button', { name: 'Toute la période' }))

    await vi.waitFor(() =>
      expect(asked.at(-1)?.searchParams.toString()).toBe(
        new URLSearchParams({
          outcome: 'lost',
          timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone,
        }).toString(),
      ),
    )
    expect(screen.queryByRole('button', { name: 'Toute la période' })).not.toBeInTheDocument()
  })

  it('opens a closed one on its timeline: each stage it entered, its closing, and the exchange it was opened from', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline/history')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))

    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    const timeline = await within(sheet).findByRole('list', { name: 'Frise' })
    expect(within(timeline).getAllByRole('listitem').map(textOf)).toEqual([
      'DécouverteEntrée le jeu. 1 oct. · 7h00',
      'QualificationEntrée le lun. 5 oct. · 12h30',
      'GagnéeLe sam. 10 oct. · 8h00',
    ])
    expect(
      await within(sheet).findByText('Ouverte depuis un échange du mer. 30 sept. · 14h00'),
    ).toBeInTheDocument()
  })

  it('heads a closed one with how it was closed, not with the stage it left', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/pipeline/history?opportunity=${REFONTE}`)

    const sheet = await screen.findByRole('dialog', { name: 'Refonte e-commerce' })
    await within(sheet).findByRole('list', { name: 'Frise' })
    expect(sheet).toHaveAccessibleDescription('Perdue')
  })

  it('says why a closed one was lost on its timeline, and names no exchange it was not opened from', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/pipeline/history?opportunity=${REFONTE}`)

    const sheet = await screen.findByRole('dialog', { name: 'Refonte e-commerce' })
    const timeline = await within(sheet).findByRole('list', { name: 'Frise' })
    expect(within(timeline).getAllByRole('listitem').at(-1)).toHaveTextContent(
      'PerdueLe mar. 3 nov. · 9h00, pour Prix',
    )
    expect(within(sheet).queryByText(/^Ouverte depuis/)).not.toBeInTheDocument()
  })

  it('names no exchange that is no longer kept', async () => {
    theApiAnswers(historyOf(refonte, audit), { callKept: false })
    await renderTheSpaAt(`/pipeline/history?opportunity=${AUDIT}`)

    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await within(sheet).findByRole('list', { name: 'Frise' })
    await act(() => new Promise((resolve) => setTimeout(resolve, 50)))

    expect(within(sheet).queryByText(/^Ouverte depuis/)).not.toBeInTheDocument()
  })

  it('writes the notes of a lost one, and shows them on its sheet', async () => {
    theApiAnswers()
    const sent = theRevisionsAnswered({ ...refonte, notes: 'Perdue face à un concurrent moins cher' })
    await renderTheSpaAt(`/pipeline/history?opportunity=${REFONTE}`)

    const sheet = await screen.findByRole('dialog', { name: 'Refonte e-commerce' })
    await userEvent.click(await within(sheet).findByRole('button', { name: 'Corriger' }))
    await userEvent.type(within(sheet).getByLabelText(/^Notes/), 'Perdue face à un concurrent moins cher')
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))

    expect(await within(sheet).findByRole('region', { name: 'Notes' })).toHaveTextContent(
      'Perdue face à un concurrent moins cher',
    )
    expect(sent).toEqual([
      {
        path: `/api/opportunities/${REFONTE}`,
        body: expect.objectContaining({ notes: 'Perdue face à un concurrent moins cher' }),
      },
    ])
  })

  /** The API takes each revision of « Refonte e-commerce », then reads it as `revised`. Returns the revisions sent. */
  function theRevisionsAnswered(revised: Opportunity) {
    const sent: { path: string; body: unknown }[] = []
    const answering = theApi.getMockImplementation()
    let read = refonte
    theApi.mockImplementation(async (input, init) => {
      const request = input as Request
      const path = new URL(request.url).pathname
      if (request.method === 'PATCH') {
        sent.push({ path, body: await request.json() })
        read = revised
        return Response.json({ id: REFONTE })
      }
      if (path === `/api/opportunities/${REFONTE}`) return Response.json(read)
      return answering ? answering(input, init) : Response.json({})
    })
    return sent
  }

  describe('the exchanges its timeline shows', () => {
    const unlinkTheCall = { href: `/api/opportunities/${AUDIT}/exchanges/${CALL}`, method: 'DELETE' }
    const auditShowingTheCall: Opportunity = {
      ...audit,
      exchanges: [
        {
          id: CALL,
          _links: { self: { href: `/api/exchanges/${CALL}`, method: 'GET' }, unlink: unlinkTheCall },
        },
      ],
    }

    it('lists each exchange linked to it, by its channel and its moment', async () => {
      theApiAnswers(historyOf(refonte, audit), { auditRead: auditShowingTheCall })
      await renderTheSpaAt(`/pipeline/history?opportunity=${AUDIT}`)

      const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
      const exchanges = await within(sheet).findByRole('list', { name: 'Échanges' })

      expect((await within(exchanges).findAllByRole('listitem')).map(textOf)).toEqual([
        'Appel · mer. 30 sept. · 14h00Délier',
      ])
    })

    it('unlinks an exchange by its link', async () => {
      theApiAnswers(historyOf(refonte, audit), { auditRead: auditShowingTheCall })
      const sent = theMethodsSent()
      await renderTheSpaAt(`/pipeline/history?opportunity=${AUDIT}`)

      const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
      await userEvent.click(await within(sheet).findByRole('button', { name: 'Délier' }))

      await vi.waitFor(() => expect(sent).toContainEqual(`DELETE ${unlinkTheCall.href}`))
    })

    it('lists no exchange while none is linked to it', async () => {
      theApiAnswers()
      await renderTheSpaAt(`/pipeline/history?opportunity=${AUDIT}`)

      const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
      await within(sheet).findByRole('list', { name: 'Frise' })

      expect(within(sheet).queryByRole('list', { name: 'Échanges' })).not.toBeInTheDocument()
    })

    /** Each request's method and path, as the API answers it already. */
    function theMethodsSent() {
      const sent: string[] = []
      const answering = theApi.getMockImplementation()
      theApi.mockImplementation(async (input, init) => {
        const request = input as Request
        sent.push(`${request.method} ${new URL(request.url).pathname}`)
        return answering ? answering(input, init) : Response.json({})
      })
      return sent
    }
  })
})
