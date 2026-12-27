import { act, fireEvent, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type {
  Opportunity,
  Pipeline,
  PipelineOpportunity,
  PipelineStage,
} from '@/features/opportunities/queries'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** My pipeline, on the SPA's routes: my open opportunities in a column per stage, and the cards I drag to move or close them. */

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
const SAFRAN = '0190a1c0-0000-7000-8000-0000000000b1'
const NICOLAS = '0190a1c0-0000-7000-8000-0000000000c1'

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

const audit: PipelineOpportunity = {
  id: AUDIT,
  name: 'Audit SI 2027',
  organization: { id: SAFRAN, name: 'Safran SA' },
  interlocutor: { id: NICOLAS, name: { firstName: 'Nicolas', lastName: 'Bonnet' } },
  dailyRate: 65000,
  estimatedAmount: 3900000,
  daysInStage: 4,
  daysAsleep: null,
  _links: {
    self: { href: `/api/opportunities/${AUDIT}`, method: 'GET' },
    move: { href: `/api/opportunities/${AUDIT}/stage`, method: 'PATCH' },
    win: { href: `/api/opportunities/${AUDIT}/won`, method: 'POST' },
    lose: { href: `/api/opportunities/${AUDIT}/lost`, method: 'POST' },
  },
}

const empty = (stage: PipelineStage['stage']): PipelineStage => ({
  stage,
  count: 0,
  estimatedAmount: 0,
  opportunities: [],
  _links: {},
})

/** The pipeline with these stages, the others empty. */
function pipelineWith(...stages: PipelineStage[]): Pipeline {
  return {
    stages: (['discovery', 'qualification', 'proposal', 'clientInterviews', 'negotiation'] as const).map(
      (stage) => stages.find((shown) => shown.stage === stage) ?? empty(stage),
    ),
    _links: { self: { href: '/api/pipeline', method: 'GET' } },
  }
}

const auditInQualification = pipelineWith({
  stage: 'qualification',
  count: 1,
  estimatedAmount: 3900000,
  opportunities: [audit],
  _links: {},
})

/** « Audit SI 2027 » as its own resource gives it: its timeline, its engagement and what can be done with it. */
const auditItself: Opportunity = {
  id: AUDIT,
  name: 'Audit SI 2027',
  organization: { id: SAFRAN, name: 'Safran SA' },
  endClient: null,
  interlocutor: { id: NICOLAS, name: { firstName: 'Nicolas', lastName: 'Bonnet' } },
  stage: 'qualification',
  dailyRate: 65000,
  startsOn: '2027-01-04',
  days: 60,
  estimatedAmount: 3900000,
  notes: null,
  timeline: [
    { stage: 'discovery', enteredAt: '2026-11-10T09:00:00+00:00' },
    { stage: 'qualification', enteredAt: '2026-11-14T15:30:00+00:00' },
  ],
  outcome: null,
  lossReason: null,
  lossComment: null,
  closedAt: null,
  openedFrom: null,
  exchanges: [],
  createdAt: '2026-11-10T09:00:00+00:00',
  modifiedAt: '2026-11-14T15:30:00+00:00',
  _links: {
    self: { href: `/api/opportunities/${AUDIT}`, method: 'GET' },
    organization: { href: `/api/organizations/${SAFRAN}`, method: 'GET' },
    revise: { href: `/api/opportunities/${AUDIT}`, method: 'PATCH' },
  },
}

/** « Audit SI 2027 », which its resource lets me erase. */
const erasableAudit: Opportunity = {
  ...auditItself,
  _links: { ...auditItself._links, erase: { href: `/api/opportunities/${AUDIT}`, method: 'DELETE' } },
}

type Call = { method: string; url: URL; body: unknown }

/** The commands the SPA sent: what it did not only read. */
const commandsIn = (calls: Call[]) =>
  calls
    .filter(({ method }) => method !== 'GET')
    .map(({ method, url, body }) => ({ method, path: url.pathname, body }))

/** Waits until a gesture's request, if any, reached the API: it awaits the access token first. */
const theRequestsSent = () => act(() => new Promise((resolve) => setTimeout(resolve, 50)))

/**
 * Whether the element lets the card dragged be dropped on it: its `dragover` handler cancels the event. jsdom fires
 * `drop` whatever `dragover` did, so only `dragover`'s answer tells.
 */
const theDropIsAllowedOn = (target: HTMLElement) => !fireEvent.dragOver(target)

/** Drags a card with the pointer, and drops it on a column or a zone. */
function dragTo(card: HTMLElement, target: HTMLElement) {
  fireEvent.dragStart(card)
  fireEvent.dragOver(target)
  fireEvent.drop(target)
  fireEvent.dragEnd(card)
}

type Answers = {
  /** What every command waits for before the API answers it. */
  commandsWaitFor?: Promise<void>
  /** The pipeline once a command is accepted. */
  afterACommand?: Pipeline
  /** The problem the API answers every command with. */
  refusal?: { status: number; problem: Record<string, unknown> }
  /** The pipeline read after an opportunity, by the opportunity's id. */
  after?: Record<string, Pipeline>
  /** « Audit SI 2027 » as its own resource gives it. */
  opportunity?: Opportunity
}

/** The API answers the pipeline given, and records each request. */
function theApiAnswers(
  before: Pipeline = auditInQualification,
  { commandsWaitFor, afterACommand, refusal, after = {}, opportunity = auditItself }: Answers = {},
) {
  const calls: Call[] = []
  let pipeline = before
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const url = new URL(request.url)
    const body = request.method === 'GET' ? null : await request.text()
    calls.push({ method: request.method, url, body: body ? JSON.parse(body) : null })
    if (request.method !== 'GET') {
      await commandsWaitFor
      if (refusal) {
        return Response.json(refusal.problem, {
          status: refusal.status,
          headers: { 'Content-Type': 'application/problem+json' },
        })
      }
      pipeline = afterACommand ?? pipeline
      return Response.json({ id: AUDIT })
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
      '/api/pipeline': after[url.searchParams.get('after') ?? ''] ?? pipeline,
      [`/api/opportunities/${AUDIT}`]: opportunity,
    }
    return Response.json(answers[url.pathname] ?? { items: [], _links: {} })
  })
  return calls
}

describe('my pipeline', () => {
  afterEach(() => {
    act(() => toast.dismiss())
    theApi.mockReset()
  })

  it('opens from the sidebar, after the organizations, while my account links it', async () => {
    theApiAnswers()
    await renderTheSpaAt('/calendar')

    const navigation = await screen.findByRole('navigation', { name: 'Navigation principale' })
    expect(
      within(navigation)
        .getAllByRole('link')
        .map((link) => link.textContent),
    ).toEqual(['Organisations', 'Pipeline', 'Historique', 'Contacts'])
    await userEvent.click(within(navigation).getByRole('link', { name: 'Pipeline' }))

    expect(await screen.findByRole('heading', { level: 1, name: 'Pipeline' })).toBeInTheDocument()
  })

  it('leads to the history of the closed opportunities', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline')

    const header = (await screen.findByRole('heading', { level: 1, name: 'Pipeline' })).closest(
      'header',
    ) as HTMLElement
    expect(header).toHaveTextContent('Glissez une carte pour faire avancer l’opportunité, ou pour la clore.')
    await userEvent.click(within(header).getByRole('link', { name: 'Historique' }))

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Historique des opportunités' }),
    ).toBeInTheDocument()
  })

  it('shows a column per stage with its count and its estimated amount, then the zones that win and lose', async () => {
    theApiAnswers(
      pipelineWith(
        { stage: 'discovery', count: 2, estimatedAmount: 8900000, opportunities: [], _links: {} },
        { stage: 'qualification', count: 1, estimatedAmount: 3900000, opportunities: [audit], _links: {} },
      ),
    )
    await renderTheSpaAt('/pipeline')

    const columns = await screen.findAllByRole('region', { name: /^Étape/ })
    expect(columns.map((column) => column.getAttribute('aria-label'))).toEqual([
      'Étape Découverte',
      'Étape Qualification',
      'Étape Proposition',
      'Étape Entretiens client',
      'Étape Négociation',
    ])
    expect(within(columns[0] as HTMLElement).getByRole('heading')).toHaveTextContent('Découverte289 000 €')
    expect(within(columns[2] as HTMLElement).getByRole('heading')).toHaveTextContent('Proposition00 €')
    expect(screen.getByRole('region', { name: 'Gagnée' })).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'Perdue' })).toBeInTheDocument()
  })

  it('shows on each card its name, its organization, its interlocutor, its daily rate and its days in the stage', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    expect(within(qualification).getByRole('listitem')).toHaveTextContent(
      'Audit SI 2027Safran SANicolas Bonnet650 €/jDepuis 4 jours',
    )
  })

  it('says on a card how long its opportunity sleeps', async () => {
    theApiAnswers(
      pipelineWith({
        stage: 'proposal',
        count: 1,
        estimatedAmount: 0,
        opportunities: [{ ...audit, daysInStage: 21, daysAsleep: 21 }],
        _links: {},
      }),
    )
    await renderTheSpaAt('/pipeline')

    const proposal = await screen.findByRole('region', { name: 'Étape Proposition' })
    expect(within(proposal).getByRole('listitem')).toHaveTextContent(/Depuis 21 joursDort depuis 21 jours$/)
  })

  it('moves a card dragged to another stage by one command, and keeps it there once the pipeline is read again', async () => {
    const calls = theApiAnswers(auditInQualification, {
      afterACommand: pipelineWith({
        stage: 'proposal',
        count: 1,
        estimatedAmount: 3900000,
        opportunities: [{ ...audit, daysInStage: 0 }],
        _links: {},
      }),
    })
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    const proposal = screen.getByRole('region', { name: 'Étape Proposition' })
    dragTo(within(qualification).getByRole('button', { name: /^Audit SI 2027/ }), proposal)

    expect(await within(proposal).findByText('Entrée aujourd’hui')).toBeInTheDocument()
    expect(within(qualification).queryByRole('listitem')).not.toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([
      { method: 'PATCH', path: `/api/opportunities/${AUDIT}/stage`, body: { stage: 'proposal' } },
    ])
  })

  it('shows a dragged card in the stage it enters while the API moves it', async () => {
    const theAnswer = Promise.withResolvers<void>()
    theApiAnswers(auditInQualification, { commandsWaitFor: theAnswer.promise })
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    const proposal = screen.getByRole('region', { name: 'Étape Proposition' })
    dragTo(within(qualification).getByRole('button', { name: /^Audit SI 2027/ }), proposal)

    expect(within(proposal).getByRole('button', { name: /^Audit SI 2027/ })).toBeInTheDocument()
    expect(within(qualification).queryByRole('listitem')).not.toBeInTheDocument()
    await act(async () => theAnswer.resolve())
  })

  it('sends nothing for a card dropped back on its own stage', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(within(qualification).getByRole('button', { name: /^Audit SI 2027/ }), qualification)
    await theRequestsSent()

    expect(within(qualification).getByRole('listitem')).toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([])
  })

  it('puts the card back in its stage and says why when the API refuses the move', async () => {
    theApiAnswers(auditInQualification, {
      refusal: {
        status: 409,
        problem: { type: 'about:blank', title: 'Conflict', status: 409, reason: 'closedOpportunity' },
      },
    })
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    const proposal = screen.getByRole('region', { name: 'Étape Proposition' })
    dragTo(within(qualification).getByRole('button', { name: /^Audit SI 2027/ }), proposal)

    expect(
      await screen.findByText(
        'Cette opportunité est close : elle ne change plus d’étape et ne se rouvre pas.',
      ),
    ).toBeInTheDocument()
    expect(within(qualification).getByRole('button', { name: /^Audit SI 2027/ })).toBeInTheDocument()
    expect(within(proposal).queryByRole('listitem')).not.toBeInTheDocument()
  })

  it('moves a chosen card to the next stage with the right arrow, as a drag would', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    within(qualification)
      .getByRole('button', { name: /^Audit SI 2027/ })
      .focus()
    await userEvent.keyboard('{ArrowRight}')
    await theRequestsSent()

    expect(commandsIn(calls)).toEqual([
      { method: 'PATCH', path: `/api/opportunities/${AUDIT}/stage`, body: { stage: 'proposal' } },
    ])
  })

  it('moves a chosen card to the previous stage with the left arrow', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    within(qualification)
      .getByRole('button', { name: /^Audit SI 2027/ })
      .focus()
    await userEvent.keyboard('{ArrowLeft}')
    await theRequestsSent()

    expect(commandsIn(calls)).toEqual([
      { method: 'PATCH', path: `/api/opportunities/${AUDIT}/stage`, body: { stage: 'discovery' } },
    ])
  })

  it('leaves a card of the last stage where it is with the right arrow', async () => {
    const calls = theApiAnswers(
      pipelineWith({
        stage: 'negotiation',
        count: 1,
        estimatedAmount: 0,
        opportunities: [audit],
        _links: {},
      }),
    )
    await renderTheSpaAt('/pipeline')

    ;(await screen.findByRole('button', { name: /^Audit SI 2027/ })).focus()
    await userEvent.keyboard('{ArrowRight}')
    await theRequestsSent()

    expect(commandsIn(calls)).toEqual([])
  })

  it('leaves a card of the first stage where it is with the left arrow', async () => {
    const calls = theApiAnswers(
      pipelineWith({ stage: 'discovery', count: 1, estimatedAmount: 0, opportunities: [audit], _links: {} }),
    )
    await renderTheSpaAt('/pipeline')

    ;(await screen.findByRole('button', { name: /^Audit SI 2027/ })).focus()
    await userEvent.keyboard('{ArrowLeft}')
    await theRequestsSent()

    expect(commandsIn(calls)).toEqual([])
  })

  it('leaves a card where it is when its opportunity cannot move', async () => {
    const calls = theApiAnswers(
      pipelineWith({
        stage: 'qualification',
        count: 1,
        estimatedAmount: 0,
        opportunities: [{ ...audit, _links: { self: audit._links.self } }],
        _links: {},
      }),
    )
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    within(qualification)
      .getByRole('button', { name: /^Audit SI 2027/ })
      .focus()
    await userEvent.keyboard('{ArrowRight}')
    await theRequestsSent()

    expect(within(qualification).getByRole('button', { name: /^Audit SI 2027/ })).toBeInTheDocument()
    expect(
      screen.queryByText('Impossible de joindre le serveur. Vérifiez votre connexion.'),
    ).not.toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([])
  })

  it.each([
    ['Étape Proposition', 'move'],
    ['Gagnée', 'win'],
    ['Perdue', 'lose'],
  ] as const)('lets a card be dropped on « %s » while its opportunity links « %s »', async (target, link) => {
    theApiAnswers(
      pipelineWith({
        stage: 'qualification',
        count: 1,
        estimatedAmount: 0,
        opportunities: [{ ...audit, _links: { self: audit._links.self, [link]: audit._links[link] } }],
        _links: {},
      }),
    )
    await renderTheSpaAt('/pipeline')

    fireEvent.dragStart(await screen.findByRole('button', { name: /^Audit SI 2027/ }))

    expect(theDropIsAllowedOn(screen.getByRole('region', { name: target }))).toBe(true)
  })

  it.each([
    ['Étape Proposition', 'move'],
    ['Gagnée', 'win'],
    ['Perdue', 'lose'],
  ] as const)(
    'refuses a card on « %s » while its opportunity does not link « %s »',
    async (target, _link) => {
      theApiAnswers(
        pipelineWith({
          stage: 'qualification',
          count: 1,
          estimatedAmount: 0,
          opportunities: [{ ...audit, _links: { self: audit._links.self } }],
          _links: {},
        }),
      )
      await renderTheSpaAt('/pipeline')

      fireEvent.dragStart(await screen.findByRole('button', { name: /^Audit SI 2027/ }))

      expect(theDropIsAllowedOn(screen.getByRole('region', { name: target }))).toBe(false)
    },
  )

  it('wins an opportunity whose card is dropped on « Gagnée », and takes the card off the board', async () => {
    const calls = theApiAnswers(auditInQualification, { afterACommand: pipelineWith() })
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(
      within(qualification).getByRole('button', { name: /^Audit SI 2027/ }),
      screen.getByRole('region', { name: 'Gagnée' }),
    )

    expect(await screen.findByText('Audit SI 2027 est gagnée.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /^Audit SI 2027/ })).not.toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([
      { method: 'POST', path: `/api/opportunities/${AUDIT}/won`, body: null },
    ])
  })

  it('takes the card off the board while the API wins its opportunity', async () => {
    const theAnswer = Promise.withResolvers<void>()
    theApiAnswers(auditInQualification, { commandsWaitFor: theAnswer.promise, afterACommand: pipelineWith() })
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(
      within(qualification).getByRole('button', { name: /^Audit SI 2027/ }),
      screen.getByRole('region', { name: 'Gagnée' }),
    )

    expect(within(qualification).queryByRole('listitem')).not.toBeInTheDocument()
    await act(async () => theAnswer.resolve())
  })

  it('asks why an opportunity dropped on « Perdue » is lost, then loses it for the reason chosen', async () => {
    const calls = theApiAnswers(auditInQualification, { afterACommand: pipelineWith() })
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(
      within(qualification).getByRole('button', { name: /^Audit SI 2027/ }),
      screen.getByRole('region', { name: 'Perdue' }),
    )
    const dialog = await screen.findByRole('dialog', { name: /^Pourquoi cette opportunité est-elle perdue/ })
    expect(
      within(dialog)
        .getAllByRole('radio')
        .map((radio) => radio.parentElement?.textContent),
    ).toEqual(['Prix', 'Timing', 'Profil retenu ailleurs', 'Projet abandonné', 'Autre'])
    expect(within(dialog).getByLabelText(/^Commentaire\s?\(facultatif\)$/)).toHaveValue('')
    await userEvent.click(within(dialog).getByRole('radio', { name: 'Timing' }))
    await userEvent.click(within(dialog).getByRole('button', { name: 'Perdre l’opportunité' }))

    expect(await screen.findByText('Audit SI 2027 est perdue.')).toBeInTheDocument()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /^Audit SI 2027/ })).not.toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([
      { method: 'POST', path: `/api/opportunities/${AUDIT}/lost`, body: { reason: 'timing', comment: null } },
    ])
  })

  it('closes the dialog and keeps the card off the board while the API loses its opportunity', async () => {
    const theAnswer = Promise.withResolvers<void>()
    theApiAnswers(auditInQualification, { commandsWaitFor: theAnswer.promise, afterACommand: pipelineWith() })
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(
      within(qualification).getByRole('button', { name: /^Audit SI 2027/ }),
      screen.getByRole('region', { name: 'Perdue' }),
    )
    const dialog = await screen.findByRole('dialog')
    await userEvent.click(within(dialog).getByRole('radio', { name: 'Timing' }))
    await userEvent.click(within(dialog).getByRole('button', { name: 'Perdre l’opportunité' }))

    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(within(qualification).queryByRole('listitem')).not.toBeInTheDocument()
    await act(async () => theAnswer.resolve())
  })

  it('sends the comment written on a loss', async () => {
    const calls = theApiAnswers(auditInQualification, { afterACommand: pipelineWith() })
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(
      within(qualification).getByRole('button', { name: /^Audit SI 2027/ }),
      screen.getByRole('region', { name: 'Perdue' }),
    )
    const dialog = await screen.findByRole('dialog')
    await userEvent.click(within(dialog).getByRole('radio', { name: 'Prix' }))
    await userEvent.type(within(dialog).getByLabelText(/^Commentaire\s?\(facultatif\)$/), '  100 € de trop ')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Perdre l’opportunité' }))
    await screen.findByText('Audit SI 2027 est perdue.')

    expect(commandsIn(calls)).toEqual([
      {
        method: 'POST',
        path: `/api/opportunities/${AUDIT}/lost`,
        body: { reason: 'price', comment: '100 € de trop' },
      },
    ])
  })

  it('asks for a reason before it loses an opportunity', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(
      within(qualification).getByRole('button', { name: /^Audit SI 2027/ }),
      screen.getByRole('region', { name: 'Perdue' }),
    )
    const dialog = await screen.findByRole('dialog')
    await userEvent.click(within(dialog).getByRole('button', { name: 'Perdre l’opportunité' }))

    expect(await within(dialog).findByText('Dites pourquoi l’opportunité est perdue.')).toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([])
  })

  it('refuses a loss comment longer than 500 characters', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(
      within(qualification).getByRole('button', { name: /^Audit SI 2027/ }),
      screen.getByRole('region', { name: 'Perdue' }),
    )
    const dialog = await screen.findByRole('dialog')
    await userEvent.click(within(dialog).getByRole('radio', { name: 'Timing' }))
    await userEvent.click(within(dialog).getByLabelText(/^Commentaire\s?\(facultatif\)$/))
    await userEvent.paste('x'.repeat(501))
    await userEvent.click(within(dialog).getByRole('button', { name: 'Perdre l’opportunité' }))

    expect(await within(dialog).findByText('500 caractères maximum.')).toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([])
  })

  it('sends nothing and puts the card back in its stage when the loss is cancelled', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    const qualification = await screen.findByRole('region', { name: 'Étape Qualification' })
    dragTo(
      within(qualification).getByRole('button', { name: /^Audit SI 2027/ }),
      screen.getByRole('region', { name: 'Perdue' }),
    )
    const dialog = await screen.findByRole('dialog')
    expect(within(qualification).queryByRole('listitem')).not.toBeInTheDocument()
    await userEvent.click(within(dialog).getByRole('button', { name: 'Annuler' }))

    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    expect(within(qualification).getByRole('button', { name: /^Audit SI 2027/ })).toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([])
  })

  it('offers to show the rest of a stage that holds more than its first twenty, and shows it after them', async () => {
    const numbered = (number: number): PipelineOpportunity => ({
      ...audit,
      id: `0190a1c0-0000-7000-8000-${String(number).padStart(12, '0')}`,
      name: `Mission ${number}`,
    })
    const firsts = Array.from({ length: 20 }, (_, rank) => numbered(25 - rank))
    const lastShown = numbered(6).id
    const calls = theApiAnswers(
      pipelineWith({
        stage: 'discovery',
        count: 25,
        estimatedAmount: 0,
        opportunities: firsts,
        _links: { next: { href: `/api/pipeline?after=${lastShown}&timeZone=UTC`, method: 'GET' } },
      }),
      {
        after: {
          [lastShown]: pipelineWith({
            stage: 'discovery',
            count: 25,
            estimatedAmount: 0,
            opportunities: [5, 4, 3, 2, 1].map(numbered),
            _links: {},
          }),
        },
      },
    )
    await renderTheSpaAt('/pipeline')

    const discovery = await screen.findByRole('region', { name: 'Étape Découverte' })
    expect(within(discovery).getAllByRole('listitem')).toHaveLength(20)
    await userEvent.click(within(discovery).getByRole('button', { name: 'Afficher la suite' }))

    await waitFor(() => expect(within(discovery).getAllByRole('listitem')).toHaveLength(25))
    expect(
      within(discovery)
        .getAllByRole('listitem')
        .slice(18)
        .map((card) => within(card).getByRole('button').firstChild?.textContent),
    ).toEqual(['Mission 7', 'Mission 6', 'Mission 5', 'Mission 4', 'Mission 3', 'Mission 2', 'Mission 1'])
    expect(within(discovery).queryByRole('button', { name: 'Afficher la suite' })).not.toBeInTheDocument()
    expect(
      calls
        .filter(({ url }) => url.searchParams.has('after'))
        .map(({ url }) => url.searchParams.get('after')),
    ).toEqual([lastShown])
  })

  it('opens a card on its opportunity, with its engagement and its timeline', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))

    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    expect(within(sheet).getByText('Organisation').nextElementSibling).toHaveTextContent('Safran SA')
    expect(within(sheet).getByText('Interlocuteur').nextElementSibling).toHaveTextContent('Nicolas Bonnet')
    expect(within(sheet).getByText('Client final').nextElementSibling).toHaveTextContent('Aucun')
    expect(within(sheet).getByText('TJM').nextElementSibling).toHaveTextContent('650 €')
    expect(within(sheet).getByText('Démarrage').nextElementSibling).toHaveTextContent('lun. 4 janv. 2027')
    expect(within(sheet).getByText('Durée').nextElementSibling).toHaveTextContent('60 jours')
    expect(within(sheet).getByText('Montant estimé').nextElementSibling).toHaveTextContent('39 000 €')
    expect(
      within(within(sheet).getByRole('list', { name: 'Frise' }))
        .getAllByRole('listitem')
        .map((entry) => entry.textContent),
    ).toEqual(['DécouverteEntrée le mar. 10 nov. · 9h00', 'QualificationEntrée le sam. 14 nov. · 15h30'])
  })

  it("shows the notes of a card's opportunity", async () => {
    theApiAnswers(auditInQualification, {
      opportunity: { ...auditItself, notes: "Chez ACME, appel d'offres en mars" },
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))

    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    expect(within(sheet).getByRole('region', { name: 'Notes' })).toHaveTextContent(
      "Chez ACME, appel d'offres en mars",
    )
  })

  it('keeps the lines of the notes as the member wrote them', async () => {
    theApiAnswers(auditInQualification, {
      opportunity: { ...auditItself, notes: 'Appel d’offres en mars\nDécision en avril' },
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))

    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    expect(within(sheet).getByText(/^Appel d’offres en mars/)).toHaveClass('whitespace-pre-line')
  })

  it("shows no notes while a card's opportunity has none", async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))

    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    expect(within(sheet).queryByRole('region', { name: 'Notes' })).not.toBeInTheDocument()
  })

  it('corrects the opportunity of a card, and keeps what the form does not change', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.clear(within(sheet).getByLabelText('Nom'))
    await userEvent.type(within(sheet).getByLabelText('Nom'), 'Audit SI 2027 bis')
    await userEvent.clear(within(sheet).getByLabelText(/^TJM/))
    await userEvent.type(within(sheet).getByLabelText(/^TJM/), '700')
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))

    expect(await screen.findByText('Opportunité corrigée.')).toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([
      {
        method: 'PATCH',
        path: `/api/opportunities/${AUDIT}`,
        body: {
          name: 'Audit SI 2027 bis',
          endClientId: null,
          interlocutorId: NICOLAS,
          dailyRate: 70000,
          startsOn: '2027-01-04',
          days: 60,
          notes: null,
        },
      },
    ])
  })

  it('sends the engagement back as it is when the form is saved unchanged', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))
    await screen.findByText('Opportunité corrigée.')

    expect(commandsIn(calls)).toEqual([
      {
        method: 'PATCH',
        path: `/api/opportunities/${AUDIT}`,
        body: {
          name: 'Audit SI 2027',
          endClientId: null,
          interlocutorId: NICOLAS,
          dailyRate: 65000,
          startsOn: '2027-01-04',
          days: 60,
          notes: null,
        },
      },
    ])
  })

  it('fills the form with the notes, and sends them back as they are', async () => {
    const calls = theApiAnswers(auditInQualification, {
      opportunity: { ...auditItself, notes: "Chez ACME, appel d'offres en mars" },
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))
    await screen.findByText('Opportunité corrigée.')

    expect(commandsIn(calls)).toEqual([
      {
        method: 'PATCH',
        path: `/api/opportunities/${AUDIT}`,
        body: {
          name: 'Audit SI 2027',
          endClientId: null,
          interlocutorId: NICOLAS,
          dailyRate: 65000,
          startsOn: '2027-01-04',
          days: 60,
          notes: "Chez ACME, appel d'offres en mars",
        },
      },
    ])
  })

  it("writes the notes of a card's opportunity", async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.type(within(sheet).getByLabelText(/^Notes/), "Chez ACME, appel d'offres en mars")
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))
    await screen.findByText('Opportunité corrigée.')

    expect(commandsIn(calls)).toEqual([
      {
        method: 'PATCH',
        path: `/api/opportunities/${AUDIT}`,
        body: {
          name: 'Audit SI 2027',
          endClientId: null,
          interlocutorId: NICOLAS,
          dailyRate: 65000,
          startsOn: '2027-01-04',
          days: 60,
          notes: "Chez ACME, appel d'offres en mars",
        },
      },
    ])
  })

  it('takes off the notes left blank', async () => {
    const calls = theApiAnswers(auditInQualification, {
      opportunity: { ...auditItself, notes: "Chez ACME, appel d'offres en mars" },
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.clear(within(sheet).getByLabelText(/^Notes/))
    await userEvent.type(within(sheet).getByLabelText(/^Notes/), '   ')
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))
    await screen.findByText('Opportunité corrigée.')

    expect(commandsIn(calls)).toEqual([
      {
        method: 'PATCH',
        path: `/api/opportunities/${AUDIT}`,
        body: {
          name: 'Audit SI 2027',
          endClientId: null,
          interlocutorId: NICOLAS,
          dailyRate: 65000,
          startsOn: '2027-01-04',
          days: 60,
          notes: null,
        },
      },
    ])
  })

  it('takes off the daily rate left blank', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.clear(within(sheet).getByLabelText(/^TJM/))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))
    await screen.findByText('Opportunité corrigée.')

    expect(commandsIn(calls)).toEqual([
      {
        method: 'PATCH',
        path: `/api/opportunities/${AUDIT}`,
        body: {
          name: 'Audit SI 2027',
          endClientId: null,
          interlocutorId: NICOLAS,
          dailyRate: null,
          startsOn: '2027-01-04',
          days: 60,
          notes: null,
        },
      },
    ])
  })

  it('takes off the duration left blank', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.clear(within(sheet).getByLabelText(/^Durée/))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))
    await screen.findByText('Opportunité corrigée.')

    expect(commandsIn(calls)).toEqual([
      {
        method: 'PATCH',
        path: `/api/opportunities/${AUDIT}`,
        body: {
          name: 'Audit SI 2027',
          endClientId: null,
          interlocutorId: NICOLAS,
          dailyRate: 65000,
          startsOn: '2027-01-04',
          days: null,
          notes: null,
        },
      },
    ])
  })

  it('refuses a daily rate under one cent', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.clear(within(sheet).getByLabelText(/^TJM/))
    await userEvent.type(within(sheet).getByLabelText(/^TJM/), '0.001')
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))

    expect(await within(sheet).findByText('Un TJM est d’au moins 1 centime.')).toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([])
  })

  it('refuses notes of more than 5,000 characters', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.click(within(sheet).getByLabelText(/^Notes/))
    await userEvent.paste('a'.repeat(5001))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))

    expect(await within(sheet).findByText('5000 caractères maximum.')).toBeInTheDocument()
    expect(within(sheet).getByLabelText(/^Notes/)).toHaveAttribute('aria-invalid', 'true')
    expect(commandsIn(calls)).toEqual([])
  })

  it('sends notes of 5,000 characters', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.click(within(sheet).getByLabelText(/^Notes/))
    await userEvent.paste('a'.repeat(5000))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))
    await screen.findByText('Opportunité corrigée.')

    expect(commandsIn(calls)).toEqual([
      expect.objectContaining({ body: expect.objectContaining({ notes: 'a'.repeat(5000) }) }),
    ])
  })

  it('refuses a duration that is not a whole number of days', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.clear(within(sheet).getByLabelText(/^Durée/))
    await userEvent.type(within(sheet).getByLabelText(/^Durée/), '1.5')
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))

    expect(await within(sheet).findByText('Une durée est d’au moins 1 jour.')).toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([])
  })

  it('says why the API refuses a correction, by the field it names', async () => {
    theApiAnswers(auditInQualification, {
      refusal: {
        status: 422,
        problem: {
          type: 'about:blank',
          title: 'Unprocessable Content',
          status: 422,
          violations: [
            {
              propertyPath: 'name',
              title: 'This value should not be blank.',
              reason: 'opportunityWithoutName',
            },
          ],
        },
      },
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))

    expect(await within(sheet).findByText('Une opportunité a un nom.')).toBeInTheDocument()
    expect(within(sheet).getByLabelText('Nom')).toHaveAttribute('aria-invalid', 'true')
  })

  it('shows on the notes why the API refuses them', async () => {
    theApiAnswers(auditInQualification, {
      refusal: {
        status: 422,
        problem: {
          type: 'about:blank',
          title: 'Unprocessable Content',
          status: 422,
          violations: [
            {
              propertyPath: 'notes',
              title: 'This value is too long. It should have 5000 characters or less.',
            },
          ],
        },
      },
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))

    expect(
      await within(sheet).findByText('This value is too long. It should have 5000 characters or less.'),
    ).toBeInTheDocument()
    expect(within(sheet).getByLabelText(/^Notes/)).toHaveAttribute('aria-invalid', 'true')
    expect(within(sheet).queryByRole('alert')).not.toBeInTheDocument()
  })

  it('says why the API refuses a correction that names no field', async () => {
    theApiAnswers(auditInQualification, {
      refusal: {
        status: 409,
        problem: { type: 'about:blank', title: 'Conflict', status: 409, reason: 'closedOpportunity' },
      },
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Corriger' }))
    await userEvent.click(within(sheet).getByRole('button', { name: 'Enregistrer' }))

    expect(await within(sheet).findByRole('alert')).toHaveTextContent(
      'Cette opportunité est close : elle ne change plus d’étape et ne se rouvre pas.',
    )
  })

  it('offers no correction while the opportunity does not link one', async () => {
    const { revise: _, ...links } = auditItself._links
    theApiAnswers(auditInQualification, { opportunity: { ...auditItself, _links: links } })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })

    expect(within(sheet).getByText('Montant estimé')).toBeInTheDocument()
    expect(within(sheet).queryByRole('button', { name: 'Corriger' })).not.toBeInTheDocument()
  })

  it('erases the opportunity of a card once confirmed, and takes the card off the board', async () => {
    const calls = theApiAnswers(auditInQualification, {
      opportunity: erasableAudit,
      afterACommand: pipelineWith(),
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Supprimer' }))
    const confirmation = await screen.findByRole('dialog', {
      name: 'Supprimer «\u00a0Audit SI 2027\u00a0»\u202f?',
    })
    await userEvent.click(within(confirmation).getByRole('button', { name: 'Supprimer l’opportunité' }))

    expect(await screen.findByText('Opportunité supprimée.')).toBeInTheDocument()
    expect(commandsIn(calls)).toEqual([{ method: 'DELETE', path: `/api/opportunities/${AUDIT}`, body: null }])
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(screen.queryByRole('button', { name: /^Audit SI 2027/ })).not.toBeInTheDocument()
  })

  it('says why the API refuses an erasure, and keeps the sheet open without an unhandled rejection', async () => {
    theApiAnswers(auditInQualification, {
      opportunity: erasableAudit,
      refusal: {
        status: 404,
        problem: { type: 'about:blank', title: 'Not Found', status: 404, reason: 'unknownOpportunity' },
      },
    })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Supprimer' }))
    const confirmation = await screen.findByRole('dialog', { name: 'Supprimer « Audit SI 2027 » ?' })
    await userEvent.click(within(confirmation).getByRole('button', { name: 'Supprimer l’opportunité' }))

    expect(await screen.findByText('Opportunité introuvable.')).toBeInTheDocument()
    await theRequestsSent()
    expect(screen.queryByRole('dialog', { name: 'Supprimer « Audit SI 2027 » ?' })).not.toBeInTheDocument()
    expect(screen.getByRole('dialog', { name: 'Audit SI 2027' })).toBeInTheDocument()
  })

  it('sends nothing when the erasure is cancelled', async () => {
    const calls = theApiAnswers(auditInQualification, { opportunity: erasableAudit })
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })
    await userEvent.click(within(sheet).getByRole('button', { name: 'Supprimer' }))
    const confirmation = await screen.findByRole('dialog', {
      name: 'Supprimer «\u00a0Audit SI 2027\u00a0»\u202f?',
    })
    await userEvent.click(within(confirmation).getByRole('button', { name: 'Annuler' }))
    await theRequestsSent()

    expect(commandsIn(calls)).toEqual([])
    expect(screen.getByRole('dialog', { name: 'Audit SI 2027' })).toBeInTheDocument()
  })

  it('offers no erasure while the opportunity does not link one', async () => {
    theApiAnswers()
    await renderTheSpaAt('/pipeline')

    await userEvent.click(await screen.findByRole('button', { name: /^Audit SI 2027/ }))
    const sheet = await screen.findByRole('dialog', { name: 'Audit SI 2027' })

    expect(within(sheet).getByText('Montant estimé')).toBeInTheDocument()
    expect(within(sheet).queryByRole('button', { name: 'Supprimer' })).not.toBeInTheDocument()
  })

  it('explains how to open an opportunity while none is open', async () => {
    theApiAnswers(pipelineWith())
    await renderTheSpaAt('/pipeline')

    expect(await screen.findByRole('heading', { name: 'Aucune opportunité ouverte' })).toBeInTheDocument()
    expect(
      screen.getByText(
        'Ouvrez une opportunité depuis la fiche d’une organisation ou d’un contact, ou depuis un échange : elle apparaît ici, à l’étape Découverte.',
      ),
    ).toBeInTheDocument()
    expect(screen.queryByRole('region', { name: /^Étape/ })).not.toBeInTheDocument()
  })

  it('shows the board while a stage holds an opportunity beyond the ones it shows', async () => {
    theApiAnswers(
      pipelineWith({ stage: 'negotiation', count: 1, estimatedAmount: 0, opportunities: [], _links: {} }),
    )
    await renderTheSpaAt('/pipeline')

    expect(await screen.findByRole('region', { name: 'Étape Négociation' })).toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: 'Aucune opportunité ouverte' })).not.toBeInTheDocument()
  })

  it('says that an organization is no longer followed, and leaves out what an opportunity does not say', async () => {
    const bare = {
      ...audit,
      organization: { id: SAFRAN, name: null },
      interlocutor: null,
      dailyRate: null,
      daysInStage: 0,
    }
    theApiAnswers(
      pipelineWith({ stage: 'discovery', count: 1, estimatedAmount: 0, opportunities: [bare], _links: {} }),
    )
    await renderTheSpaAt('/pipeline')

    const discovery = await screen.findByRole('region', { name: 'Étape Découverte' })
    expect(within(discovery).getByRole('listitem')).toHaveTextContent(
      /^Audit SI 2027Entreprise qui n’est plus suivieEntrée aujourd’hui$/,
    )
  })
})
