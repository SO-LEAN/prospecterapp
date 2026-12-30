import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import type { Campaign, CampaignList, CampaignMessage, TargetedContact } from '@/features/campaigns/queries'
import type { SuggestedTags } from '@/features/tags/queries'
import { NO_OPPORTUNITY_FIGURES } from '@/test/no-opportunity-figures'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The team's campaigns, on the SPA's routes (ADR 0144): the list, and a draft that is prepared, revised and discarded. */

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

const CAMPAIGN = '0190a1c0-0000-7000-8000-00000000ca00'
const ADA = '0190a1c0-0000-7000-8000-000000000001'
const GRACE = '0190a1c0-0000-7000-8000-000000000002'

const meAllowedToRunCampaigns: Account = {
  name: { firstName: 'Grace', lastName: 'Hopper' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: { legalIdentity: { corporateName: 'Babbage & Co' } },
  twoFactorRequired: false,
  _links: {
    self: { href: '/api/me', method: 'GET' },
    campaigns: { href: '/api/campaigns', method: 'GET' },
    prepare: { href: '/api/campaigns', method: 'POST' },
  },
}

const relance: Campaign = {
  id: CAMPAIGN,
  name: 'Relance ESN',
  channel: 'email',
  tags: ['#IT_SERVICES_FIRM'],
  targetedTags: ['#IT_SERVICES_FIRM', '#EMAIL'],
  message: 'Bonjour {firstName}',
  subject: null,
  messageMode: 'asIs',
  status: 'draft',
  author: { name: { firstName: 'Alan', lastName: 'Turing' }, email: null },
  progress: { processed: 0, dismissed: 0 },
  targeted: 2,
  startedAt: null,
  stoppedAt: null,
  endedAt: null,
  dailyCap: null,
  processedToday: null,
  _links: {
    self: { href: `/api/campaigns/${CAMPAIGN}`, method: 'GET' },
    revise: { href: `/api/campaigns/${CAMPAIGN}`, method: 'PATCH' },
    discard: { href: `/api/campaigns/${CAMPAIGN}`, method: 'DELETE' },
    target: { href: '/api/tagged-contacts?tags=IT_SERVICES_FIRM,EMAIL', method: 'GET' },
  },
}

const started: Campaign = {
  ...relance,
  id: '0190a1c0-0000-7000-8000-00000000ca01',
  name: 'Appels PHP',
  status: 'started',
  startedAt: '2026-11-16T17:00:00+00:00',
  _links: { self: { href: '/api/campaigns/0190a1c0-0000-7000-8000-00000000ca01', method: 'GET' } },
}

const stopped: Campaign = {
  ...started,
  id: '0190a1c0-0000-7000-8000-00000000ca02',
  name: 'Salon 2026',
  status: 'stopped',
  stoppedAt: '2026-11-17T09:00:00+00:00',
  _links: { self: { href: '/api/campaigns/0190a1c0-0000-7000-8000-00000000ca02', method: 'GET' } },
}

const ended: Campaign = {
  ...started,
  id: '0190a1c0-0000-7000-8000-00000000ca03',
  name: 'Appels Java',
  status: 'ended',
  progress: { processed: 1, dismissed: 1 },
  targeted: 2,
  endedAt: '2026-11-17T10:00:00+00:00',
  _links: { self: { href: '/api/campaigns/0190a1c0-0000-7000-8000-00000000ca03', method: 'GET' } },
}

const list: CampaignList = {
  items: [relance],
  messageVariables: ['title', 'firstName', 'lastName', 'organization', 'jobTitle'],
  _links: {
    self: { href: '/api/campaigns', method: 'GET' },
    prepare: { href: '/api/campaigns', method: 'POST' },
  },
}

/** The list of a member whom the API no longer lets prepare a campaign. */
const withoutPreparing = { ...list, _links: { self: list._links.self } } as CampaignList

const aContact = (id: string, firstName: string): TargetedContact => ({
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id,
  name: { firstName, lastName: 'de ACME' },
  title: 'x',
  jobTitle: null,
  contactDetails: { email: `${firstName}@acme.test`, phoneNumber: null, language: null, links: [] },
  masked: false,
  organizations: [
    {
      id: '0190a1c0-0000-7000-8000-00000000ac00',
      name: 'ACME',
      _links: { self: { href: '/api/organizations/0190a1c0-0000-7000-8000-00000000ac00', method: 'GET' } },
    },
  ],
  tags: { own: ['#IT_SERVICES_FIRM'], inherited: [], automatic: ['#EMAIL'], toAttach: false },
  _links: { self: { href: `/api/contacts/${id}`, method: 'GET' } },
})

const messageFor = (firstName: string): CampaignMessage => ({ subject: null, text: `Bonjour ${firstName}` })

const suggested: SuggestedTags = {
  families: [
    { family: 'organizationType', tags: ['#IT_SERVICES_FIRM'] },
    { family: 'relationship', tags: [] },
    { family: 'technology', tags: [] },
  ],
  own: [],
  automatic: ['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN'],
  geographic: [],
  ofOrganizations: [],
}

const refusedForMyRole = {
  title: 'Forbidden',
  status: 403,
  detail: 'Your role does not allow this action.',
  reason: 'roleNotAllowed',
}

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

type Call = { method: string; pathname: string; search: string; body: unknown }

function theApiAnswers({
  me = meAllowedToRunCampaigns,
  refusal,
  campaigns = list,
  campaign = relance,
  campaignsDenied = false,
  targeted = [aContact(ADA, 'Ada'), aContact(GRACE, 'Grace')],
}: {
  me?: Account
  refusal?: unknown
  campaigns?: CampaignList
  campaign?: Campaign
  campaignsDenied?: boolean
  targeted?: TargetedContact[]
} = {}) {
  const calls: Call[] = []
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    const { pathname, search } = new URL(request.url)
    const body = request.method === 'GET' || request.method === 'DELETE' ? null : await request.text()
    calls.push({ method: request.method, pathname, search, body: body ? JSON.parse(body) : null })
    if (refusal && request.method === 'POST' && pathname === '/api/campaigns') {
      return Response.json(refusal, {
        status: (refusal as { status: number }).status,
        headers: { 'Content-Type': 'application/problem+json' },
      })
    }
    if (campaignsDenied && pathname === '/api/campaigns') {
      return Response.json(refusedForMyRole, {
        status: 403,
        headers: { 'Content-Type': 'application/problem+json' },
      })
    }
    if (request.method === 'DELETE') {
      return new Response(null, { status: 204 })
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
      '/api/me/day': {
        today: [],
        next: [],
        upcoming: 0,
        _links: { self: { href: '/api/me/day', method: 'GET' } },
      },
      '/api/me/exchanges-to-process': { items: [], toDos: [], contactsToAttach: [], _links: {} },
      '/api/tags': suggested,
      '/api/dashboard': anEmptyDashboard,
      '/api/campaigns': request.method === 'POST' ? relance : campaigns,
      [`/api/campaigns/${CAMPAIGN}`]: campaign,
      '/api/tagged-contacts': {
        items: targeted,
        found: targeted.length,
        _links: {},
      },
      [`/api/campaigns/${CAMPAIGN}/messages/${ADA}`]: messageFor('Ada'),
      [`/api/campaigns/${CAMPAIGN}/messages/${GRACE}`]: messageFor('Grace'),
    }
    return Response.json(answers[pathname] ?? { items: [], _links: {} })
  })
  return calls
}

describe('the campaigns of the team', () => {
  afterEach(() => theApi.mockReset())

  it('are reached from the main navigation only when my account links them', async () => {
    theApiAnswers()
    await renderTheSpaAt('/')
    const navigation = await screen.findByRole('navigation', { name: 'Navigation principale' })
    expect(await within(navigation).findByRole('link', { name: 'Campagnes' })).toBeInTheDocument()
  })

  it('show no badge beside their entry, though their list counts some still running', async () => {
    theApiAnswers({ campaigns: { ...list, items: [relance, started, stopped, ended] } })
    await renderTheSpaAt('/campaigns')

    await screen.findByRole('heading', { name: 'Campagnes', level: 1 })
    const navigation = screen.getByRole('navigation', { name: 'Navigation principale' })
    const entry = within(navigation).getByRole('link', { name: /^Campagnes/ })
    expect(entry).toHaveTextContent(/^Campagnes$/)
    expect(entry).toHaveAccessibleName('Campagnes')
  })

  it('are not offered without the link of my account', async () => {
    theApiAnswers({
      me: {
        ...meAllowedToRunCampaigns,
        _links: {
          self: meAllowedToRunCampaigns._links.self,
          contacts: { href: '/api/contacts', method: 'GET' },
        },
      },
    })
    await renderTheSpaAt('/')
    const navigation = await screen.findByRole('navigation', { name: 'Navigation principale' })
    await within(navigation).findByRole('link', { name: 'Contacts' })
    expect(within(navigation).queryByRole('link', { name: 'Campagnes' })).not.toBeInTheDocument()
  })

  it('say my role does not allow opening them when reached by their address, without offering to retry', async () => {
    theApiAnswers({
      me: { ...meAllowedToRunCampaigns, _links: { self: meAllowedToRunCampaigns._links.self } },
      campaignsDenied: true,
    })
    await renderTheSpaAt('/campaigns')

    expect(
      await screen.findByRole('heading', { name: 'Votre rôle ne vous permet pas d’ouvrir cette page.' }),
    ).toBeInTheDocument()
    expect(screen.queryByText('Your role does not allow this action.')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Réessayer' })).not.toBeInTheDocument()
  })

  it('say I may not prepare one when its form is reached by its address while my account does not offer it, without reading their list', async () => {
    const calls = theApiAnswers({
      me: { ...meAllowedToRunCampaigns, _links: { self: meAllowedToRunCampaigns._links.self } },
      campaignsDenied: true,
    })
    await renderTheSpaAt('/campaigns/new')

    expect(await screen.findByText('Vous ne pouvez pas préparer de campagne.')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Nouvelle campagne', level: 1 })).toBeInTheDocument()
    expect(screen.queryByLabelText('Nom')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Préparer la campagne' })).not.toBeInTheDocument()
    expect(calls.map(({ pathname }) => pathname)).not.toContain('/api/campaigns')
  })

  it('are listed with their status, their channel, their author and how far they went', async () => {
    theApiAnswers()
    await renderTheSpaAt('/campaigns')

    const item = (await screen.findByRole('link', { name: 'Relance ESN' })).closest('tr') as HTMLElement
    expect(within(item).getByText('Brouillon')).toBeInTheDocument()
    expect(within(item).getByText('E-mail')).toBeInTheDocument()
    expect(within(item).getByText('Alan Turing')).toBeInTheDocument()
    expect(within(item).getByText('0 / 2')).toBeInTheDocument()
  })

  it('are listed while they run by default, drafts, frozen and started, the stopped or ended ones when the member filters them', async () => {
    theApiAnswers({ campaigns: { ...list, items: [relance, started, stopped, ended] } })
    await renderTheSpaAt('/campaigns')

    const running = (await screen.findByRole('link', { name: 'Appels PHP' })).closest('tr') as HTMLElement
    expect(within(running).getByText('Démarrée')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Relance ESN' })).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'Salon 2026' })).not.toBeInTheDocument()

    await userEvent.click(screen.getByRole('tab', { name: 'Arrêtées ou terminées' }))

    const kept = (await screen.findByRole('link', { name: 'Salon 2026' })).closest('tr') as HTMLElement
    expect(within(kept).getByText('Arrêtée')).toBeInTheDocument()
    const over = screen.getByRole('link', { name: 'Appels Java' }).closest('tr') as HTMLElement
    expect(within(over).getByText('Terminée')).toBeInTheDocument()
    expect(within(over).getByTitle('2 traités sur 2 ciblés')).toHaveTextContent('2 / 2')
    expect(screen.queryByRole('link', { name: 'Relance ESN' })).not.toBeInTheDocument()

    await userEvent.click(screen.getByRole('tab', { name: 'Toutes' }))

    expect(await screen.findByRole('link', { name: 'Relance ESN' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Salon 2026' })).toBeInTheDocument()
  })

  it('offer to prepare one while their list carries the link that prepares it', async () => {
    theApiAnswers()
    await renderTheSpaAt('/campaigns')

    expect(await screen.findByRole('link', { name: 'Nouvelle campagne' })).toHaveAttribute(
      'href',
      '/campaigns/new',
    )
  })

  it('do not offer to prepare one while their list does not carry the link that prepares it', async () => {
    theApiAnswers({ campaigns: withoutPreparing })
    await renderTheSpaAt('/campaigns')

    await screen.findByRole('link', { name: 'Relance ESN' })
    expect(screen.queryByRole('link', { name: 'Nouvelle campagne' })).not.toBeInTheDocument()
  })

  it('says none is stopped nor ended while the filter finds none', async () => {
    theApiAnswers()
    await renderTheSpaAt('/campaigns?status=stopped')

    expect(await screen.findByText('Aucune campagne arrêtée ni terminée.')).toBeInTheDocument()
  })

  it('prepares a draft from the tags chosen and opens it, the subject sent for an e-mail only', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/campaigns/new')

    await userEvent.type(await screen.findByLabelText('Nom'), 'Relance ESN')
    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    await userEvent.type(screen.getByLabelText(/Objet/), 'Une question')
    await userEvent.type(screen.getByLabelText('Message type'), 'Bonjour')
    await userEvent.click(screen.getByRole('button', { name: 'Préparer la campagne' }))

    await waitFor(() =>
      expect(calls).toContainEqual(
        expect.objectContaining({
          method: 'POST',
          pathname: '/api/campaigns',
          body: {
            name: 'Relance ESN',
            channel: 'email',
            tags: ['#IT_SERVICES_FIRM'],
            message: 'Bonjour',
            subject: 'Une question',
            messageMode: 'asIs',
            dailyCap: null,
          },
        }),
      ),
    )
    expect(await screen.findByRole('heading', { name: 'Relance ESN' })).toBeInTheDocument()
  })

  it('lays the form of a new campaign on its own card, beside the card of the contacts it targets', async () => {
    theApiAnswers()
    await renderTheSpaAt('/campaigns/new')

    const card = (await screen.findByLabelText('Nom')).closest('[data-slot="card"]')
    expect(card).toContainElement(screen.getByRole('button', { name: 'Préparer la campagne' }))
    expect(card).not.toHaveTextContent('Contacts ciblés')
  })

  it('prepares a draft with its daily cap', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/campaigns/new')

    await userEvent.type(await screen.findByLabelText('Nom'), 'Relance ESN')
    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    await userEvent.type(screen.getByLabelText('Message type'), 'Bonjour')
    await userEvent.type(screen.getByLabelText(/Plafond par jour/), '30')
    await userEvent.click(screen.getByRole('button', { name: 'Préparer la campagne' }))

    await waitFor(() =>
      expect(calls).toContainEqual(
        expect.objectContaining({
          method: 'POST',
          pathname: '/api/campaigns',
          body: expect.objectContaining({ dailyCap: 30 }),
        }),
      ),
    )
  })

  it('prepares a draft whose message an AI adapts to each person', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/campaigns/new')

    await userEvent.type(await screen.findByLabelText('Nom'), 'Relance ESN')
    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    await userEvent.type(screen.getByLabelText('Message type'), 'Bonjour')
    await userEvent.click(screen.getByLabelText("Message pour l'IA"))
    await userEvent.click(await screen.findByRole('option', { name: 'Adapté à chaque personne' }))
    await userEvent.click(screen.getByRole('button', { name: 'Préparer la campagne' }))

    await waitFor(() =>
      expect(calls).toContainEqual(
        expect.objectContaining({
          method: 'POST',
          pathname: '/api/campaigns',
          body: expect.objectContaining({ messageMode: 'adapted' }),
        }),
      ),
    )
  })

  it('offers the variables the api names, each a pill with its French label beside how to write it', async () => {
    theApiAnswers({ campaigns: { ...list, messageVariables: ['firstName', 'jobTitle'] } })
    await renderTheSpaAt('/campaigns/new')

    const offered = await screen.findByRole('list', { name: 'Variables du message' })
    expect(
      within(offered)
        .getAllByRole('listitem')
        .map((variable) => variable.textContent),
    ).toEqual(['Prénom {firstName}', 'Fonction {jobTitle}'])
  })

  it('shows each variable the message holds as a pill with its French label, as the member types', async () => {
    theApiAnswers()
    await renderTheSpaAt('/campaigns/new')

    await userEvent.type(
      await screen.findByLabelText('Message type'),
      'Bonjour {{firstName} de {{organization}, à bientôt',
    )

    const shown = screen.getByRole('figure', { name: 'Le message et ses variables' })
    expect(shown.textContent).toBe('Bonjour Prénom de Organisation, à bientôt')
    expect(within(shown).getByText('Prénom')).toHaveAttribute('data-slot', 'badge')
    expect(within(shown).getByText('Organisation')).toHaveAttribute('data-slot', 'badge')
  })

  it('shows the message again only once it holds a name between braces', async () => {
    theApiAnswers()
    await renderTheSpaAt('/campaigns/new')

    await userEvent.type(await screen.findByLabelText('Message type'), 'Bonjour')

    expect(screen.queryByRole('figure', { name: 'Le message et ses variables' })).not.toBeInTheDocument()
  })

  it('underlines a brace the api names no variable for, as unknown', async () => {
    theApiAnswers()
    await renderTheSpaAt('/campaigns/new')

    await userEvent.type(await screen.findByLabelText('Message type'), 'Bonjour {{surnom}, {{firstName}')

    const shown = screen.getByRole('figure', { name: 'Le message et ses variables' })
    expect(shown).toHaveTextContent('Bonjour {surnom}, Prénom')
    const unknown = within(shown).getByText('{surnom}')
    expect(unknown.tagName).toBe('U')
    expect(unknown).toHaveAttribute('title', 'Variable inconnue')
  })

  it('offers the variables the api names on a draft’s page too', async () => {
    theApiAnswers({ campaigns: { ...list, messageVariables: ['title'] } })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    const offered = await screen.findByRole('list', { name: 'Variables du message' })
    expect(within(offered).getByRole('listitem')).toHaveTextContent('Civilité {title}')
  })

  it('shows the contacts targeted as the tags and the channel of a new campaign are chosen, before preparing it', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt('/campaigns/new')

    expect(
      await screen.findByText('Choisissez au moins un tag pour voir les contacts ciblés.'),
    ).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    expect(await screen.findByText('2 contacts ciblés')).toBeInTheDocument()
    expect(calls).toContainEqual(
      expect.objectContaining({ pathname: '/api/tagged-contacts', search: '?tags=IT_SERVICES_FIRM%2CEMAIL' }),
    )

    await userEvent.click(screen.getByLabelText('Canal'))
    await userEvent.click(await screen.findByRole('option', { name: 'Appel' }))

    await waitFor(() =>
      expect(calls).toContainEqual(
        expect.objectContaining({
          pathname: '/api/tagged-contacts',
          search: '?tags=IT_SERVICES_FIRM%2CPHONE',
        }),
      ),
    )
    expect(calls.filter((call) => call.method === 'POST')).toEqual([])
  })

  it('tells a refusal of the api on its field', async () => {
    theApiAnswers({
      refusal: {
        title: 'Refused',
        status: 422,
        reason: 'invalidTagSelection',
        violations: [
          { propertyPath: 'tags', title: 'Choose from 1 to 5 tags', reason: 'invalidTagSelection' },
        ],
      },
    })
    await renderTheSpaAt('/campaigns/new')

    await userEvent.type(await screen.findByLabelText('Nom'), 'Relance ESN')
    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    await userEvent.click(screen.getByRole('button', { name: 'Préparer la campagne' }))

    expect(await screen.findByText('Choisissez de 1 à 5 tags.')).toBeInTheDocument()
  })

  it('tells in French a draft refused for my role, the page left open after my right was withdrawn', async () => {
    theApiAnswers({ refusal: refusedForMyRole })
    await renderTheSpaAt('/campaigns/new')

    await userEvent.type(await screen.findByLabelText('Nom'), 'Relance ESN')
    await userEvent.click(screen.getByRole('button', { name: 'Filtrer par tag' }))
    await userEvent.click(await screen.findByRole('option', { name: '#IT_SERVICES_FIRM' }))
    await userEvent.type(screen.getByLabelText(/Objet/), 'Une question')
    await userEvent.type(screen.getByLabelText('Message type'), 'Bonjour')
    await userEvent.click(screen.getByRole('button', { name: 'Préparer la campagne' }))

    expect(await screen.findByText('Votre rôle ne vous permet pas cette action.')).toBeInTheDocument()
    expect(screen.queryByText('Your role does not allow this action.')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Réessayer' })).not.toBeInTheDocument()
  })

  it('shows the contacts the draft targets and the message saved rendered by the api for the contact hovered', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByText('2 contacts ciblés')).toBeInTheDocument()
    expect(calls).toContainEqual(
      expect.objectContaining({ pathname: '/api/tagged-contacts', search: '?tags=IT_SERVICES_FIRM%2CEMAIL' }),
    )
    expect(await screen.findByText('Bonjour Ada')).toBeInTheDocument()
    await userEvent.hover(screen.getByRole('button', { name: /Grace de ACME/ }))
    expect(await screen.findByText('Bonjour Grace')).toBeInTheDocument()
  })

  it('greys the contacts to attach out of the draft target, with the reason, and counts them apart', async () => {
    const grace = aContact(GRACE, 'Grace')
    theApiAnswers({ targeted: [aContact(ADA, 'Ada'), { ...grace, tags: { ...grace.tags, toAttach: true } }] })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByText('1 contact ciblé')).toBeInTheDocument()
    expect(screen.getByText('1 contact à rattacher est écarté')).toBeInTheDocument()
    const graceLine = screen.getByText('Grace de ACME').closest('li')
    expect(graceLine).toHaveAttribute('aria-disabled', 'true')
    expect(graceLine).toHaveTextContent('À rattacher : rattachez-le d’abord à une organisation')
    expect(screen.queryByRole('button', { name: /Grace de ACME/ })).not.toBeInTheDocument()
  })

  it('previews first the first contact of the draft target that is not to attach', async () => {
    const grace = aContact(GRACE, 'Grace')
    theApiAnswers({ targeted: [{ ...grace, tags: { ...grace.tags, toAttach: true } }, aContact(ADA, 'Ada')] })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByRole('button', { name: /Ada de ACME/ })).toHaveAttribute('aria-pressed', 'true')
    expect(await screen.findByText('Bonjour Ada')).toBeInTheDocument()
  })

  it('says the preview shows the message saved while the form differs from it', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    await userEvent.type(await screen.findByLabelText('Message type'), ', ça va ?')

    expect(
      await screen.findByText(
        'Aperçu du message enregistré : enregistrez vos modifications pour le mettre à jour.',
      ),
    ).toBeInTheDocument()
  })

  it('lays the form of a draft on its own card, beside the contacts it targets', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    const card = (await screen.findByLabelText('Message type')).closest('[data-slot="card"]')
    expect(card).toContainElement(screen.getByRole('button', { name: 'Enregistrer' }))
    expect(card).not.toHaveTextContent('2 contacts ciblés')
  })

  it('saves a draft revised from its card', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    await userEvent.type(await screen.findByLabelText(/Objet/), 'Une question')
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))

    await waitFor(() =>
      expect(calls).toContainEqual({
        method: 'PATCH',
        pathname: `/api/campaigns/${CAMPAIGN}`,
        search: '',
        body: {
          name: 'Relance ESN',
          channel: 'email',
          tags: ['#IT_SERVICES_FIRM'],
          message: 'Bonjour {firstName}',
          subject: 'Une question',
          messageMode: 'asIs',
          dailyCap: null,
        },
      }),
    )
  })

  it('lets a tag of a draft be taken off its tag filter', async () => {
    theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    await userEvent.click(await screen.findByRole('button', { name: 'Retirer le filtre #IT_SERVICES_FIRM' }))

    expect(screen.queryByRole('list', { name: 'Tags choisis' })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Filtrer par tag' })).toBeInTheDocument()
  })

  it('shows a draft read-only, with the contacts it targets, while it does not carry the link that revises it', async () => {
    const { revise: _revise, ...links } = relance._links
    theApiAnswers({ campaign: { ...relance, _links: links } })
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    expect(await screen.findByText('2 contacts ciblés')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Relance ESN', level: 2 })).toBeInTheDocument()
    expect(screen.getByText('Bonjour {firstName}')).toBeInTheDocument()
    expect(screen.queryByLabelText('Message type')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Enregistrer' })).not.toBeInTheDocument()
    expect(
      screen.queryByText(
        'Aperçu du message enregistré : enregistrez vos modifications pour le mettre à jour.',
      ),
    ).not.toBeInTheDocument()
  })

  it('discards a draft from its menu and goes back to the list', async () => {
    const calls = theApiAnswers()
    await renderTheSpaAt(`/campaigns/${CAMPAIGN}`)

    await userEvent.click(await screen.findByRole('button', { name: /^Actions sur «\s*Relance ESN\s*»$/ }))
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Supprimer' }))

    await waitFor(() =>
      expect(calls).toContainEqual(
        expect.objectContaining({ method: 'DELETE', pathname: `/api/campaigns/${CAMPAIGN}` }),
      ),
    )
    expect(await screen.findByRole('heading', { name: 'Campagnes' })).toBeInTheDocument()
  })
})
