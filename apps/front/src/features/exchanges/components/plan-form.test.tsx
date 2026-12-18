import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mySalesCalendarIs, withMySalesCalendar } from '@/test/my-sales-calendar'
import { chooseTheShortcut } from '@/test/sales-date-picker'
import type { ProspectPlace } from '../prospect-holidays'
import { type Connections, myConnectionsQuery, overlappingQuery, type PlannedExchanges } from '../queries'
import { PlanForm } from './plan-form'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ADA = '0190a1c0-0000-7000-8000-000000000001'
const ROBERT = '0190a1c0-0000-7000-8000-000000000002'

const connectionsWithGoogle = (state: 'connected' | 'toReconnect'): Connections => ({
  connections: [
    {
      provider: 'google',
      state,
      account: 'michel@exemple.fr',
      connectedAt: '2026-11-13T09:00:00+00:00',
      synced: 0,
      failed: 0,
      gmailImport: 'off',
      lastGmailNotificationAt: null,
      _links: { disconnect: { href: '/api/me/connections/google', method: 'DELETE' } },
    },
  ],
  _links: {
    self: { href: '/api/me/connections', method: 'GET' },
    check: { href: '/api/me/connections/checks', method: 'POST' },
  },
})

function renderForm(
  overlapping?: { startsAt: string; durationInMinutes: number; answer: PlannedExchanges },
  proposedPlace?: string,
  google?: 'connected' | 'toReconnect',
) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  mySalesCalendarIs(queryClient)
  if (google) {
    queryClient.setQueryData(myConnectionsQuery().queryKey, connectionsWithGoogle(google))
  }
  if (overlapping) {
    queryClient.setQueryData(
      overlappingQuery(overlapping.startsAt, overlapping.durationInMinutes).queryKey,
      overlapping.answer,
    )
  }
  const onSubmit = vi.fn().mockResolvedValue(undefined)
  render(
    <QueryClientProvider client={queryClient}>
      <PlanForm
        onSubmit={onSubmit}
        onCancel={vi.fn()}
        interlocutors={{ organization: 'ACME', contacts: [{ id: ROBERT, name: 'Robert Noyce' }] }}
        proposedPlace={proposedPlace}
      />
    </QueryClientProvider>,
  )
  return { onSubmit, user: userEvent.setup() }
}

/** The form proposing a slot, with the prospect's places. */
function renderFormAt(startsAt: string, prospectPlaces: ProspectPlace[]) {
  theApiAnswersMyPlannedExchanges()
  const onSubmit = vi.fn().mockResolvedValue(undefined)
  render(
    <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
      <PlanForm
        onSubmit={onSubmit}
        onCancel={vi.fn()}
        slot={{ startsAt: new Date(startsAt), durationInMinutes: 30 }}
        prospectPlaces={prospectPlaces}
      />
    </QueryClientProvider>,
  )
  return { onSubmit, user: userEvent.setup() }
}

const LYON = { postalCode: '69002', city: 'Lyon', country: 'FR' }
const STRASBOURG = { postalCode: '67000', city: 'Strasbourg', country: 'FR' }

/** Zone A's winter holidays, while zones B and C are at school. */
const ONLY_ZONE_A = '2028-03-01T10:00'

/** Zone B's winter holidays, while zones A and C are at school. */
const ONLY_ZONE_B = '2028-02-08T10:00'

const save = () => screen.getByRole('button', { name: 'Enregistrer' })

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

/** The durations of the overlap checks that the form asked the API for, apart from its reads of whole days. */
const checkedDurations = () =>
  theApi.mock.calls
    .map(([request]) => new URL((request as Request).url))
    .filter((url) => url.pathname === '/api/me/planned-exchanges')
    .map((url) => url.searchParams.get('durationInMinutes'))
    .filter((minutes) => minutes !== A_DAYS_WINDOW)

const A_DAYS_WINDOW = '480'
const HOUR_MS = 3_600_000

/** The windows of whole days the form read my planned exchanges in. */
const readWindows = () =>
  theApi.mock.calls
    .map(([request]) => new URL((request as Request).url))
    .filter((url) => url.searchParams.get('durationInMinutes') === A_DAYS_WINDOW)

/** The API answers the exchanges I planned, those the planned function gives for a window, and nothing else. */
const theApiAnswersMyPlannedExchanges = (
  planned: (startsAt: string | null) => PlannedExchanges['items'] = () => [],
) =>
  theApi.mockImplementation(async (request) => {
    const url = new URL((request as Request).url)
    return url.pathname === '/api/me/planned-exchanges'
      ? Response.json({ items: planned(url.searchParams.get('startsAt')) })
      : Response.json({}, { status: 404 })
  })

const duration = () => screen.getByLabelText('Durée')

describe('PlanForm', () => {
  it('plans for the next working day at 9 with a contact, for an hour, in a few clicks', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-13T10:05'))
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Robert Noyce'))
    await user.click(screen.getByLabelText('Visio'))
    await chooseTheShortcut(user, 'Demain', 'Quand')
    await user.click(screen.getByRole('button', { name: '1 h' }))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      {
        channel: 'videoCall',
        occurredAt: new Date('2026-11-16T09:00').toISOString(),
        durationInMinutes: 60,
        text: null,
        place: null,
        link: null,
        linkRequested: false,
      },
      ROBERT,
    )
  })

  it('proposes the next free working slot, never the current time', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-25T03:00'))
    theApiAnswersMyPlannedExchanges((startsAt) =>
      startsAt === new Date('2026-11-25T08:00').toISOString()
        ? [anOverlap(new Date('2026-11-25T09:00').toISOString(), 60)]
        : [],
    )
    const { onSubmit, user } = renderForm()

    await waitFor(() => expect(screen.getByLabelText('Quand').textContent).toBe('mer. 25 nov. · 10h00'))
    await user.click(screen.getByLabelText('Appel'))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ occurredAt: new Date('2026-11-25T10:00').toISOString() }),
      null,
    )
  })

  it('plans on a Sunday kept despite its warning, in a single submission', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-25T03:00'))
    theApiAnswersMyPlannedExchanges()
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Appel'))
    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: 'dimanche 29 novembre 2026, week-end' }))
    await user.click(screen.getByRole('button', { name: '10h00' }))
    expect(screen.getByRole('status')).toHaveTextContent('dimanche, jour non ouvré')
    await user.click(screen.getByRole('button', { name: 'Garder' }))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledExactlyOnceWith(
      expect.objectContaining({ occurredAt: new Date('2026-11-29T10:00').toISOString() }),
      null,
    )
  })

  it('proposes the next working day when my day is full', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-25T03:00'))
    theApiAnswersMyPlannedExchanges((startsAt) =>
      startsAt === new Date('2026-11-25T08:00').toISOString()
        ? [anOverlap(new Date('2026-11-25T09:00').toISOString(), 9 * 60)]
        : [],
    )
    renderForm()

    await waitFor(() => expect(screen.getByLabelText('Quand').textContent).toBe('jeu. 26 nov. · 9h00'))
  })

  it('gives up after ten full working days, keeping the first working slot', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-25T03:00'))
    theApiAnswersMyPlannedExchanges((startsAt) => {
      const windowStart = new Date(startsAt ?? '')
      return windowStart.getHours() === 8
        ? [anOverlap(new Date(windowStart.getTime() + HOUR_MS).toISOString(), 9 * 60)]
        : []
    })
    renderForm()

    await waitFor(() => expect(readWindows()).toHaveLength(30))
    await new Promise((settled) => setTimeout(settled, 200))
    expect(readWindows()).toHaveLength(30)
    expect(screen.getByLabelText('Quand').textContent).toBe('mer. 25 nov. · 9h00')
  })

  it('keeps the moment I chose while my planned exchanges were read', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-25T03:00'))
    const unanswered: (() => void)[] = []
    theApi.mockImplementation(async (request) => {
      const url = new URL((request as Request).url)
      if (url.pathname !== '/api/me/planned-exchanges') return Response.json({}, { status: 404 })
      const items =
        url.searchParams.get('startsAt') === new Date('2026-11-25T08:00').toISOString()
          ? [anOverlap(new Date('2026-11-25T09:00').toISOString(), 60)]
          : []
      return new Promise((answered) => unanswered.push(() => answered(Response.json({ items }))))
    })
    const { user } = renderForm()
    await waitFor(() => expect(unanswered.length).toBeGreaterThanOrEqual(3))

    await chooseTheShortcut(user, 'Demain', 'Quand')
    for (const answer of unanswered) answer()

    await new Promise((settled) => setTimeout(settled, 50))
    expect(screen.getByLabelText('Quand').textContent).toBe('jeu. 26 nov. · 9h00')
  })

  it('offers no message to plan, a Malt message no more than the others', () => {
    renderForm()

    for (const message of ['E-mail', 'SMS', 'LinkedIn', 'Malt', 'Autre']) {
      expect(screen.queryByLabelText(message)).not.toBeInTheDocument()
    }
  })

  it('starts at the next quarter of an hour, for half an hour, with the organization itself', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-13T10:05'))
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Appel'))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      {
        channel: 'call',
        occurredAt: new Date('2026-11-13T10:15').toISOString(),
        durationInMinutes: 30,
        text: null,
        place: null,
        link: null,
        linkRequested: false,
      },
      null,
    )
  })

  it('proposes the place of a meeting, sent as written', async () => {
    const { onSubmit, user } = renderForm(undefined, '12 rue de la Paix, 75002 Paris')

    await user.click(screen.getByLabelText('Rendez-vous'))
    const place = screen.getByLabelText(/Lieu/)
    expect(place).toHaveValue('12 rue de la Paix, 75002 Paris')
    await user.clear(place)
    await user.type(place, 'Café de Flore')
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ channel: 'meeting', place: 'Café de Flore', link: null }),
      null,
    )
  })

  it('takes the Meet link of an invitation pasted whole', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Visio'))
    await user.click(screen.getByLabelText(/Lien de la visio/))
    await user.paste(
      'Démonstration\nRejoindre : https://meet.google.com/abc-defg-hij\nOu par téléphone : +33 1 23 45 67 89',
    )
    await user.click(save())

    expect(screen.getByLabelText(/Lien de la visio/)).toHaveValue('https://meet.google.com/abc-defg-hij')
    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({
        channel: 'videoCall',
        place: null,
        link: 'https://meet.google.com/abc-defg-hij',
      }),
      null,
    )
  })

  it('asks a Google Meet link for a video call without a link while Google is connected', async () => {
    const { onSubmit, user } = renderForm(undefined, undefined, 'connected')

    await user.click(screen.getByLabelText('Visio'))
    expect(screen.getByLabelText('Créer un lien Google Meet')).toBeChecked()
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ channel: 'videoCall', link: null, linkRequested: true }),
      null,
    )
  })

  it('asks no Meet link once unchecked', async () => {
    const { onSubmit, user } = renderForm(undefined, undefined, 'connected')

    await user.click(screen.getByLabelText('Visio'))
    await user.click(screen.getByLabelText('Créer un lien Google Meet'))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(expect.objectContaining({ linkRequested: false }), null)
  })

  it('offers no Meet link once a link is written', async () => {
    const { onSubmit, user } = renderForm(undefined, undefined, 'connected')

    await user.click(screen.getByLabelText('Visio'))
    await user.type(
      screen.getByLabelText(/Lien de la visio/),
      'https://teams.microsoft.com/l/meetup-join/xyz',
    )
    expect(screen.queryByLabelText('Créer un lien Google Meet')).not.toBeInTheDocument()
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({
        link: 'https://teams.microsoft.com/l/meetup-join/xyz',
        linkRequested: false,
      }),
      null,
    )
  })

  it('offers no Meet link while Google is not connected', async () => {
    const { onSubmit, user } = renderForm(undefined, undefined, 'toReconnect')

    await user.click(screen.getByLabelText('Visio'))
    expect(screen.queryByLabelText('Créer un lien Google Meet')).not.toBeInTheDocument()
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(expect.objectContaining({ linkRequested: false }), null)
  })

  it('offers no Meet link for a meeting', async () => {
    const { user } = renderForm(undefined, undefined, 'connected')

    await user.click(screen.getByLabelText('Rendez-vous'))

    expect(screen.queryByLabelText('Créer un lien Google Meet')).not.toBeInTheDocument()
  })

  it('plans a video call without its link, to add later', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Visio'))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(expect.objectContaining({ channel: 'videoCall', link: null }), null)
  })

  it('refuses a link that is no web address', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Visio'))
    await user.type(screen.getByLabelText(/Lien de la visio/), 'réunion de mardi')
    await user.click(save())

    expect(await screen.findByText(/Le lien d’une visio est une adresse web/)).toBeInTheDocument()
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('sends no place for a call, even one proposed', async () => {
    const { onSubmit, user } = renderForm(undefined, '12 rue de la Paix, 75002 Paris')

    await user.click(screen.getByLabelText('Appel'))
    await user.click(save())

    expect(screen.queryByLabelText(/Lieu/)).not.toBeInTheDocument()
    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ channel: 'call', place: null, link: null }),
      null,
    )
  })

  it('offers only a call, a meeting or a video call', () => {
    renderForm()

    expect(screen.getByLabelText('Rendez-vous')).toBeInTheDocument()
    expect(screen.queryByLabelText('SMS')).not.toBeInTheDocument()
  })

  it('refuses a moment already past', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Appel'))
    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: 'lundi 16 novembre 2026' }))
    await user.click(screen.getByRole('button', { name: '9h00' }))
    await user.click(save())

    expect(await screen.findByText('Un échange planifié est dans le futur.')).toBeInTheDocument()
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('warns of an exchange of mine the slot overlaps, without stopping the planning', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-13T13:50'))
    const startsAt = new Date('2026-11-13T14:00').toISOString()
    const { onSubmit, user } = renderForm({
      startsAt,
      durationInMinutes: 30,
      answer: { items: [anOverlap(new Date('2026-11-13T13:45').toISOString())] },
    })

    expect(
      await screen.findByText(
        'Vous avez déjà un rendez-vous avec Ada Lovelace le ven. 13 nov. · 13h45 à 14h15.',
      ),
    ).toBeInTheDocument()
    await user.click(screen.getByLabelText('Appel'))
    await user.click(save())
    expect(onSubmit).toHaveBeenCalled()
  })

  it('warns that the prospect’s zone is on holiday that day, without stopping the planning', async () => {
    const { onSubmit, user } = renderFormAt(ONLY_ZONE_A, [LYON])

    expect(await screen.findByText('Lyon est en zone A, en vacances d’hiver ce jour-là.')).toBeInTheDocument()
    await user.click(screen.getByLabelText('Appel'))
    await user.click(save())
    expect(onSubmit).toHaveBeenCalled()
  })

  it('says nothing of holidays while only another zone than the prospect’s is on holiday', async () => {
    renderFormAt(ONLY_ZONE_B, [LYON])

    expect(await screen.findByLabelText('Quand')).toBeInTheDocument()
    expect(screen.queryByText(/ce jour-là/)).not.toBeInTheDocument()
  })

  it('names only the zone on holiday among a contact’s organizations', async () => {
    renderFormAt(ONLY_ZONE_A, [LYON, STRASBOURG])

    expect(await screen.findByText('Lyon est en zone A, en vacances d’hiver ce jour-là.')).toBeInTheDocument()
    expect(screen.queryByText(/Strasbourg/)).not.toBeInTheDocument()
  })

  it('names together the organizations of one zone on holiday', async () => {
    renderFormAt(ONLY_ZONE_A, [LYON, { postalCode: '38000', city: 'Grenoble', country: 'FR' }])

    expect(
      await screen.findByText('Lyon et Grenoble sont en zone A, en vacances d’hiver ce jour-là.'),
    ).toBeInTheDocument()
  })

  it('withdraws the warning once a day out of the prospect’s holidays is chosen', async () => {
    const { user } = renderFormAt(ONLY_ZONE_A, [LYON])
    await screen.findByText('Lyon est en zone A, en vacances d’hiver ce jour-là.')

    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: 'lundi 6 mars 2028' }))

    await waitFor(() => expect(screen.queryByText(/ce jour-là/)).not.toBeInTheDocument())
  })

  it('checks the overlaps only once the duration is typed, not for 12 on the way to 120', async () => {
    theApiAnswersMyPlannedExchanges()
    const { user } = renderForm()
    await waitFor(() => expect(checkedDurations()).toEqual(['30']))
    theApi.mockClear()

    await user.clear(duration())
    await user.type(duration(), '120')

    await waitFor(() => expect(checkedDurations()).toEqual(['120']))
    await new Promise((settled) => setTimeout(settled, 400))
    expect(checkedDurations()).toEqual(['120'])
  })

  it('clears the refusal of the duration once a quick duration is chosen', async () => {
    const { user } = renderForm()

    await user.clear(duration())
    await user.click(save())
    await waitFor(() => expect(duration()).toHaveAccessibleDescription('Une durée de 5 minutes à 8 heures.'))
    await user.click(screen.getByRole('button', { name: '1 h' }))

    await waitFor(() =>
      expect(duration()).not.toHaveAccessibleDescription('Une durée de 5 minutes à 8 heures.'),
    )
  })

  it('marks the quick duration chosen, none when another one is typed', async () => {
    const { user } = renderForm()
    const anHour = screen.getByRole('button', { name: '1 h' })

    expect(screen.getByRole('button', { name: '30 min' })).toHaveAttribute('aria-pressed', 'true')
    await user.click(anHour)
    expect(anHour).toHaveAttribute('aria-pressed', 'true')
    expect(anHour).toHaveAttribute('data-variant', 'secondary')
    expect(screen.getByRole('button', { name: '30 min' })).toHaveAttribute('aria-pressed', 'false')
    expect(screen.getByRole('button', { name: '30 min' })).toHaveAttribute('data-variant', 'outline')

    await user.clear(duration())
    await user.type(duration(), '45')
    for (const quick of ['15 min', '30 min', '1 h', '2 h']) {
      expect(screen.getByRole('button', { name: quick })).toHaveAttribute('aria-pressed', 'false')
    }
  })
})

const anOverlap = (occurredAt: string, durationInMinutes = 30): PlannedExchanges['items'][number] => ({
  exchange: {
    id: '0190a1c0-0000-7000-8000-000000000010',
    channel: 'meeting',
    direction: 'outbound',
    canceller: null,
    occurredAt,
    status: 'planned',
    durationInMinutes,
    text: null,
    textFlagged: false,
    textToRedact: false,
    toRedact: false,
    organizationIds: [],
    attachmentCount: 0,
    contactToAttach: false,
    bookedByLink: false,
    createdByAnAI: false,
    _links: { self: { href: '/api/exchanges/0190a1c0-0000-7000-8000-000000000010', method: 'GET' } },
  },
  interlocutor: { kind: 'person', id: ADA, name: 'Ada Lovelace', presence: 'present' },
})
