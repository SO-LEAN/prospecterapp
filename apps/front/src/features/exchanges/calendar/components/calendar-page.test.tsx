import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, cleanup, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { usePreferences } from '@/shared/stores/preferences'
import { myAccountIs } from '@/test/my-account'
import { mySalesCalendarIs, type Region } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { dayOf, parseDay, periodOf, type View } from '../dates'
import type { LegendEntry } from '../legend'
import { type Calendar, type CalendarExchange, calendarQuery } from '../queries'
import { CalendarPage } from './calendar-page'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const NOW = new Date(2026, 10, 13, 10, 0)
const TODAY = parseDay('2026-11-13')

let identity = 0
const anExchange = (
  occurredAt: Date,
  exchange: Partial<CalendarExchange['exchange']> = {},
  name: string | null = 'Ada Lovelace',
  interlocutor: Partial<CalendarExchange['interlocutor']> = {},
): CalendarExchange => {
  const id = `0190a1c0-0000-7000-8000-${String(++identity).padStart(12, '0')}`
  return {
    exchange: {
      id,
      channel: 'videoCall',
      direction: 'outbound',
      occurredAt: occurredAt.toISOString(),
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
      ...exchange,
    },
    interlocutor: {
      kind: 'person',
      id: '0190a1c0-0000-7000-8000-00000000a000',
      name,
      presence: 'present',
      ...interlocutor,
    },
  }
}

const ACME = '0190a1c0-0000-7000-8000-00000000b000'

/** The organization an exchange with a contact is kept for. */
const ACME_OF_THE_CONTACT: CalendarExchange['organization'] = {
  id: ACME,
  name: 'ACME',
  _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
}

/** The URLs that the calendar asked the API for, with the period in each. They show what it read ahead. */
const periodsAsked = () =>
  theApi.mock.calls.map(([request]) => {
    const url = new URL(request instanceof Request ? request.url : String(request))
    return dayOf(new Date(url.searchParams.get('from') ?? ''))
  })

/** The pill that draws an exchange in its button: its channel's tint and its status's material. */
const thePillOf = (button: HTMLElement) => button.querySelector('[data-slot="event-pill"]')

/** The elements the page scrolls into view. The test's document lays nothing out, so it only records them. */
function theScrolledElements() {
  const scrolled: Element[] = []
  vi.spyOn(Element.prototype, 'scrollIntoView').mockImplementation(function (this: Element) {
    scrolled.push(this)
  })
  return scrolled
}

/** How the page scrolled each element into view. */
function theScrolls() {
  const scrolls: unknown[] = []
  vi.spyOn(Element.prototype, 'scrollIntoView').mockImplementation((options) => {
    scrolls.push(options)
  })
  return scrolls
}

/** What a pill of the week too narrow to read hides, so that its hour and its name can be read. */
const HIDDEN_WHEN_NARROW = '@max-[7rem]:hidden'
/** Its padding and its gaps tighten too, so that « 13h58 Ada… » fits in a readable lane. */
const TIGHT_WHEN_NARROW = ['@max-[7rem]:px-1', '@max-[7rem]:gap-0.5']

/** A pill of the month too narrow to read goes onto two lines, its name on the second. */
const WRAPPED_WHEN_NARROW = '@max-[7rem]:flex-wrap'
const ON_ITS_OWN_LINE_WHEN_NARROW = '@max-[7rem]:basis-full'

/** The « +n » under a moment may sit over the next one's first line, so it stands out from that line. */
const A_BADGE_OVER_THE_NEXT_MOMENT = ['bg-card', 'shadow-sm']

/** The width of each day's hours in the week, in pixels. The test's document lays nothing out, so it gives them. */
function theColumnsOfTheWeekAre(width: number) {
  vi.spyOn(HTMLElement.prototype, 'clientWidth', 'get').mockImplementation(function (this: HTMLElement) {
    return this.hasAttribute('data-hours') ? width : 0
  })
}

/** The columns the page observes, laid out later than they show. The test gives them their new width. */
function theObservedColumns() {
  let width = 0
  const resizes: (() => void)[] = []
  let observed = 0
  vi.spyOn(HTMLElement.prototype, 'clientWidth', 'get').mockImplementation(function (this: HTMLElement) {
    return this.hasAttribute('data-hours') ? width : 0
  })
  vi.stubGlobal(
    'ResizeObserver',
    class {
      constructor(private readonly resized: () => void) {}
      observe() {
        resizes.push(this.resized)
        observed += 1
      }
      unobserve() {}
      disconnect() {
        observed -= 1
      }
    },
  )
  return {
    resizeTo(newWidth: number) {
      width = newWidth
      for (const resized of resizes) resized()
    },
    stillObserved: () => observed,
  }
}

/** What the legend asks the URL to hide. */
const filtered = vi.fn()

/** The week's number, five working days, then a Saturday and a Sunday narrower than them. */
const NARROW_WEEKEND_COLUMNS = 'grid-cols-[2.25rem_repeat(5,minmax(0,1fr))_repeat(2,minmax(0,0.6fr))]'

/** A Saturday or a Sunday of the week, narrower than a working day. */
const NARROW_WEEKEND_COLUMN = 'flex-[0.6]'
/** A working day of the week, which shares the width left. */
const WORKING_DAY_COLUMN = 'flex-1'

const CALENDAR_LINKS = { self: { href: '/api/me/calendar', method: 'GET' } }

async function showTheCalendar(
  view: View,
  day: Date,
  items: CalendarExchange[] = [],
  hidden: LegendEntry[] = [],
  answer: Partial<Calendar> = {},
  nextMonth?: CalendarExchange[],
  region: Region = 'alsaceMoselle',
) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  queryClient.setQueryData(calendarQuery(periodOf(view, day)).queryKey, {
    items,
    toDos: [],
    late: [],
    _links: CALENDAR_LINKS,
    ...answer,
  })
  if (nextMonth) {
    queryClient.setQueryData(
      calendarQuery(periodOf('month', new Date(day.getFullYear(), day.getMonth() + 1, 1))).queryKey,
      { items: nextMonth, toDos: [], late: [], _links: CALENDAR_LINKS },
    )
  }
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient, region)
  const onShow = vi.fn()
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <CalendarPage
        view={view}
        day={day}
        onShow={onShow}
        onShowToday={onShow}
        hidden={hidden}
        onFilter={filtered}
        interlocutorSearch={() => null}
        toDoBox={() => null}
        reviseToDo={() => undefined}
      />
    </QueryClientProvider>,
  )
  return onShow
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(NOW)
  theApi.mockImplementation(async () =>
    Response.json({ items: [], toDos: [], late: [], _links: CALENDAR_LINKS }),
  )
})

afterEach(() => {
  usePreferences.setState({ schoolZones: ['B'] })
  vi.useRealTimers()
  theApi.mockReset()
  filtered.mockReset()
  vi.restoreAllMocks()
  vi.unstubAllGlobals()
  document.documentElement.style.fontSize = ''
})

describe('CalendarPage', () => {
  it("shows each exchange on its day as a pill in its channel's tint and its status's material", async () => {
    await showTheCalendar('month', TODAY, [
      anExchange(new Date(2026, 10, 13, 9, 0)),
      anExchange(new Date(2026, 10, 13, 16, 0), { channel: 'call' }),
      anExchange(new Date(2026, 10, 3, 9, 0), { status: 'done', channel: 'call' }),
      anExchange(new Date(2026, 10, 20, 10, 0), { status: 'cancelled', channel: 'meeting' }),
    ])

    const today = screen.getByRole('listitem', { name: 'vendredi 13 novembre 2026' })
    expect(
      thePillOf(within(today).getByRole('button', { name: '9h00, Visio avec Ada Lovelace, À traiter' })),
    ).toHaveClass('bg-event-video', 'border-l-destructive')
    expect(
      thePillOf(within(today).getByRole('button', { name: '16h00, Appel avec Ada Lovelace, À venir' })),
    ).toHaveClass('bg-event-call', 'text-primary-foreground')
    expect(
      thePillOf(within(today).getByRole('button', { name: '16h00, Appel avec Ada Lovelace, À venir' })),
    ).not.toHaveClass('border-l-destructive')
    expect(
      thePillOf(
        within(screen.getByRole('listitem', { name: 'mardi 3 novembre 2026' })).getByRole('button', {
          name: /Fait/,
        }),
      ),
    ).toHaveClass('bg-event-call-soft')
    expect(
      thePillOf(
        within(screen.getByRole('listitem', { name: 'vendredi 20 novembre 2026' })).getByRole('button', {
          name: /Annulé/,
        }),
      ),
    ).toHaveClass('border-dashed', 'line-through')
  })

  it("ends a name too long for its pill with an ellipsis, the whole name in its exchange's tooltip", async () => {
    await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 13, 9, 0), {}, 'Marie-Christine de La Rochefoucauld'),
    ])

    expect(screen.getByText('Marie-Christine de La Rochefoucauld')).toHaveClass('truncate')
    expect(screen.getByText('Marie-Christine de La Rochefoucauld')).not.toHaveAttribute('title')
    expect(screen.getByRole('button', { name: /9h00, Visio/ })).toHaveAttribute(
      'title',
      '9h00, Visio avec Marie-Christine de La Rochefoucauld, À traiter',
    )
  })

  it("shows in an exchange's tooltip its hour, its channel, its contact, their organization and its status", async () => {
    await showTheCalendar('week', TODAY, [
      { ...anExchange(new Date(2026, 10, 13, 16, 0)), organization: ACME_OF_THE_CONTACT },
    ])

    expect(screen.getByRole('button', { name: /16h00, Visio/ })).toHaveAttribute(
      'title',
      '16h00, Visio avec Ada Lovelace (ACME), À venir',
    )
  })

  it('stretches the button of an exchange over its slot in the grid', async () => {
    await showTheCalendar('week', TODAY, [anExchange(new Date(2026, 10, 13, 9, 0))])
    const button = screen.getByRole('button', { name: /9h00, Visio/ })

    expect(button.closest('li')).toHaveClass('grid')
    expect(button).toHaveClass('block', 'w-full', 'min-w-0')
  })

  it('keeps a pill of the month to the height of its line', async () => {
    await showTheCalendar('month', TODAY, [anExchange(new Date(2026, 10, 13, 9, 0))])

    expect(screen.getByRole('button', { name: /9h00, Visio/ })).not.toHaveClass('h-full')
  })

  it('drops the hour of a pill too narrow for it, its « À rattacher » kept whole', async () => {
    await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 13, 9, 0), { contactToAttach: true }),
    ])
    const exchange = screen.getByRole('button', { name: /9h00, Visio/ })
    const pill = thePillOf(exchange)

    expect(exchange).toHaveClass('@container')
    expect(within(pill as HTMLElement).getByText('9h00')).toHaveClass('@max-[9rem]:hidden')
    expect(within(pill as HTMLElement).getByText('À rattacher')).toHaveClass('shrink-0')
  })

  it('writes « À rattacher » in the colour of its pill, legible on its solid tint', async () => {
    await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 13, 9, 0), { contactToAttach: true }),
    ])

    expect(screen.getByText('À rattacher')).toHaveClass('text-current')
  })

  it('keeps the hour of a narrow pill without a marker', async () => {
    await showTheCalendar('week', TODAY, [anExchange(new Date(2026, 10, 13, 9, 0))])

    expect(screen.getByText('9h00')).toHaveClass('shrink-0', 'tabular-nums')
    expect(screen.getByText('9h00')).not.toHaveClass('@max-[9rem]:hidden')
  })

  it('names each family in its legend by its tint, then the public holidays and the school holidays, all shown', async () => {
    await showTheCalendar('month', TODAY)
    const legend = screen.getByRole('group', { name: 'Afficher' })

    expect(
      within(legend)
        .getAllByRole('button', { pressed: true })
        .map((entry) => [entry.textContent, entry.querySelector('[aria-hidden]')?.className]),
    ).toEqual([
      ['Rendez-vous', 'size-2 rounded-full bg-event-meeting'],
      ['Visio', 'size-2 rounded-full bg-event-video'],
      ['Appel', 'size-2 rounded-full bg-event-call'],
      ['Action à faire', 'size-2 rounded-full bg-event-todo'],
      ['Écrits', 'size-2 rounded-full bg-event-written'],
      ['Fériés', 'size-2 rounded-full bg-day-holiday'],
      ['Vacances', 'size-2 rounded-full bg-day-vacation'],
    ])
  })

  it('keys each status to its material, beside the legend', async () => {
    await showTheCalendar('month', TODAY)

    const statuses = within(screen.getByRole('list', { name: 'Statut' })).getAllByRole('listitem')
    expect(statuses.map((status) => status.textContent)).toEqual(['À venir', 'Fait', 'Manqué', 'Annulé'])
    expect(within(statuses[2] as HTMLElement).getByRole('img', { name: 'Manqué' })).toBeInTheDocument()
    expect(thePillOf(statuses[2] as HTMLElement)).toHaveClass('missed-hatching')
  })

  it('keys each school holiday zone I chose to its colour, and only those', async () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'C'] }))
    await showTheCalendar('month', TODAY)

    const zones = within(screen.getByRole('list', { name: 'Zones de vacances' })).getAllByRole('listitem')
    expect(zones.map((zone) => [zone.textContent, zone.querySelector('[aria-hidden]')?.className])).toEqual([
      ['Zone A', 'h-2 w-3 rounded-sm border-t-2 border-zone-a bg-zone-a-soft'],
      ['Zone C', 'h-2 w-3 rounded-sm border-t-2 border-zone-c bg-zone-c-soft'],
    ])
  })

  it('keys no zone when I chose none', async () => {
    act(() => usePreferences.setState({ schoolZones: [] }))
    await showTheCalendar('month', TODAY)

    expect(screen.queryByRole('list', { name: 'Zones de vacances' })).not.toBeInTheDocument()
  })

  it('keys a cancelled exchange to its dashed outline', async () => {
    await showTheCalendar('month', TODAY)

    const cancelled = within(screen.getByRole('list', { name: 'Statut' })).getAllByRole('listitem')[3]
    expect(thePillOf(cancelled as HTMLElement)).toHaveClass('border-dashed', 'line-through')
  })

  it('leaves the bands of the school holidays out when the legend hides them', async () => {
    await showTheCalendar('month', parseDay('2026-12-10'), [], ['schoolHolidays'])

    const christmasEve = screen.getByRole('listitem', { name: 'jeudi 24 décembre 2026' })
    expect(christmasEve.querySelector('[data-slot="school-holidays"]')).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Vacances' })).toHaveAttribute('aria-pressed', 'false')
  })

  it('leaves the public holidays out when the legend hides them, the weekend still grey', async () => {
    await showTheCalendar('month', parseDay('2026-12-10'), [], ['holidays'])

    expect(
      screen.getByRole('listitem', { name: 'vendredi 25 décembre 2026, vacances de Noël, zone B' }),
    ).not.toHaveClass('bg-day-holiday-soft')
    expect(
      screen.getByRole('listitem', { name: 'samedi 26 décembre 2026, week-end, vacances de Noël, zone B' }),
    ).toHaveClass('bg-day-weekend')
    expect(screen.queryByTitle('Noël')).not.toBeInTheDocument()
  })

  it('hides the family pressed in its legend', async () => {
    await showTheCalendar('month', TODAY)

    await userEvent.click(screen.getByRole('button', { name: 'Écrits' }))

    expect(filtered).toHaveBeenCalledWith(['written'])
  })

  it('leaves out the exchanges of a hidden family, its legend entry not pressed', async () => {
    await showTheCalendar(
      'month',
      TODAY,
      [
        anExchange(new Date(2026, 10, 13, 9, 0), { channel: 'email' }),
        anExchange(new Date(2026, 10, 13, 16, 0)),
      ],
      ['written'],
    )

    expect(screen.queryByRole('button', { name: /E-mail avec/ })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: /Visio avec/ })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Écrits' })).toHaveAttribute('aria-pressed', 'false')
  })

  it('greys out and strikes through a hidden family in its legend, its dot grey', async () => {
    await showTheCalendar('month', TODAY, [], ['written'])
    const written = screen.getByRole('button', { name: 'Écrits' })

    expect(written).toHaveClass('text-muted-foreground', 'line-through')
    expect(written.querySelector('[aria-hidden]')).toHaveClass('bg-muted-foreground/40')
    expect(screen.getByRole('button', { name: 'Appel' })).not.toHaveClass('line-through')
  })

  it('draws each legend entry as a rounded chip, after its small title', async () => {
    await showTheCalendar('month', TODAY)
    const legend = screen.getByRole('group', { name: 'Afficher' })

    expect(within(legend).getByText('Afficher', { selector: 'span' })).toHaveClass('text-xs', 'uppercase')
    expect(within(legend).getByRole('button', { name: 'Appel' })).toHaveClass(
      'inline-flex',
      'rounded-full',
      'border',
      'text-xs',
    )
  })

  it('shows a hidden family again when its legend entry is pressed', async () => {
    await showTheCalendar('month', TODAY, [], ['written', 'toDo'])

    await userEvent.click(screen.getByRole('button', { name: 'Écrits' }))

    expect(filtered).toHaveBeenCalledWith(['toDo'])
  })

  it('starts each week of the month with its number, before its Monday', async () => {
    await showTheCalendar('month', TODAY)

    const numbers = Array.from(document.querySelectorAll('[data-slot="week-number"]'))
    expect(numbers.map((number) => number.textContent)).toEqual(['S44', 'S45', 'S46', 'S47', 'S48', 'S49'])
    expect(numbers[3]?.nextElementSibling).toBe(
      screen.getByRole('listitem', { name: 'lundi 16 novembre 2026' }),
    )
  })

  it('shows the first three of six exchanges of a day in the month, then how many more', async () => {
    await showTheCalendar(
      'month',
      TODAY,
      [9, 10, 11, 14, 15, 16].map((hour) => anExchange(new Date(2026, 10, 17, hour, 0))),
    )

    const cell = screen.getByRole('listitem', { name: 'mardi 17 novembre 2026' })
    expect(
      within(cell)
        .getAllByRole('button', { name: /avec Ada Lovelace/ })
        .map((exchange) => exchange.getAttribute('aria-label')),
    ).toEqual([
      '9h00, Visio avec Ada Lovelace, À venir',
      '10h00, Visio avec Ada Lovelace, À venir',
      '11h00, Visio avec Ada Lovelace, À venir',
    ])
    expect(
      within(cell).getByRole('button', { name: '3 de plus le mardi 17 novembre 2026, voir la liste' }),
    ).toHaveTextContent('+3')
  })

  it('lists the whole day under its « +3 »', async () => {
    await showTheCalendar(
      'month',
      TODAY,
      [9, 10, 11, 14, 15, 16].map((hour) => anExchange(new Date(2026, 10, 17, hour, 0))),
    )

    await userEvent.click(screen.getByRole('button', { name: /3 de plus/ }))

    expect(
      within(screen.getByRole('dialog', { name: 'Mardi 17 novembre 2026' }))
        .getAllByRole('button', { name: /avec Ada Lovelace/ })
        .map((exchange) => exchange.getAttribute('aria-label')),
    ).toEqual([9, 10, 11, 14, 15, 16].map((hour) => `${hour}h00, Visio avec Ada Lovelace, À venir`))
  })

  it('leads from the list of a day to the whole day', async () => {
    const onShow = await showTheCalendar(
      'month',
      TODAY,
      [9, 10, 11, 14].map((hour) => anExchange(new Date(2026, 10, 17, hour, 0))),
    )

    await userEvent.click(screen.getByRole('button', { name: /1 de plus/ }))
    await userEvent.click(screen.getByRole('button', { name: 'Voir la journée' }))

    expect(onShow).toHaveBeenCalledWith('day', new Date(2026, 10, 17))
  })

  it('goes to the next period, read as soon as its arrow is hovered', async () => {
    const onShow = await showTheCalendar('month', TODAY)

    await userEvent.hover(screen.getByRole('button', { name: 'Suivant' }))
    await vi.waitFor(() => expect(periodsAsked()).toEqual(['2026-11-30']))
    await userEvent.click(screen.getByRole('button', { name: 'Suivant' }))

    expect(onShow).toHaveBeenCalledWith('month', new Date(2026, 11, 1))
  })

  it('reads the three days before and after a day ahead', async () => {
    await showTheCalendar('day', TODAY)

    expect(periodsAsked().sort()).toEqual([
      '2026-11-10',
      '2026-11-11',
      '2026-11-12',
      '2026-11-14',
      '2026-11-15',
      '2026-11-16',
    ])
  })

  it('changes its view and its period by the keys', async () => {
    const onShow = await showTheCalendar('week', parseDay('2026-11-20'))

    await userEvent.keyboard('j')
    await userEvent.keyboard('{ArrowLeft}')
    await userEvent.keyboard('t')
    await userEvent.click(screen.getByRole('button', { name: /Aller à une date/ }))
    act(() => screen.getByRole('button', { name: 'mardi 24 novembre 2026' }).focus())
    await userEvent.keyboard('m')

    expect(onShow.mock.calls).toEqual([
      ['day', parseDay('2026-11-20')],
      ['week', parseDay('2026-11-13')],
      ['week', TODAY],
      ['month', parseDay('2026-11-20')],
    ])
  })

  it('places an exchange of the week at its hour, the line of now on today', async () => {
    await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 12, 14, 30), { durationInMinutes: 90 }),
    ])

    const thursday = screen.getByRole('list', { name: 'jeudi 12 novembre 2026' })
    expect(
      within(thursday)
        .getByRole('button', { name: /14h30, Visio avec Ada Lovelace/ })
        .closest('li'),
    ).toHaveStyle({
      '--start': '14.5',
      '--length': '1.5',
    })
    expect(
      within(screen.getByRole('list', { name: 'vendredi 13 novembre 2026' })).getByLabelText('Maintenant'),
    ).toBeVisible()
  })

  it('says when the agenda holds no exchange', async () => {
    await showTheCalendar('agenda', TODAY)

    expect(screen.getByText('Rien sur cette période.')).toBeInTheDocument()
  })

  it('lists the days holding exchanges in the agenda, today said', async () => {
    await showTheCalendar('agenda', TODAY, [
      anExchange(new Date(2026, 10, 13, 16, 0)),
      anExchange(new Date(2026, 10, 17, 9, 0), { channel: 'call' }),
    ])

    const [today, tuesday] = screen.getAllByRole('heading', { level: 2 })
    expect(today).toHaveTextContent('Vendredi 13 novembre 2026Aujourd’hui')
    expect(tuesday).toHaveTextContent('Mardi 17 novembre 2026')
    expect(screen.getByRole('button', { name: '9h00, Appel avec Ada Lovelace, À venir' })).toBeInTheDocument()
  })

  it('scrolls the agenda to today', async () => {
    const scrolled = theScrolledElements()
    await showTheCalendar('agenda', TODAY, [
      anExchange(new Date(2026, 10, 3, 9, 0)),
      anExchange(new Date(2026, 10, 13, 16, 0)),
      anExchange(new Date(2026, 10, 17, 9, 0)),
    ])

    expect(scrolled.map((element) => element.querySelector('h2')?.textContent)).toEqual([
      'Vendredi 13 novembre 2026Aujourd’hui',
    ])
  })

  it('scrolls the agenda so that today starts at its top', async () => {
    const scrolls = theScrolls()
    await showTheCalendar('agenda', TODAY, [anExchange(new Date(2026, 10, 13, 16, 0))])

    expect(scrolls).toEqual([{ block: 'start' }])
  })

  it('scrolls the agenda to the next day holding something when today holds nothing', async () => {
    const scrolled = theScrolledElements()
    await showTheCalendar('agenda', TODAY, [
      anExchange(new Date(2026, 10, 3, 9, 0)),
      anExchange(new Date(2026, 10, 17, 9, 0)),
    ])

    expect(scrolled.map((element) => element.querySelector('h2')?.textContent)).toEqual([
      'Mardi 17 novembre 2026',
    ])
  })

  it('leaves the agenda of a month past at its start', async () => {
    const scrolled = theScrolledElements()
    await showTheCalendar('agenda', parseDay('2026-10-13'), [anExchange(new Date(2026, 9, 13, 9, 0))])

    expect(scrolled).toEqual([])
  })

  it('titles each view by its period', async () => {
    const titleOf = async (view: View) => {
      await showTheCalendar(view, TODAY)
      const title = screen.getByRole('button', { name: /Aller à une date/ }).textContent
      cleanup()
      return title
    }

    expect(await titleOf('month')).toBe('Novembre 2026Aller à une date')
    expect(await titleOf('agenda')).toBe('Novembre 2026Aller à une date')
    expect(await titleOf('week')).toBe('9 au 15 nov. 2026 · S46Aller à une date')
    expect(await titleOf('day')).toBe('Vendredi 13 novembre 2026Aller à une date')
  })

  it('shows the view pressed, goes to another, to today and to the previous period', async () => {
    const onShow = await showTheCalendar('month', parseDay('2026-12-20'))

    expect(screen.getByRole('button', { name: 'Mois' })).toHaveAttribute('aria-pressed', 'true')
    expect(screen.getByRole('button', { name: 'Mois' })).toHaveAttribute('data-variant', 'secondary')
    expect(screen.getByRole('button', { name: 'Agenda' })).toHaveAttribute('aria-pressed', 'false')
    expect(screen.getByRole('button', { name: 'Agenda' })).toHaveAttribute('data-variant', 'ghost')
    expect(screen.getByRole('heading', { level: 1, name: 'Calendrier' })).toBeInTheDocument()
    expect(screen.getByText('Mes échanges, passés et à venir, et mes actions à faire.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Agenda' }))
    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))
    await userEvent.click(screen.getByRole('button', { name: 'Précédent' }))

    expect(onShow.mock.calls).toEqual([
      ['agenda', parseDay('2026-12-20')],
      ['month', TODAY],
      ['month', parseDay('2026-11-01')],
    ])
  })

  it('heads each day of the week with its date', async () => {
    await showTheCalendar('week', TODAY)

    expect(screen.getByRole('button', { name: 'vendredi 13 novembre 2026' })).toHaveTextContent(
      /^ven\. 13 nov\.$/,
    )
  })

  it('reads the previous period as soon as its arrow has the focus', async () => {
    await showTheCalendar('week', TODAY)

    act(() => screen.getByRole('button', { name: 'Précédent' }).focus())

    await vi.waitFor(() => expect(periodsAsked()).toEqual(['2026-11-02']))
  })

  it('jumps to a day picked in a small month, browsed apart', async () => {
    const onShow = await showTheCalendar('week', TODAY)

    await userEvent.click(screen.getByRole('button', { name: /Aller à une date/ }))
    const small = screen.getByRole('dialog')
    expect(small).toHaveTextContent(/lun\.mar\.mer\.jeu\.ven\.sam\.dim\./)
    expect(within(small).getByRole('button', { name: 'vendredi 13 novembre 2026' })).toHaveAttribute(
      'aria-pressed',
      'true',
    )
    await userEvent.click(within(small).getByRole('button', { name: 'Suivant' }))
    expect(within(small).getByText('Décembre 2026')).toBeInTheDocument()
    await userEvent.click(within(small).getByRole('button', { name: 'Précédent' }))
    await userEvent.click(within(small).getByRole('button', { name: 'Précédent' }))
    await userEvent.click(within(small).getByRole('button', { name: 'mardi 6 octobre 2026' }))

    expect(onShow).toHaveBeenCalledWith('week', parseDay('2026-10-06'))
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('fades the days of the months around, marks today, opens a day by its number', async () => {
    const onShow = await showTheCalendar(
      'month',
      TODAY,
      [1, 2, 3].map((hour) => anExchange(new Date(2026, 10, 17, hour))),
    )

    expect(
      screen.getByRole('listitem', { name: 'lundi 26 octobre 2026, vacances de la Toussaint, zone B' }),
    ).toHaveClass('text-muted-foreground')
    expect(screen.getByRole('listitem', { name: 'lundi 2 novembre 2026' })).not.toHaveClass(
      'text-muted-foreground',
    )
    const tuesday = screen.getByRole('listitem', { name: 'mardi 17 novembre 2026' })
    expect(within(tuesday).queryByRole('button', { name: /de plus/ })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'vendredi 13 novembre 2026' })).toHaveClass('bg-primary')
    expect(within(tuesday).getByRole('button', { name: 'mardi 17 novembre 2026' })).not.toHaveClass(
      'bg-primary',
    )
    expect(screen.getAllByText('lun.')).toHaveLength(1)
    await userEvent.click(within(tuesday).getByRole('button', { name: 'mardi 17 novembre 2026' }))

    expect(onShow).toHaveBeenCalledWith('day', parseDay('2026-11-17'))
  })

  it('opens a day of the week by its header, not the day shown', async () => {
    const onShow = await showTheCalendar('week', TODAY)

    expect(screen.getByRole('button', { name: 'mardi 10 novembre 2026' })).toHaveTextContent('mar. 10')
    await userEvent.click(screen.getByRole('button', { name: 'mardi 10 novembre 2026' }))
    expect(onShow).toHaveBeenCalledWith('day', parseDay('2026-11-10'))
    expect(screen.getByRole('button', { name: 'vendredi 13 novembre 2026' })).toHaveClass('text-primary')
    expect(screen.getByRole('button', { name: 'mardi 10 novembre 2026' })).not.toHaveClass('text-primary')
    cleanup()

    await showTheCalendar('day', TODAY)
    expect(screen.getByRole('button', { name: 'vendredi 13 novembre 2026' })).toBeDisabled()
  })

  it('writes the hours of the grid from 1h, the line of now at its hour', async () => {
    await showTheCalendar('day', TODAY)

    const hours = within(screen.getByRole('list', { name: 'Heures' })).getAllByRole('listitem')
    expect(hours).toHaveLength(24)
    expect(hours.map((hour) => hour.textContent).slice(0, 3)).toEqual(['', '1h', '2h'])
    expect(screen.getByLabelText('Maintenant')).toHaveStyle({ '--now': '10' })
  })

  it('names an exchange with an organization by it, one with a forgotten contact as unknown', async () => {
    await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 10, 9, 0), {}, 'ACME', {
        kind: 'organization',
        id: 'acme',
        presence: null,
      }),
      anExchange(new Date(2026, 10, 11, 9, 0), { status: 'done' }, null, { presence: 'forgotten' }),
    ])

    expect(screen.getByRole('button', { name: /Visio avec ACME/ })).toBeInTheDocument()
    expect(
      screen.getByRole('button', { name: '9h00, Visio avec Interlocuteur inconnu, Fait' }),
    ).toBeInTheDocument()
  })

  it('makes a planned exchange to handle once its minute passed', async () => {
    vi.useFakeTimers({ toFake: ['Date', 'setInterval', 'clearInterval'] })
    vi.setSystemTime(new Date(2026, 10, 13, 9, 59, 30))
    await showTheCalendar('day', TODAY, [anExchange(new Date(2026, 10, 13, 10, 0))])
    expect(screen.getByRole('button', { name: /À venir/ })).toBeInTheDocument()

    act(() => vi.advanceTimersByTime(60_000))

    expect(screen.getByRole('button', { name: /À traiter/ })).toBeInTheDocument()
  })
})

describe('the time in the calendar, for an account in Strasbourg', () => {
  it('marks a public holiday of the month with its flag and its name on its soft orange', async () => {
    await showTheCalendar('month', TODAY)

    const armistice = screen.getByRole('listitem', {
      name: 'mercredi 11 novembre 2026, férié, Armistice 1918',
    })
    expect(armistice).toHaveClass('bg-day-holiday-soft')
    expect(within(armistice).getByTitle('Armistice 1918')).toHaveClass('text-day-holiday')
    expect(armistice.querySelector('svg.lucide-flag')).toBeInTheDocument()
  })

  it('greys a weekend day of the month in its warm grey', async () => {
    await showTheCalendar('month', TODAY)

    expect(screen.getByRole('listitem', { name: 'samedi 21 novembre 2026, week-end' })).toHaveClass(
      'bg-day-weekend',
    )
    expect(screen.getByRole('listitem', { name: 'vendredi 20 novembre 2026' })).not.toHaveClass(
      'bg-day-weekend',
    )
  })

  it('hatches the weekend days of the month, a working day left plain', async () => {
    await showTheCalendar('month', TODAY)

    expect(screen.getByRole('listitem', { name: 'samedi 21 novembre 2026, week-end' })).toHaveClass(
      'weekend-hatching',
    )
    expect(screen.getByRole('listitem', { name: 'vendredi 20 novembre 2026' }).className).not.toMatch(
      /hatching/,
    )
  })

  it('hatches the public holidays of the month', async () => {
    await showTheCalendar('month', TODAY)

    expect(
      screen.getByRole('listitem', { name: 'mercredi 11 novembre 2026, férié, Armistice 1918' }),
    ).toHaveClass('holiday-hatching')
  })

  it('hatches the weekend in the columns of the week', async () => {
    await showTheCalendar('week', TODAY)

    expect(screen.getByRole('list', { name: 'samedi 14 novembre 2026, week-end' })).toHaveClass(
      'weekend-hatching',
    )
  })

  it('hatches the public holidays in the columns of the week', async () => {
    await showTheCalendar('week', TODAY)

    expect(
      screen.getByRole('list', { name: 'mercredi 11 novembre 2026, férié, Armistice 1918' }),
    ).toHaveClass('holiday-hatching')
  })

  it('narrows the weekend columns of the month, an exchange planned there still shown', async () => {
    await showTheCalendar('month', TODAY, [anExchange(new Date(2026, 10, 21, 10, 0))])

    const saturday = screen.getByRole('listitem', { name: 'samedi 21 novembre 2026, week-end' })
    expect(saturday.parentElement).toHaveClass(NARROW_WEEKEND_COLUMNS)
    expect(saturday.parentElement?.previousElementSibling).toHaveClass(NARROW_WEEKEND_COLUMNS)
    expect(within(saturday).getByRole('button', { name: /10h00, Visio avec Ada Lovelace/ })).toBeVisible()
  })

  it('marks a public holiday that only Alsace-Moselle keeps', async () => {
    await showTheCalendar('month', parseDay('2027-03-10'))

    const goodFriday = screen.getByRole('listitem', {
      name: 'vendredi 26 mars 2027, férié, Vendredi saint, Alsace-Moselle',
    })
    const holiday = within(goodFriday).getByTitle('Vendredi saint · Alsace-Moselle')
    expect(holiday).toHaveClass('text-day-holiday')
    expect(within(holiday).getByText('Vendredi saint')).toBeInTheDocument()
    expect(within(holiday).getByText('Alsace-Moselle')).toBeInTheDocument()
  })

  it('leaves Good Friday out when the API answers the national public holidays, as for an account in Paris', async () => {
    await showTheCalendar('month', parseDay('2027-03-10'), [], [], {}, undefined, 'national')

    expect(screen.getByRole('listitem', { name: 'vendredi 26 mars 2027' })).not.toHaveClass(
      'bg-day-holiday-soft',
    )
    expect(screen.getByRole('listitem', { name: 'lundi 29 mars 2027, férié, Lundi de Pâques' })).toHaveClass(
      'bg-day-holiday-soft',
    )
  })

  it('runs zone B’s band in its colour at the foot of each day of its school holidays, weekends included', async () => {
    await showTheCalendar('month', parseDay('2026-12-10'))

    const theBandOf = (name: string) =>
      screen.getByRole('listitem', { name }).querySelector('[data-slot="school-holidays"]')
    expect(theBandOf('vendredi 18 décembre 2026')).not.toBeInTheDocument()
    expect(theBandOf('samedi 19 décembre 2026, week-end, vacances de Noël, zone B')).toHaveClass(
      'border-zone-b',
      'bg-zone-b-soft',
    )
    expect(theBandOf('dimanche 3 janvier 2027, week-end, vacances de Noël, zone B')).toHaveClass(
      'border-zone-b',
      'bg-zone-b-soft',
    )
  })

  it('marks the first and the last day of a zone’s school holidays on its band', async () => {
    await showTheCalendar('month', parseDay('2026-12-10'))

    const theBandOf = (name: string) =>
      screen.getByRole('listitem', { name }).querySelector('[data-slot="school-holidays"]')
    expect(theBandOf('samedi 19 décembre 2026, week-end, vacances de Noël, zone B')).toHaveClass(
      'ms-1',
      'rounded-s-sm',
      'border-s-2',
    )
    expect(theBandOf('dimanche 3 janvier 2027, week-end, vacances de Noël, zone B')).toHaveClass(
      'me-1',
      'rounded-e-sm',
      'border-e-2',
    )
    expect(theBandOf('mardi 22 décembre 2026, vacances de Noël, zone B')?.className).not.toMatch(
      /(ms|me)-1|rounded|border-(s|e)-2/,
    )
  })

  it('names the school holidays and their zone on their band, where the band starts and at the start of a week', async () => {
    await showTheCalendar('month', parseDay('2026-12-10'))

    const theBandOf = (name: string) =>
      screen.getByRole('listitem', { name }).querySelector('[data-slot="school-holidays"]')
    expect(theBandOf('samedi 19 décembre 2026, week-end, vacances de Noël, zone B')).toHaveTextContent(
      'Vacances de Noël · zone B',
    )
    expect(theBandOf('dimanche 20 décembre 2026, week-end, vacances de Noël, zone B')).toBeEmptyDOMElement()
    expect(theBandOf('lundi 21 décembre 2026, vacances de Noël, zone B')).toHaveTextContent(
      'Vacances de Noël · zone B',
    )
  })

  it('draws a band’s name above the bands of the next days, which it runs over', async () => {
    await showTheCalendar('month', parseDay('2026-12-10'))

    const band = screen
      .getByRole('listitem', { name: 'samedi 19 décembre 2026, week-end, vacances de Noël, zone B' })
      .querySelector('[data-slot="school-holidays"]')
    expect(band).not.toHaveClass('z-10')
    expect(band?.firstElementChild).toHaveClass('relative', 'z-10')
    expect(band?.firstElementChild).toHaveTextContent('Vacances de Noël · zone B')
  })

  it('gives each zone the member chose its band in its colour, on a row of its own, a gap while it is at school', async () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'B', 'C'] }))
    await showTheCalendar('month', parseDay('2027-02-10'))

    const theBandsOf = (name: string) =>
      Array.from(
        screen.getByRole('listitem', { name }).querySelectorAll('[data-slot^="school-holidays"]'),
        (band) => [
          band.getAttribute('data-slot'),
          band.textContent,
          band.className.match(/bg-zone-\w-soft/)?.[0],
        ],
      )
    expect(theBandsOf('vendredi 12 février 2027, vacances d’hiver, zone C')).toEqual([
      ['school-holidays-gap', '', undefined],
      ['school-holidays-gap', '', undefined],
      ['school-holidays', '', 'bg-zone-c-soft'],
    ])
    expect(theBandsOf('samedi 13 février 2027, week-end, vacances d’hiver, zones A et C')).toEqual([
      ['school-holidays', 'Vacances d’hiver · zone A', 'bg-zone-a-soft'],
      ['school-holidays-gap', '', undefined],
      ['school-holidays', '', 'bg-zone-c-soft'],
    ])
  })

  it('shows the two colours on a day that two zones spend on holiday', async () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'C'] }))
    await showTheCalendar('month', parseDay('2027-02-10'))

    const bands = screen
      .getByRole('listitem', { name: 'mardi 16 février 2027, vacances d’hiver, zones A et C' })
      .querySelectorAll('[data-slot="school-holidays"]')
    expect(Array.from(bands, (band) => band.className.match(/bg-zone-\w-soft/)?.[0])).toEqual([
      'bg-zone-a-soft',
      'bg-zone-c-soft',
    ])
  })

  it('keeps a public holiday on a Saturday orange, Christmas and Saint Stephen’s Day side by side', async () => {
    await showTheCalendar('month', parseDay('2026-12-10'))

    expect(
      screen.getByRole('listitem', {
        name: 'vendredi 25 décembre 2026, férié, Noël, vacances de Noël, zone B',
      }),
    ).toHaveClass('bg-day-holiday-soft')
    const saintStephen = screen.getByRole('listitem', {
      name: 'samedi 26 décembre 2026, week-end, férié, Saint-Étienne, Alsace-Moselle, vacances de Noël, zone B',
    })
    expect(saintStephen).toHaveClass('bg-day-holiday-soft')
    expect(saintStephen).not.toHaveClass('bg-day-weekend')
    expect(within(saintStephen).getByTitle('Saint-Étienne · Alsace-Moselle')).toHaveTextContent(
      'Saint-ÉtienneAlsace-Moselle',
    )
  })

  it('marks a public holiday of the week in its column, its name in its header', async () => {
    await showTheCalendar('week', TODAY)

    const name = 'mercredi 11 novembre 2026, férié, Armistice 1918'
    expect(screen.getByRole('list', { name })).toHaveClass('bg-day-holiday-soft')
    const header = screen.getByRole('button', { name }).parentElement
    expect(header).toHaveTextContent('Armistice 1918')
    expect(header).toHaveClass('bg-day-holiday-soft')
  })

  it('narrows and greys the weekend columns of the week, an exchange planned there still shown', async () => {
    await showTheCalendar('week', TODAY, [anExchange(new Date(2026, 10, 14, 10, 0))])

    const saturday = screen.getByRole('list', { name: 'samedi 14 novembre 2026, week-end' })
    expect(saturday).toHaveClass('bg-day-weekend', NARROW_WEEKEND_COLUMN)
    expect(
      screen.getByRole('button', { name: 'samedi 14 novembre 2026, week-end' }).parentElement,
    ).toHaveClass('bg-day-weekend', NARROW_WEEKEND_COLUMN)
    expect(screen.getByRole('list', { name: 'Toute la journée du samedi 14 novembre 2026' })).toHaveClass(
      NARROW_WEEKEND_COLUMN,
    )
    const friday = screen.getByRole('list', { name: 'vendredi 13 novembre 2026' })
    expect(friday).toHaveClass(WORKING_DAY_COLUMN)
    expect(friday).not.toHaveClass(NARROW_WEEKEND_COLUMN)
    expect(within(saturday).getByRole('button', { name: /10h00, Visio avec Ada Lovelace/ })).toBeVisible()
  })

  it('keeps the lanes of a narrow weekend readable, the exchanges beyond them behind a « +n »', async () => {
    theColumnsOfTheWeekAre(175)
    await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 15, 13, 58), {}, 'Ada QA'),
      anExchange(new Date(2026, 10, 15, 14, 0), {}, 'Grace Hopper'),
    ])

    const sunday = screen.getByRole('list', { name: 'dimanche 15 novembre 2026, week-end' })
    const ada = within(sunday).getByRole('button', { name: /13h58, Visio avec Ada QA/ }).parentElement
    expect(ada).toHaveStyle({ '--lanes': '1' })
    expect(within(sunday).queryByRole('button', { name: /Grace Hopper/ })).not.toBeInTheDocument()
    const more = within(sunday).getByRole('button', {
      name: '1 de plus le dimanche 15 novembre 2026, voir la liste',
    })
    expect(more.parentElement).toHaveStyle({ '--start': '14.5', '--lane': '0', '--lanes': '1' })
    expect(more).toHaveClass(...A_BADGE_OVER_THE_NEXT_MOMENT)

    await userEvent.click(more)

    expect(
      within(screen.getByRole('dialog', { name: 'Dimanche 15 novembre 2026' }))
        .getAllByRole('button', { name: /Visio avec/ })
        .map((exchange) => exchange.getAttribute('aria-label')),
    ).toEqual(['13h58, Visio avec Ada QA, À venir', '14h00, Visio avec Grace Hopper, À venir'])
  })

  it('leads from a crowded moment of the week to its whole day', async () => {
    theColumnsOfTheWeekAre(100)
    const onShow = await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 15, 13, 58)),
      anExchange(new Date(2026, 10, 15, 14, 0)),
    ])

    await userEvent.click(screen.getByRole('button', { name: /1 de plus le dimanche 15 novembre 2026/ }))
    await userEvent.click(screen.getByRole('button', { name: 'Voir la journée' }))

    expect(onShow).toHaveBeenCalledWith('day', new Date(2026, 10, 15))
  })

  it('drops the channel’s icon and the status’s mark of a pill too narrow in the week, never its hour or its name', async () => {
    await showTheCalendar('week', TODAY, [anExchange(new Date(2026, 10, 15, 13, 58), {}, 'Ada QA')])

    const pill = thePillOf(screen.getByRole('button', { name: /13h58, Visio avec Ada QA/ }))
    expect(pill).toHaveClass(...TIGHT_WHEN_NARROW)
    expect(pill?.querySelector('svg.lucide-video')).toHaveClass(HIDDEN_WHEN_NARROW)
    expect(within(pill as HTMLElement).getByRole('img', { name: 'À venir' })).toHaveClass(HIDDEN_WHEN_NARROW)
    expect(within(pill as HTMLElement).getByText('13h58')).not.toHaveClass(HIDDEN_WHEN_NARROW)
    expect(within(pill as HTMLElement).getByText('Ada QA')).not.toHaveClass(HIDDEN_WHEN_NARROW)
  })

  it('wraps the name of a pill too narrow in the month under its hour, its marks kept', async () => {
    await showTheCalendar('month', TODAY, [anExchange(new Date(2026, 10, 22, 13, 58), {}, 'Ada QA')])

    const pill = thePillOf(screen.getByRole('button', { name: /13h58, Visio avec Ada QA/ })) as HTMLElement
    expect(pill).toHaveClass(WRAPPED_WHEN_NARROW)
    expect(within(pill).getByText('Ada QA')).toHaveClass(ON_ITS_OWN_LINE_WHEN_NARROW)
    expect(pill.querySelector('svg.lucide-video')).not.toHaveClass(HIDDEN_WHEN_NARROW)
    expect(within(pill).getByRole('img', { name: 'À venir' })).not.toHaveClass(HIDDEN_WHEN_NARROW)
  })

  it('gives a weekend day alone in the day view the whole width', async () => {
    await showTheCalendar('day', parseDay('2026-11-15'))

    const sunday = screen.getByRole('list', { name: 'dimanche 15 novembre 2026, week-end' })
    expect(sunday).toHaveClass('bg-day-weekend', WORKING_DAY_COLUMN)
    expect(sunday).not.toHaveClass(NARROW_WEEKEND_COLUMN)
  })

  it('keeps a lane readable in the member’s own font size', async () => {
    document.documentElement.style.fontSize = '20px'
    theColumnsOfTheWeekAre(200)
    await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 15, 13, 58), {}, 'Ada QA'),
      anExchange(new Date(2026, 10, 15, 14, 0), {}, 'Grace Hopper'),
    ])

    const sunday = screen.getByRole('list', { name: 'dimanche 15 novembre 2026, week-end' })
    expect(within(sunday).queryByRole('button', { name: /Grace Hopper/ })).not.toBeInTheDocument()
  })

  it('stops observing the columns once the calendar is gone', async () => {
    const columns = theObservedColumns()
    await showTheCalendar('week', TODAY)
    expect(columns.stillObserved()).toBe(7)

    cleanup()

    expect(columns.stillObserved()).toBe(0)
  })

  it('fits the lanes again once a column is laid out', async () => {
    const columns = theObservedColumns()
    await showTheCalendar('week', TODAY, [
      anExchange(new Date(2026, 10, 15, 13, 58), {}, 'Ada QA'),
      anExchange(new Date(2026, 10, 15, 14, 0), {}, 'Grace Hopper'),
    ])
    const sunday = screen.getByRole('list', { name: 'dimanche 15 novembre 2026, week-end' })
    expect(within(sunday).getByRole('button', { name: /Grace Hopper/ })).toBeInTheDocument()

    act(() => columns.resizeTo(100))

    expect(within(sunday).queryByRole('button', { name: /Grace Hopper/ })).not.toBeInTheDocument()
    expect(
      within(sunday).getByRole('button', { name: /1 de plus le dimanche 15 novembre 2026/ }),
    ).toBeVisible()
  })

  it('lists a crowded moment of the day without leading to the day it already shows', async () => {
    theColumnsOfTheWeekAre(100)
    await showTheCalendar('day', TODAY, [
      anExchange(new Date(2026, 10, 13, 13, 58)),
      anExchange(new Date(2026, 10, 13, 14, 0)),
    ])

    await userEvent.click(screen.getByRole('button', { name: /1 de plus le vendredi 13 novembre 2026/ }))

    const moment = screen.getByRole('dialog', { name: 'Vendredi 13 novembre 2026' })
    expect(within(moment).getAllByRole('button', { name: /Visio avec Ada Lovelace/ })).toHaveLength(2)
    expect(within(moment).queryByRole('button', { name: 'Voir la journée' })).not.toBeInTheDocument()
  })

  it('runs zone B’s band of school holidays, in its colour, at the foot of each day’s header in the week', async () => {
    await showTheCalendar('week', parseDay('2026-12-16'))

    const theBandOf = (name: string) =>
      screen.getByRole('button', { name }).parentElement?.querySelector('[data-slot="school-holidays"]')
    expect(theBandOf('vendredi 18 décembre 2026')).not.toBeInTheDocument()
    expect(theBandOf('samedi 19 décembre 2026, week-end, vacances de Noël, zone B')).toHaveClass(
      'bg-zone-b-soft',
    )
  })

  it('names the school holidays on their band from the first day of the week', async () => {
    await showTheCalendar('week', parseDay('2026-12-23'))

    expect(
      screen
        .getByRole('button', { name: 'lundi 21 décembre 2026, vacances de Noël, zone B' })
        .parentElement?.querySelector('[data-slot="school-holidays"]'),
    ).toHaveTextContent('Vacances de Noël · zone B')
    expect(
      screen
        .getByRole('button', { name: 'mardi 22 décembre 2026, vacances de Noël, zone B' })
        .parentElement?.querySelector('[data-slot="school-holidays"]'),
    ).toBeEmptyDOMElement()
  })

  it('moves the line of now on as time goes by', async () => {
    vi.useFakeTimers({ toFake: ['Date', 'setInterval', 'clearInterval'] })
    vi.setSystemTime(NOW)
    await showTheCalendar('day', TODAY)

    act(() => vi.advanceTimersByTime(30 * 60_000))

    expect(screen.getByLabelText('Maintenant')).toHaveStyle({ '--now': '10.5' })
  })
})

/** An hour of the grid, in pixels. The test's document lays nothing out, so it gives the height of the 24 hours. */
const AN_HOUR = 48
const IN_THE_EVENING = 20 * AN_HOUR

type Shown = { view: View; day: Date }

type Browsing = {
  opened: Shown
  readsThePeriodLater: boolean
  /** Receives each period the page asks for, when the route reads it later. */
  onAsk: (asked: Shown) => void
  /** Receives what shows a period, for the test to show the asked one once it is read. */
  lendTheShow: (show: (shown: Shown) => void) => void
}

/** The calendar as its route shows it. */
function Browsed({ opened, readsThePeriodLater, onAsk, lendTheShow }: Browsing) {
  const [shown, setShown] = useState(opened)
  lendTheShow(setShown)
  const showOrWait = (view: View, day: Date) => {
    if (readsThePeriodLater) onAsk({ view, day })
    else setShown({ view, day })
  }
  return (
    <CalendarPage
      view={shown.view}
      day={shown.day}
      onShow={showOrWait}
      onShowToday={showOrWait}
      hidden={[]}
      onFilter={filtered}
      interlocutorSearch={() => null}
      toDoBox={() => null}
      reviseToDo={() => undefined}
    />
  )
}

/**
 * The calendar as its route shows it: each view and day the page asks for is then shown. A route that reads the
 * period later shows it only once the test says the period is read.
 */
async function browseTheCalendar(view: View, day: Date, { readsThePeriodLater = false } = {}) {
  vi.spyOn(Element.prototype, 'scrollHeight', 'get').mockReturnValue(24 * AN_HOUR)
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  let asked: Shown | undefined
  let show: (shown: Shown) => void = () => undefined
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <Browsed
        opened={{ view, day }}
        readsThePeriodLater={readsThePeriodLater}
        onAsk={(period) => {
          asked = period
        }}
        lendTheShow={(showing) => {
          show = showing
        }}
      />
    </QueryClientProvider>,
  )
  await screen.findByRole('button', { name: 'Aujourd’hui' })
  return {
    thePeriodIsRead: () =>
      act(() => {
        if (asked) show(asked)
      }),
  }
}

/** The hours, the only part of the grid that scrolls. */
async function theScrolledHours() {
  const hours = (await screen.findByRole('list', { name: 'Heures' })).parentElement?.parentElement
  if (!hours) throw new Error('The grid shows no hours.')
  return hours
}

/** While the route reads a period, it hides the page, and the browser forgets how far its hours were scrolled. */
async function theBrowserDropsTheScrollOfTheHiddenGrid() {
  ;(await theScrolledHours()).scrollTop = 0
}

describe('scrolling to now', () => {
  it('scrolls the week to an hour before now when the member asks for today', async () => {
    await browseTheCalendar('week', parseDay('2026-10-20'))
    ;(await theScrolledHours()).scrollTop = IN_THE_EVENING

    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))

    await screen.findByText('9 au 15 nov. 2026 · S46')
    expect((await theScrolledHours()).scrollTop).toBe(9 * AN_HOUR)
  })

  it('scrolls to now once today’s week is read, though its grid was hidden meanwhile', async () => {
    const route = await browseTheCalendar('week', parseDay('2026-10-20'), { readsThePeriodLater: true })

    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))
    await theBrowserDropsTheScrollOfTheHiddenGrid()
    route.thePeriodIsRead()

    await screen.findByText('9 au 15 nov. 2026 · S46')
    expect((await theScrolledHours()).scrollTop).toBe(9 * AN_HOUR)
  })

  it('scrolls the day to an hour before now when the member presses T', async () => {
    await browseTheCalendar('day', parseDay('2026-10-20'))
    ;(await theScrolledHours()).scrollTop = IN_THE_EVENING

    await userEvent.keyboard('t')

    await screen.findByText('Vendredi 13 novembre 2026')
    expect((await theScrolledHours()).scrollTop).toBe(9 * AN_HOUR)
  })

  it('scrolls back to an hour before now each time the member asks for today on the current week', async () => {
    await browseTheCalendar('week', TODAY)
    ;(await theScrolledHours()).scrollTop = IN_THE_EVENING
    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))
    expect((await theScrolledHours()).scrollTop).toBe(9 * AN_HOUR)
    ;(await theScrolledHours()).scrollTop = IN_THE_EVENING

    await userEvent.keyboard('t')

    expect((await theScrolledHours()).scrollTop).toBe(9 * AN_HOUR)
  })

  it('opens the week on the working day once today was asked in another view', async () => {
    await browseTheCalendar('month', parseDay('2026-10-20'))
    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))
    await screen.findByText('Novembre 2026')

    await userEvent.click(screen.getByRole('button', { name: 'Semaine' }))

    expect((await theScrolledHours()).scrollTop).toBe(8 * AN_HOUR)
  })

  it('keeps the position of the hours on the next week', async () => {
    await browseTheCalendar('week', TODAY)
    ;(await theScrolledHours()).scrollTop = IN_THE_EVENING

    await userEvent.click(screen.getByRole('button', { name: 'Suivant' }))

    await screen.findByText('16 au 22 nov. 2026 · S47')
    expect((await theScrolledHours()).scrollTop).toBe(IN_THE_EVENING)
  })

  it('keeps the position of the hours back on the current week, once today was shown', async () => {
    await browseTheCalendar('week', TODAY)
    await userEvent.click(screen.getByRole('button', { name: 'Aujourd’hui' }))
    await userEvent.click(screen.getByRole('button', { name: 'Suivant' }))
    await screen.findByText('16 au 22 nov. 2026 · S47')
    ;(await theScrolledHours()).scrollTop = IN_THE_EVENING

    await userEvent.click(screen.getByRole('button', { name: 'Précédent' }))

    await screen.findByText('9 au 15 nov. 2026 · S46')
    expect((await theScrolledHours()).scrollTop).toBe(IN_THE_EVENING)
  })
})

describe('the month’s summary and « À surveiller »', () => {
  it('sums up the month with the numbers of the calendar’s answer, not the exchanges it shows', async () => {
    await showTheCalendar('month', TODAY, [anExchange(new Date(2026, 10, 17, 9, 0))], [], {
      month: { month: '2026-11', exchanges: 11, upcoming: 2 },
    })

    expect(screen.getByText('11 échanges · 2 à venir · 1 jour férié')).toBeInTheDocument()
  })

  it('flags once an exchange on a Sunday that the shown month and the next both read', async () => {
    const onSunday6 = anExchange(new Date(2026, 11, 6, 10, 0), { channel: 'meeting' })
    await showTheCalendar('month', TODAY, [onSunday6], [], {}, [onSunday6])
    const watched = screen.getByRole('region', { name: 'À surveiller' })

    expect(
      within(watched).getAllByRole('button', { name: 'dim. 6 déc. un rendez-vous tombe un dimanche.' }),
    ).toHaveLength(1)
  })

  it('sums up the month and watches over it in the agenda too', async () => {
    await showTheCalendar('agenda', TODAY, [], [], { month: { month: '2026-11', exchanges: 3, upcoming: 1 } })

    expect(screen.getByText('3 échanges · 1 à venir · 1 jour férié')).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'À surveiller' })).toBeInTheDocument()
  })

  it('watches over nothing in a week', async () => {
    await showTheCalendar('week', TODAY)

    expect(screen.queryByRole('region', { name: 'À surveiller' })).not.toBeInTheDocument()
  })
})
