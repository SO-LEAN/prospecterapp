import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { createMemoryHistory, createRootRoute, createRouter, RouterProvider } from '@tanstack/react-router'
import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent, { type UserEvent } from '@testing-library/user-event'
import { Toaster, toast } from 'sonner'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mutationsToastingTheirRefusals } from '@/app/query-client'
import { myAccountIs } from '@/test/my-account'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import type { BookingPage } from '../mutations'
import { myBookingPageQuery } from '../queries'
import { BookingSection } from './booking-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

vi.mock('qrcode', () => ({
  default: { toDataURL: async (text: string) => `data:image/png;base64,${btoa(text)}` },
}))

const CODE = 'AbCdEfGhIjKlMnOpQrStUv'
const PERIOD = '0190a1c0-0000-7000-8000-0000000000e1'
const link = (href: string, method: string) => ({ href, method })

const always = {
  self: link('/api/me/booking-page', 'GET'),
  setWindows: link('/api/me/booking-page/windows', 'PATCH'),
  addInactivePeriod: link('/api/me/booking-page/inactive-periods', 'POST'),
  offerChannels: link('/api/me/booking-page/channels', 'PATCH'),
  chooseSlotDuration: link('/api/me/booking-page/slot-duration', 'PATCH'),
}

const neverSet: BookingPage = {
  open: false,
  windows: [],
  timeZone: null,
  inactivePeriods: [],
  channels: [],
  code: null,
  calendarConnected: true,
  suspended: false,
  slotMinutes: 15,
  _links: { ...always, open: link('/api/me/booking-page/opening', 'POST') },
}

const open: BookingPage = {
  open: true,
  windows: [{ weekday: 'monday', from: '14:00', to: '17:00' }],
  timeZone: 'Europe/Paris',
  inactivePeriods: [
    {
      id: PERIOD,
      firstDay: '2026-12-21',
      lastDay: '2027-01-04',
      _links: { remove: link(`/api/me/booking-page/inactive-periods/${PERIOD}`, 'DELETE') },
    },
  ],
  channels: ['call'],
  code: CODE,
  calendarConnected: true,
  suspended: false,
  slotMinutes: 15,
  _links: {
    ...always,
    close: link('/api/me/booking-page/opening', 'DELETE'),
    changeLink: link('/api/me/booking-page/link', 'POST'),
  },
}

const lunchtimeOnMonday: BookingPage = {
  ...open,
  windows: [{ weekday: 'monday', from: '12:00', to: '14:00' }],
}

const lunchtimeAndEveningOnMonday: BookingPage = {
  ...open,
  windows: [
    { weekday: 'monday', from: '12:00', to: '14:00' },
    { weekday: 'monday', from: '18:00', to: '20:00' },
  ],
}

let theCache: QueryClient

/** My page as the cache keeps it once a command answered. */
const myPageKept = () => theCache.getQueryData(myBookingPageQuery().queryKey)

async function renderTheSection(page: BookingPage) {
  const queryClient = new QueryClient({ mutationCache: mutationsToastingTheirRefusals() })
  theCache = queryClient
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  const rootRoute = createRootRoute({ component: () => <BookingSection page={page} /> })
  const router = createRouter({
    routeTree: rootRoute,
    history: createMemoryHistory({ initialEntries: ['/'] }),
  })
  await router.load()
  render(
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
      <Toaster />
    </QueryClientProvider>,
  )

  return userEvent.setup()
}

/** Chooses a day in the date picker of a field, some months after the current one. */
async function choose(user: UserEvent, field: string, monthsLater: number, day: string) {
  await user.click(screen.getByLabelText(field))
  for (let month = 0; month < monthsLater; month++) {
    await user.click(screen.getByRole('button', { name: 'Mois suivant' }))
  }
  await user.click(screen.getByRole('button', { name: day }))
}

const sent = async (call = 0) => {
  const request = theApi.mock.calls[call]?.[0] as Request
  const body = await request.clone().text()

  return { path: new URL(request.url).pathname, method: request.method, body: body ? JSON.parse(body) : null }
}

const refused = (reason: string) =>
  new Response(JSON.stringify({ status: 422, title: 'Unprocessable Content', detail: reason, reason }), {
    status: 422,
    headers: { 'Content-Type': 'application/problem+json' },
  })

const refusedFor = (reason: string, context: Record<string, string>) =>
  new Response(
    JSON.stringify({
      status: 422,
      title: 'Unprocessable Content',
      detail: reason,
      reason,
      violations: [{ propertyPath: 'windows', title: reason, reason, context }],
    }),
    { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
  )

const unhandledRejections: unknown[] = []
const keepTheUnhandled = (reason: unknown) => {
  unhandledRejections.push(reason)
}

/** Promise rejections are reported once the current tasks are done, so one task later. */
const rejectionsLeftUnhandled = async () => {
  await new Promise((resolve) => setTimeout(resolve, 0))

  return unhandledRejections
}

beforeEach(() => {
  unhandledRejections.length = 0
  process.on('unhandledRejection', keepTheUnhandled)
})

afterEach(() => {
  process.off('unhandledRejection', keepTheUnhandled)
  theApi.mockReset()
  toast.dismiss()
})

const theCardsShown = () =>
  Array.from(document.querySelectorAll('[data-slot="card-title"]'), (title) => title.textContent)

describe('BookingSection', () => {
  it('puts my link, its copy and its QR code first, then my page and when it can be booked', async () => {
    await renderTheSection(open)

    expect(theCardsShown()).toEqual([
      'Mon lien',
      'Prise de rendez-vous',
      'Plages',
      'Durée des créneaux',
      'Périodes inactives',
      'Canaux proposés',
    ])
    expect(screen.getByRole('button', { name: 'Copier' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'QR code' })).toBeInTheDocument()
  })

  it('asks to connect Google before opening, nothing to open without it', async () => {
    await renderTheSection({ ...neverSet, calendarConnected: false })

    expect(screen.getByText('Connectez Google pour activer la prise de rendez-vous')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Aller aux connecteurs' })).toHaveAttribute(
      'href',
      '/settings/connectors',
    )
    expect(screen.getByRole('switch', { name: 'Lien de prise de rendez-vous coupé' })).toBeDisabled()
  })

  it('opens my link by its switch', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(neverSet)

    await user.click(screen.getByRole('switch', { name: 'Lien de prise de rendez-vous coupé' }))

    expect(await sent()).toEqual({ path: '/api/me/booking-page/opening', method: 'POST', body: null })
    expect(await screen.findByText('Votre lien de prise de rendez-vous est actif.')).toBeInTheDocument()
    expect(myPageKept()).toEqual(open)
  })

  it('tells an opening refused, leaving no rejection unhandled', async () => {
    theApi.mockResolvedValue(refused('noChannelOffered'))
    const user = await renderTheSection(neverSet)

    await user.click(screen.getByRole('switch', { name: 'Lien de prise de rendez-vous coupé' }))

    expect(await screen.findByText('Proposez au moins l’appel ou la visio.')).toBeInTheDocument()
    expect(await rejectionsLeftUnhandled()).toEqual([])
  })

  it('closes my link at once by its switch', async () => {
    theApi.mockResolvedValue(Response.json({ ...open, open: false }))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('switch', { name: 'Lien de prise de rendez-vous actif' }))

    expect(await sent()).toEqual({ path: '/api/me/booking-page/opening', method: 'DELETE', body: null })
    expect(await screen.findByText('Votre lien de prise de rendez-vous est coupé.')).toBeInTheDocument()
    expect(myPageKept()).toEqual({ ...open, open: false })
  })

  it('copies the window of my first day to the working days, then saves them in my time zone', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('button', { name: 'Copier sur les jours ouvrés' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    const { body } = await sent()
    expect(body.windows).toEqual(
      ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'].map((weekday) => ({
        weekday,
        from: '14:00',
        to: '17:00',
      })),
    )
    expect(body.timeZone).toBe(Intl.DateTimeFormat().resolvedOptions().timeZone)
  })

  it('tells a window refused, leaving no rejection unhandled', async () => {
    theApi.mockResolvedValue(refusedFor('windowTooShort', { minutes: '60' }))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect(await screen.findByText('Une plage dure au moins 60 minutes.')).toBeInTheDocument()
    expect(await rejectionsLeftUnhandled()).toEqual([])
  })

  it('turns a day on and sets its window', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(neverSet)

    await user.click(screen.getByRole('switch', { name: 'Jeudi\u00a0: on peut me réserver' }))
    await user.click(screen.getByRole('combobox', { name: 'Jeudi, plage 1, à' }))
    await user.click(await screen.findByRole('option', { name: '11h30' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect((await sent()).body.windows).toEqual([{ weekday: 'thursday', from: '09:00', to: '11:30' }])
  })

  it('adds a second window to a day and saves both', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(lunchtimeOnMonday)

    await user.click(screen.getByRole('button', { name: 'Lundi, ajouter une plage' }))
    await user.click(screen.getByRole('combobox', { name: 'Lundi, plage 2, à' }))
    await user.click(await screen.findByRole('option', { name: '20h00' }))
    await user.click(screen.getByRole('combobox', { name: 'Lundi, plage 2, de' }))
    await user.click(await screen.findByRole('option', { name: '18h00' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect((await sent()).body.windows).toEqual([
      { weekday: 'monday', from: '12:00', to: '14:00' },
      { weekday: 'monday', from: '18:00', to: '20:00' },
    ])
  })

  it('adds a window of an hour from the end of the day’s last one', async () => {
    const user = await renderTheSection(lunchtimeOnMonday)

    await user.click(screen.getByRole('button', { name: 'Lundi, ajouter une plage' }))

    expect(screen.getByRole('combobox', { name: 'Lundi, plage 2, de' })).toHaveTextContent('14h00')
    expect(screen.getByRole('combobox', { name: 'Lundi, plage 2, à' })).toHaveTextContent('15h00')
  })

  it('copies every window of my first day to the working days', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(lunchtimeAndEveningOnMonday)

    await user.click(screen.getByRole('button', { name: 'Copier sur les jours ouvrés' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect((await sent()).body.windows).toEqual(
      ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'].flatMap((weekday) => [
        { weekday, from: '12:00', to: '14:00' },
        { weekday, from: '18:00', to: '20:00' },
      ]),
    )
  })

  it('removes a window from a day that has two', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(lunchtimeAndEveningOnMonday)

    await user.click(screen.getByRole('button', { name: 'Lundi, retirer la plage 1' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect((await sent()).body.windows).toEqual([{ weekday: 'monday', from: '18:00', to: '20:00' }])
  })

  it('shows a day’s windows in the order of their hours once saved', async () => {
    const morningAndLunchtime = [
      { weekday: 'monday', from: '09:00', to: '10:00' },
      { weekday: 'monday', from: '12:00', to: '14:00' },
    ]
    theApi.mockResolvedValue(Response.json({ ...open, windows: morningAndLunchtime }))
    const user = await renderTheSection(lunchtimeOnMonday)

    await user.click(screen.getByRole('button', { name: 'Lundi, ajouter une plage' }))
    await user.click(screen.getByRole('combobox', { name: 'Lundi, plage 2, de' }))
    await user.click(await screen.findByRole('option', { name: '9h00' }))
    await user.click(screen.getByRole('combobox', { name: 'Lundi, plage 2, à' }))
    await user.click(await screen.findByRole('option', { name: '10h00' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    await waitFor(() =>
      expect(screen.getByRole('combobox', { name: 'Lundi, plage 1, de' })).toHaveTextContent('9h00'),
    )
    expect(screen.getByRole('combobox', { name: 'Lundi, plage 1, à' })).toHaveTextContent('10h00')
    expect(screen.getByRole('combobox', { name: 'Lundi, plage 2, de' })).toHaveTextContent('12h00')
    expect(screen.getByRole('combobox', { name: 'Lundi, plage 2, à' })).toHaveTextContent('14h00')
  })

  it('tells two windows of a day that overlap, leaving no rejection unhandled', async () => {
    theApi.mockResolvedValue(refusedFor('overlappingWindows', { weekday: 'monday' }))
    const user = await renderTheSection(lunchtimeAndEveningOnMonday)

    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect(await screen.findByText('Les plages d’un même jour ne se chevauchent pas.')).toBeInTheDocument()
    expect(await rejectionsLeftUnhandled()).toEqual([])
  })

  it('turns a day on with a window from 9h00 to 12h00', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(neverSet)

    await user.click(screen.getByRole('switch', { name: 'Mardi : on peut me réserver' }))
    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect((await sent()).body.windows).toEqual([{ weekday: 'tuesday', from: '09:00', to: '12:00' }])
  })

  it('ends a window added late in the day at its last quarter hour', async () => {
    const user = await renderTheSection({
      ...open,
      windows: [{ weekday: 'monday', from: '22:00', to: '23:00' }],
    })

    await user.click(screen.getByRole('button', { name: 'Lundi, ajouter une plage' }))

    expect(screen.getByRole('combobox', { name: 'Lundi, plage 2, de' })).toHaveTextContent('23h00')
    expect(screen.getByRole('combobox', { name: 'Lundi, plage 2, à' })).toHaveTextContent('23h45')
  })

  it('adds no window to a day whose last one ends at the last quarter hour', async () => {
    await renderTheSection({ ...open, windows: [{ weekday: 'monday', from: '22:00', to: '23:45' }] })

    expect(screen.queryByRole('button', { name: 'Lundi, ajouter une plage' })).not.toBeInTheDocument()
  })

  it('tells my windows are saved', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect(await screen.findByText('Modification enregistrée')).toBeInTheDocument()
  })

  it('names the button that adds a window to a day', async () => {
    await renderTheSection(lunchtimeOnMonday)

    expect(screen.getByRole('button', { name: 'Lundi, ajouter une plage' })).toHaveTextContent(
      'Ajouter une plage',
    )
  })

  it('adds no window to a day that is off', async () => {
    await renderTheSection(lunchtimeOnMonday)

    expect(screen.queryByRole('button', { name: 'Jeudi, ajouter une plage' })).not.toBeInTheDocument()
  })

  it('turns a day off by its switch, not by removing its only window', async () => {
    await renderTheSection(lunchtimeOnMonday)

    expect(screen.queryByRole('button', { name: 'Lundi, retirer la plage 1' })).not.toBeInTheDocument()
  })

  it('saves my windows where my page’s link points', async () => {
    theApi.mockResolvedValue(Response.json(open))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('button', { name: 'Enregistrer les plages' }))

    expect(await sent()).toEqual({
      path: '/api/me/booking-page/windows',
      method: 'PATCH',
      body: {
        timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone,
        windows: [{ weekday: 'monday', from: '14:00', to: '17:00' }],
      },
    })
    await waitFor(() => expect(myPageKept()).toEqual(open))
  })

  it('adds an inactive period', async () => {
    theApi.mockResolvedValue(Response.json(open, { status: 201 }))
    const user = await renderTheSection(neverSet)

    await choose(user, 'Du', 1, 'lundi 21 décembre 2026, vacances de Noël, toutes zones')
    await choose(user, 'Au', 2, 'lundi 4 janvier 2027')
    await user.click(screen.getByRole('button', { name: 'Ajouter' }))

    expect(await sent()).toEqual({
      path: '/api/me/booking-page/inactive-periods',
      method: 'POST',
      body: { firstDay: '2026-12-21', lastDay: '2027-01-04' },
    })
    await waitFor(() => expect(myPageKept()).toEqual(open))
    expect(screen.getByRole('button', { name: 'Ajouter' })).toBeDisabled()
  })

  it('offers to add an inactive period once both its days are chosen', async () => {
    const user = await renderTheSection(neverSet)

    expect(screen.getByRole('button', { name: 'Ajouter' })).toBeDisabled()
    await choose(user, 'Du', 1, 'lundi 21 décembre 2026, vacances de Noël, toutes zones')
    expect(screen.getByRole('button', { name: 'Ajouter' })).toBeDisabled()
    await choose(user, 'Au', 2, 'lundi 4 janvier 2027')
    expect(screen.getByRole('button', { name: 'Ajouter' })).toBeEnabled()
  })

  it('tells an inactive period refused, leaving no rejection unhandled', async () => {
    theApi.mockResolvedValue(refused('periodEndsBeforeItStarts'))
    const user = await renderTheSection(neverSet)

    await choose(user, 'Du', 2, 'lundi 4 janvier 2027')
    await choose(user, 'Au', 1, 'lundi 21 décembre 2026, vacances de Noël, toutes zones')
    await user.click(screen.getByRole('button', { name: 'Ajouter' }))

    expect(
      await screen.findByText('Une période inactive finit le jour où elle commence, ou après.'),
    ).toBeInTheDocument()
    expect(await rejectionsLeftUnhandled()).toEqual([])
  })

  it('removes an inactive period', async () => {
    theApi.mockResolvedValue(Response.json({ ...open, inactivePeriods: [] }))
    const user = await renderTheSection(open)

    await user.click(
      screen.getByRole('button', { name: 'Supprimer la période du lun. 21 déc. au lun. 4 janv. 2027' }),
    )

    expect(await sent()).toEqual({
      path: `/api/me/booking-page/inactive-periods/${PERIOD}`,
      method: 'DELETE',
      body: null,
    })
    await waitFor(() => expect(myPageKept()).toEqual({ ...open, inactivePeriods: [] }))
  })

  it('does not offer to remove an inactive period that does not carry the link that removes it', async () => {
    const [period] = open.inactivePeriods
    await renderTheSection({
      ...open,
      inactivePeriods: [{ ...period, _links: {} } as BookingPage['inactivePeriods'][number]],
    })

    expect(screen.getByText('Du lun. 21 déc. au lun. 4 janv. 2027')).toBeInTheDocument()
    expect(
      screen.queryByRole('button', { name: 'Supprimer la période du lun. 21 déc. au lun. 4 janv. 2027' }),
    ).not.toBeInTheDocument()
  })

  it('shows how long my slots last, and what the duration means', async () => {
    await renderTheSection({ ...open, slotMinutes: 30 })

    expect(screen.getByRole('combobox', { name: 'Durée des créneaux' })).toHaveTextContent('30 minutes')
    expect(
      screen.getByText(
        'Le temps que vous réserve chaque rendez-vous. Chaque plage tient au moins un créneau.',
      ),
    ).toBeInTheDocument()
  })

  it('chooses slots of an hour, saved at once', async () => {
    theApi.mockResolvedValue(Response.json({ ...open, slotMinutes: 60 }))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('combobox', { name: 'Durée des créneaux' }))
    await user.click(await screen.findByRole('option', { name: '1 heure' }))

    expect(await sent()).toEqual({
      path: '/api/me/booking-page/slot-duration',
      method: 'PATCH',
      body: { minutes: 60 },
    })
    await waitFor(() => expect(myPageKept()).toEqual({ ...open, slotMinutes: 60 }))
  })

  it('lets me choose no other duration while the chosen one is being saved', async () => {
    theApi.mockReturnValue(new Promise(() => {}))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('combobox', { name: 'Durée des créneaux' }))
    await user.click(await screen.findByRole('option', { name: '1 heure' }))

    expect(screen.getByRole('combobox', { name: 'Durée des créneaux' })).toBeDisabled()
  })

  it('does not let me choose a duration when my page does not carry the link that chooses it', async () => {
    const { chooseSlotDuration: _, ...withoutTheLink } = open._links
    await renderTheSection({ ...open, _links: withoutTheLink as BookingPage['_links'] })

    expect(screen.getByRole('combobox', { name: 'Durée des créneaux' })).toBeDisabled()
  })

  it('tells a duration my windows cannot hold, leaving no rejection unhandled', async () => {
    theApi.mockResolvedValue(refusedFor('windowTooShort', { minutes: '60' }))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('combobox', { name: 'Durée des créneaux' }))
    await user.click(await screen.findByRole('option', { name: '1 heure' }))

    expect(await screen.findByText('Une plage dure au moins 60 minutes.')).toBeInTheDocument()
    expect(await rejectionsLeftUnhandled()).toEqual([])
  })

  it('offers the video call too, saved at once', async () => {
    theApi.mockResolvedValue(Response.json({ ...open, channels: ['call', 'videoCall'] }))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('checkbox', { name: 'Visio' }))

    expect(await sent()).toEqual({
      path: '/api/me/booking-page/channels',
      method: 'PATCH',
      body: { channels: ['call', 'videoCall'] },
    })
    await waitFor(() => expect(myPageKept()).toEqual({ ...open, channels: ['call', 'videoCall'] }))
  })

  it('shows my link, to copy, to preview and as a QR code to download', async () => {
    const user = await renderTheSection(open)
    const address = `${window.location.origin}/booking/${CODE}`

    expect(screen.getByRole('textbox', { name: 'Adresse de mon lien' })).toHaveValue(address)
    await user.click(screen.getByRole('button', { name: 'Copier' }))
    expect(await navigator.clipboard.readText()).toBe(address)
    expect(screen.getByRole('link', { name: 'Aperçu' })).toHaveAttribute('href', address)

    await user.click(screen.getByRole('button', { name: 'QR code' }))
    const dialog = await screen.findByRole('dialog')
    expect(
      await within(dialog).findByRole('img', { name: 'QR code de mon lien de prise de rendez-vous' }),
    ).toHaveAttribute('src', `data:image/png;base64,${btoa(address)}`)
    expect(within(dialog).getByRole('link', { name: 'Télécharger en PNG' })).toHaveAttribute('download')
  })

  it('has no link before its first opening', async () => {
    await renderTheSection(neverSet)

    expect(screen.getByText('Activez la prise de rendez-vous pour obtenir votre lien.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Changer de lien' })).not.toBeInTheDocument()
  })

  it('changes my link once I confirm the former one will no longer work', async () => {
    theApi.mockResolvedValue(Response.json({ ...open, code: 'ZyXwVuTsRqPoNmLkJiHgFe' }))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('button', { name: 'Changer de lien' }))
    const dialog = await screen.findByRole('dialog')
    expect(within(dialog).getByText(/L’ancien lien ne fonctionnera plus/)).toBeInTheDocument()
    await user.click(within(dialog).getByRole('button', { name: 'Changer de lien' }))

    expect(await sent()).toEqual({ path: '/api/me/booking-page/link', method: 'POST', body: null })
    await waitFor(() => expect(screen.getByText('Votre lien a changé.')).toBeInTheDocument())
    expect(myPageKept()).toEqual({ ...open, code: 'ZyXwVuTsRqPoNmLkJiHgFe' })
  })

  it('tells a change of my link refused, leaving no rejection unhandled', async () => {
    theApi.mockResolvedValue(refused('bookingPageWithoutLink'))
    const user = await renderTheSection(open)

    await user.click(screen.getByRole('button', { name: 'Changer de lien' }))
    const dialog = await screen.findByRole('dialog')
    await user.click(within(dialog).getByRole('button', { name: 'Changer de lien' }))

    expect(
      await screen.findByText('Activez d’abord la prise de rendez-vous pour obtenir un lien.'),
    ).toBeInTheDocument()
    expect(await rejectionsLeftUnhandled()).toEqual([])
  })
})
