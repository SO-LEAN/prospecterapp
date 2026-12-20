import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Account } from '@/features/account/mutations'
import { mySalesCalendarFor } from '@/test/my-sales-calendar'
import { renderTheSpaAt } from '@/test/render-the-spa'

/** The calendar on the SPA's routes. The URL holds its view and its day, and the back button goes back through them. */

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

const me: Account = {
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: {
    legalIdentity: { corporateName: 'Babbage & Co' },
    address: { street: null, postalCode: '57000', city: 'Metz', country: 'FR' },
  },
  twoFactorRequired: false,
  _links: { self: { href: '/api/me', method: 'GET' } },
}

const A_DAY = '2026-11-16'

/** A call planned on a Sunday, which the exchange's panel opens by its id. */
const SUNDAY_CALL = '0190a1c0-0000-7000-8000-000000000013'

/** The API serves my account, no connection, and an empty calendar for any period. */
function theApiAnswersAnEmptyCalendar() {
  theApi.mockImplementation(async (input) => {
    const { pathname } = new URL(input instanceof Request ? input.url : String(input))
    const self = { self: { href: pathname, method: 'GET' } }
    const answers: Record<string, unknown> = {
      '/api/me': me,
      '/api/me/connections': { connections: [], _links: self },
    }
    return Response.json(
      answers[pathname] ?? { items: [], toDos: [], contactsToAttach: [], late: [], _links: self },
    )
  })
}

/** Good Friday 2030, the only public holiday the API answers for a year the tests' sales calendar does not hold. */
const GOOD_FRIDAY_2030 = { day: '2030-04-19', holiday: 'goodFriday', regional: true }

const yearOf = (input: Parameters<typeof globalThis.fetch>[0]) =>
  Number(new URL(input instanceof Request ? input.url : String(input)).searchParams.get('year'))

const isMySalesCalendar = (input: Parameters<typeof globalThis.fetch>[0]) =>
  new URL(input instanceof Request ? input.url : String(input)).pathname === '/api/me/sales-calendar'

/** The API also serves my sales calendar for any year, Good Friday 2030 included. */
function theApiAnswersMySalesCalendar() {
  const others = theApi.getMockImplementation()
  theApi.mockImplementation(async (input, init) => {
    if (!isMySalesCalendar(input)) return (others as typeof globalThis.fetch)(input, init)
    const year = yearOf(input)
    const answer = mySalesCalendarFor(year)
    return Response.json(year === 2030 ? { ...answer, publicHolidays: [GOOD_FRIDAY_2030] } : answer)
  })
}

/** How many times the SPA asked the API for a year of my sales calendar. */
const timesMySalesCalendarAsked = () => theApi.mock.calls.filter(([input]) => isMySalesCalendar(input)).length

/** The years of my sales calendar the SPA asked the API for, in order. */
const yearsOfTheSalesCalendarAsked = () =>
  [
    ...new Set(
      theApi.mock.calls.filter(([input]) => isMySalesCalendar(input)).map(([input]) => yearOf(input)),
    ),
  ].sort()

/** A call I planned with Ada Lovelace at that moment. */
function aCallAt(moment: Date) {
  const id = `0190a1c0-0000-7000-8000-${String(moment.getTime()).padStart(12, '0')}`
  return {
    exchange: {
      id,
      channel: 'call',
      direction: 'outbound',
      occurredAt: moment.toISOString(),
      status: 'planned',
      durationInMinutes: 30,
      textFlagged: false,
      textToRedact: false,
      toRedact: false,
      organizationIds: [],
      attachmentCount: 0,
      contactToAttach: false,
      bookedByLink: false,
      createdByAnAI: false,
      _links: { self: { href: `/api/exchanges/${id}`, method: 'GET' } },
    },
    interlocutor: { kind: 'person', id: `${id}a`, name: 'Ada Lovelace', presence: 'present' },
  }
}

/** The API serves my calls planned at these moments, each in the calendar periods that hold it. */
function theApiAnswersCallsAt(...moments: Date[]) {
  const answerOtherwise = theApi.getMockImplementation()
  theApi.mockImplementation(async (input, init) => {
    const { pathname, searchParams } = new URL(input instanceof Request ? input.url : String(input))
    if (pathname !== '/api/me/calendar') return answerOtherwise?.(input, init) ?? Response.json({})
    const from = new Date(searchParams.get('from') ?? '')
    const to = new Date(searchParams.get('to') ?? '')
    return Response.json({
      items: moments.filter((moment) => from <= moment && moment < to).map(aCallAt),
      toDos: [],
      contactsToAttach: [],
      late: [],
      _links: { self: { href: pathname, method: 'GET' } },
    })
  })
}

/** The page scrolled to its top. */
const THE_PAGE_TOP = 0

/**
 * What the screen shows at its top: the element the page last scrolled into view, or the position the page last
 * scrolled to. The test's document lays nothing out, so it follows the scrolls the page asks for.
 */
function theScreenTop() {
  let top: Element | number = THE_PAGE_TOP
  vi.spyOn(Element.prototype, 'scrollIntoView').mockImplementation(function (this: Element) {
    top = this
  })
  vi.spyOn(window, 'scrollTo').mockImplementation((options?: ScrollToOptions | number) => {
    top = typeof options === 'object' ? (options.top ?? THE_PAGE_TOP) : THE_PAGE_TOP
  })
  return () => top
}

/** The member scrolls the page down. The browser then says so, and the router remembers where the page was. */
function theMemberScrollsThePageTo(position: number) {
  window.scrollTo({ top: position })
  window.scrollY = position
  document.dispatchEvent(new Event('scroll'))
}

/** A day's box in the agenda, found by its heading. */
async function theAgendaDay(heading: string) {
  const day = (await screen.findByRole('heading', { name: heading })).parentElement
  if (!day) throw new Error(`The agenda shows no ${heading}.`)
  return day
}

/** Waits until the router has rendered the page, which it does once the last request is answered. */
const theRouterSettles = () => new Promise((settled) => setTimeout(settled, 100))

const TODAY = new Date(2026, 10, 18, 10, 0)

/** An hour of the grid, in pixels. The test's document lays nothing out, so it gives the height of the 24 hours. */
const AN_HOUR = 48
const IN_THE_EVENING = 20 * AN_HOUR

/** The hours, the only part of the grid that scrolls. */
async function theScrolledHours() {
  const hours = (await screen.findByRole('list', { name: 'Heures' })).parentElement?.parentElement
  if (!hours) throw new Error('The grid shows no hours.')
  return hours
}

/** The member scrolls the hours. The browser then says so, and the router remembers where they were. */
function theMemberScrolls(hours: HTMLElement, to: number) {
  hours.scrollTop = to
  hours.dispatchEvent(new Event('scroll'))
}

describe('the calendar in the URL', () => {
  beforeEach(theApiAnswersAnEmptyCalendar)

  afterEach(() => {
    theApi.mockReset()
    vi.restoreAllMocks()
    window.scrollY = THE_PAGE_TOP
  })

  it('writes the view chosen by its key in the URL, the back button returning to the former one', async () => {
    const router = await renderTheSpaAt(`/calendar?view=day&date=${A_DAY}`)
    await screen.findByRole('heading', { name: 'Calendrier' })

    await userEvent.keyboard('m')

    await vi.waitFor(() => expect(router.state.location.search).toEqual({ view: 'month', date: A_DAY }))
    router.history.back()
    await vi.waitFor(() => expect(router.state.location.search).toEqual({ view: 'day', date: A_DAY }))
  })

  it('reads my sales calendar around today before it shows a page, and around the day the calendar shows', async () => {
    theApiAnswersMySalesCalendar()

    await renderTheSpaAt('/calendar?view=month&date=2030-04-10', { mySalesCalendarRead: false })

    expect(
      screen.getByRole('listitem', { name: 'vendredi 19 avril 2030, férié, Vendredi saint, Alsace-Moselle' }),
    ).toBeInTheDocument()
    expect(yearsOfTheSalesCalendarAsked()).toEqual([2025, 2026, 2027, 2029, 2030, 2031])
  })

  it('shows the calendar, its weekends alone, when the API fails to answer my sales calendar', async () => {
    const others = theApi.getMockImplementation() as typeof globalThis.fetch
    theApi.mockImplementation(async (input, init) =>
      isMySalesCalendar(input)
        ? Response.json({ title: 'Service Unavailable' }, { status: 503 })
        : others(input, init),
    )

    await renderTheSpaAt('/calendar?view=month&date=2026-12-10', { mySalesCalendarRead: false })

    expect(screen.getByRole('listitem', { name: 'vendredi 25 décembre 2026' })).toBeInTheDocument()
    expect(screen.getByRole('listitem', { name: 'samedi 26 décembre 2026, week-end' })).toBeInTheDocument()
    expect(timesMySalesCalendarAsked()).toBe(3)
  })

  it('shows the public holidays of my account’s region, Alsace-Moselle for Metz', async () => {
    await renderTheSpaAt('/calendar?view=month&date=2027-03-10')

    expect(
      await screen.findByRole('listitem', {
        name: 'vendredi 26 mars 2027, férié, Vendredi saint, Alsace-Moselle',
      }),
    ).toBeInTheDocument()
  })

  it('writes the families the legend hides in the URL', async () => {
    const router = await renderTheSpaAt(`/calendar?view=month&date=${A_DAY}`)
    await screen.findByRole('heading', { name: 'Calendrier' })

    await userEvent.click(screen.getByRole('button', { name: 'Écrits' }))

    await vi.waitFor(() =>
      expect(router.state.location.search).toEqual({ view: 'month', date: A_DAY, hide: ['written'] }),
    )
    expect(screen.getByRole('button', { name: 'Écrits' })).toHaveAttribute('aria-pressed', 'false')
  })

  it('keeps what the legend hides when the view changes', async () => {
    const router = await renderTheSpaAt(
      `/calendar?view=day&date=${A_DAY}&hide=${encodeURIComponent('["toDo"]')}`,
    )
    await screen.findByRole('heading', { name: 'Calendrier' })

    await userEvent.keyboard('m')

    await vi.waitFor(() =>
      expect(router.state.location.search).toEqual({ view: 'month', date: A_DAY, hide: ['toDo'] }),
    )
  })
  it('scrolls the hours to an hour before now when today is asked from a week scrolled to the evening', async () => {
    vi.setSystemTime(new Date(2026, 10, 18, 10, 0))
    vi.spyOn(Element.prototype, 'scrollHeight', 'get').mockReturnValue(24 * AN_HOUR)
    await renderTheSpaAt('/calendar?view=week&date=2026-10-20')
    theMemberScrolls(await theScrolledHours(), IN_THE_EVENING)

    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))

    await screen.findByText('16 au 22 nov. 2026 · S47')
    expect((await theScrolledHours()).scrollTop).toBe(9 * AN_HOUR)
  })

  it('opens the agenda on today when the member comes from the month', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(new Date(2026, 10, 10, 11, 0), new Date(2026, 10, 18, 11, 0))
    const shownFirst = theScreenTop()
    await renderTheSpaAt('/calendar?view=month&date=2026-11-18')

    await userEvent.click(await screen.findByRole('button', { name: 'Agenda' }))

    const today = await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    expect(shownFirst()).toBe(today)
    expect(screen.getByRole('heading', { name: 'Mardi 10 novembre 2026' })).toBeInTheDocument()
  })

  it('opens the agenda on today when the URL opens it', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(new Date(2026, 10, 10, 11, 0), new Date(2026, 10, 18, 11, 0))
    const shownFirst = theScreenTop()

    await renderTheSpaAt('/calendar?view=agenda&date=2026-11-18')

    const today = await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    expect(shownFirst()).toBe(today)
  })

  it('opens the agenda on the next day that holds something when today holds nothing', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(new Date(2026, 10, 10, 11, 0), new Date(2026, 10, 20, 11, 0))
    const shownFirst = theScreenTop()

    await renderTheSpaAt('/calendar?view=agenda&date=2026-11-18')

    const friday = await theAgendaDay('Vendredi 20 novembre 2026')
    await theRouterSettles()
    expect(shownFirst()).toBe(friday)
  })

  it('starts the agenda of the next month at its first day', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(
      new Date(2026, 10, 18, 11, 0),
      new Date(2026, 11, 3, 11, 0),
      new Date(2026, 11, 10, 11, 0),
    )
    const shownFirst = theScreenTop()
    await renderTheSpaAt('/calendar?view=agenda&date=2026-11-18')
    await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')

    await userEvent.click(screen.getByRole('button', { name: 'Suivant' }))

    await theAgendaDay('Jeudi 3 décembre 2026')
    await theRouterSettles()
    expect(shownFirst()).toBe(THE_PAGE_TOP)
  })

  it('opens the agenda on today again when the member comes back from the next month', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(
      new Date(2026, 10, 10, 11, 0),
      new Date(2026, 10, 18, 11, 0),
      new Date(2026, 11, 3, 11, 0),
    )
    const shownFirst = theScreenTop()
    await renderTheSpaAt('/calendar?view=agenda&date=2026-11-18')
    await userEvent.click(await screen.findByRole('button', { name: 'Suivant' }))
    await theAgendaDay('Jeudi 3 décembre 2026')

    await userEvent.click(screen.getByRole('button', { name: 'Précédent' }))

    const today = await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    expect(shownFirst()).toBe(today)
  })

  it('puts the agenda back where the member left it when they go back to it', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(
      new Date(2026, 10, 10, 11, 0),
      new Date(2026, 10, 18, 11, 0),
      new Date(2026, 11, 3, 11, 0),
    )
    const shownFirst = theScreenTop()
    const router = await renderTheSpaAt('/calendar?view=agenda&date=2026-11-18')
    await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    theMemberScrollsThePageTo(1200)
    await userEvent.click(screen.getByRole('button', { name: 'Suivant' }))
    await theAgendaDay('Jeudi 3 décembre 2026')
    await theRouterSettles()

    router.history.back()

    await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    expect(shownFirst()).toBe(1200)
  })

  it('shows today once a month, and leaves the page to the router when the legend changes', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(new Date(2026, 10, 10, 11, 0), new Date(2026, 10, 18, 11, 0))
    const shownFirst = theScreenTop()
    await renderTheSpaAt('/calendar?view=month&date=2026-11-18')
    await userEvent.click(await screen.findByRole('button', { name: 'Agenda' }))
    await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()

    await userEvent.click(screen.getByRole('button', { name: 'Écrits' }))

    await theRouterSettles()
    expect(shownFirst()).toBe(THE_PAGE_TOP)
  })

  it('opens the agenda on today when the member asks for today from the next month', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(
      new Date(2026, 10, 10, 11, 0),
      new Date(2026, 10, 18, 11, 0),
      new Date(2026, 11, 3, 11, 0),
    )
    const shownFirst = theScreenTop()
    await renderTheSpaAt('/calendar?view=agenda&date=2026-12-03')
    await theAgendaDay('Jeudi 3 décembre 2026')
    await theRouterSettles()
    theMemberScrollsThePageTo(300)

    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))

    const today = await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    expect(shownFirst()).toBe(today)
  })

  it('brings today back when the member asks for today after scrolling the agenda of the current month', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(new Date(2026, 10, 10, 11, 0), new Date(2026, 10, 18, 11, 0))
    const shownFirst = theScreenTop()
    await renderTheSpaAt('/calendar?view=agenda&date=2026-11-18')
    const today = await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    theMemberScrollsThePageTo(1200)

    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))

    await theRouterSettles()
    expect(shownFirst()).toBe(today)
  })

  it('puts the agenda back where the member left it when they go back to it after asking for today', async () => {
    vi.setSystemTime(TODAY)
    theApiAnswersCallsAt(
      new Date(2026, 10, 10, 11, 0),
      new Date(2026, 10, 18, 11, 0),
      new Date(2026, 11, 3, 11, 0),
    )
    const shownFirst = theScreenTop()
    const router = await renderTheSpaAt('/calendar?view=agenda&date=2026-11-18')
    await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))
    await theRouterSettles()
    theMemberScrollsThePageTo(1200)
    await userEvent.click(screen.getByRole('button', { name: 'Suivant' }))
    await theAgendaDay('Jeudi 3 décembre 2026')
    await theRouterSettles()

    router.history.back()

    await theAgendaDay('Mercredi 18 novembre 2026Aujourd’hui')
    await theRouterSettles()
    expect(shownFirst()).toBe(1200)
  })

  it('shows every entry of the legend when the URL hides something the legend does not name', async () => {
    await renderTheSpaAt(`/calendar?view=month&date=${A_DAY}&hide=${encodeURIComponent('["nothing"]')}`)
    const legend = await screen.findByRole('group', { name: 'Afficher' })

    expect(within(legend).getAllByRole('button', { pressed: true })).toHaveLength(7)
  })

  it('opens from « À surveiller » a call that falls on a Sunday of the next month', async () => {
    vi.setSystemTime(TODAY)
    const onASunday = new Date(2026, 11, 13, 10, 0)
    const call = aCallAt(onASunday)
    call.exchange.id = SUNDAY_CALL
    const answerOtherwise = theApi.getMockImplementation()
    theApi.mockImplementation(async (input, init) => {
      const { searchParams } = new URL(input instanceof Request ? input.url : String(input))
      const holdsTheSunday = new Date(searchParams.get('to') ?? '') > onASunday
      if (!holdsTheSunday) return answerOtherwise?.(input, init) ?? Response.json({})
      return Response.json({
        items: [call],
        toDos: [],
        late: [],
        _links: { self: { href: '/', method: 'GET' } },
      })
    })
    const router = await renderTheSpaAt(`/calendar?view=month&date=${A_DAY}`)
    const watched = await screen.findByRole('region', { name: 'À surveiller' })

    await userEvent.click(
      await within(watched).findByRole('button', { name: 'dim. 13 déc. un appel tombe un dimanche.' }),
    )

    await vi.waitFor(() =>
      expect(router.state.location.search).toEqual({
        view: 'month',
        date: A_DAY,
        exchange: SUNDAY_CALL,
      }),
    )
  })
})
