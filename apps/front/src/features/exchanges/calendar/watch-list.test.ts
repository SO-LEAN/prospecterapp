import { describe, expect, it } from 'vitest'
import type { Channel } from '@/shared/ui/event/channel'
import { THE_SALES_CALENDAR_IN_PARIS, THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { dayOf, parseDay } from './dates'
import { type ExchangeToWatch, type WatchLine, watchListOf } from './watch-list'

const NOVEMBER = parseDay('2026-11-01')
const ON_17_NOVEMBER = new Date('2026-11-17T09:00:00+01:00')

const planned = (id: string, occurredAt: string, channel: Channel = 'meeting'): ExchangeToWatch => ({
  exchange: { id, channel, status: 'planned', occurredAt },
})

const watched = (exchanges: ExchangeToWatch[], zones: ('A' | 'B' | 'C')[] = []) =>
  watchListOf({
    month: NOVEMBER,
    now: ON_17_NOVEMBER,
    exchanges,
    calendar: THE_SALES_CALENDAR_IN_PARIS,
    zones,
  })

const exchangesIn = (lines: WatchLine[]) =>
  lines.filter((line): line is Extract<WatchLine, { kind: 'exchange' }> => line.kind === 'exchange')

const schoolHolidaysIn = (lines: WatchLine[]) =>
  lines.filter(
    (line): line is Extract<WatchLine, { kind: 'schoolHolidays' }> => line.kind === 'schoolHolidays',
  )

describe('what the calendar watches over in the shown month and the next', () => {
  it('flags a meeting to come on a Sunday', () => {
    expect(exchangesIn(watched([planned('meeting', '2026-11-29T18:45:00+01:00')]))).toEqual([
      { kind: 'exchange', day: parseDay('2026-11-29'), id: 'meeting', channel: 'meeting', holiday: null },
    ])
  })

  it('flags a call to come on a public holiday, by its name', () => {
    expect(exchangesIn(watched([planned('call', '2026-12-25T10:00:00+01:00', 'call')]))).toEqual([
      { kind: 'exchange', day: parseDay('2026-12-25'), id: 'call', channel: 'call', holiday: 'christmas' },
    ])
  })

  it('leaves out an exchange on a working day', () => {
    expect(exchangesIn(watched([planned('meeting', '2026-11-27T10:00:00+01:00')]))).toEqual([])
  })

  it('leaves out a planned exchange already past', () => {
    expect(exchangesIn(watched([planned('meeting', '2026-11-15T10:00:00+01:00')]))).toEqual([])
  })

  it('leaves out an exchange after the next month, which the next month’s grid still shows', () => {
    expect(exchangesIn(watched([planned('meeting', '2027-01-01T10:00:00+01:00')]))).toEqual([])
  })

  it('leaves out an exchange to come before the shown month, which its grid still shows', () => {
    const inJanuary = watchListOf({
      month: parseDay('2027-01-01'),
      now: ON_17_NOVEMBER,
      exchanges: [planned('meeting', '2026-12-27T10:00:00+01:00')],
      calendar: THE_SALES_CALENDAR_IN_PARIS,
      zones: [],
    })

    expect(exchangesIn(inJanuary)).toEqual([])
  })

  it('flags an exchange on the shown month’s first day', () => {
    const beforeNovember = watchListOf({
      month: NOVEMBER,
      now: new Date('2026-10-20T09:00:00+02:00'),
      exchanges: [planned('meeting', '2026-11-01T10:00:00+01:00')],
      calendar: THE_SALES_CALENDAR_IN_PARIS,
      zones: [],
    })

    expect(exchangesIn(beforeNovember).map(({ id }) => id)).toEqual(['meeting'])
  })

  it('announces school holidays starting in a chosen zone', () => {
    expect(watched([], ['B'])).toContainEqual({
      kind: 'schoolHolidays',
      day: parseDay('2026-12-19'),
      holidays: 'christmas',
      zones: ['B'],
    })
  })

  it('announces on one line the zones whose holidays start on the same day', () => {
    expect(schoolHolidaysIn(watched([], ['A', 'B', 'C']))).toEqual([
      { kind: 'schoolHolidays', day: parseDay('2026-12-19'), holidays: 'christmas', zones: ['A', 'B', 'C'] },
    ])
  })

  it('announces each zone’s holidays on their own day', () => {
    const inJanuary = watchListOf({
      month: parseDay('2027-01-01'),
      now: ON_17_NOVEMBER,
      exchanges: [],
      calendar: THE_SALES_CALENDAR_IN_PARIS,
      zones: ['A', 'C'],
    })

    expect(schoolHolidaysIn(inJanuary)).toEqual([
      { kind: 'schoolHolidays', day: parseDay('2027-02-06'), holidays: 'winter', zones: ['C'] },
      { kind: 'schoolHolidays', day: parseDay('2027-02-13'), holidays: 'winter', zones: ['A'] },
    ])
  })

  it('does not announce school holidays that started already', () => {
    const duringAllSaints = watchListOf({
      month: parseDay('2026-10-01'),
      now: new Date('2026-10-20T09:00:00+02:00'),
      exchanges: [],
      calendar: THE_SALES_CALENDAR_IN_PARIS,
      zones: ['B'],
    })

    expect(schoolHolidaysIn(duringAllSaints).map(({ holidays }) => holidays)).toEqual([])
  })

  it('announces the public holidays to come, those in a row on one line', () => {
    const inDecember = watchListOf({
      month: parseDay('2026-12-01'),
      now: ON_17_NOVEMBER,
      exchanges: [],
      calendar: THE_SALES_CALENDAR_IN_STRASBOURG,
      zones: [],
    })

    expect(inDecember).toContainEqual({
      kind: 'publicHolidays',
      day: parseDay('2026-12-25'),
      holidays: ['christmas', 'saintStephensDay'],
      regional: true,
    })
  })

  it('announces each public holiday apart from the next, and not those past', () => {
    const lines = watched([]).filter(({ kind }) => kind === 'publicHolidays')

    expect(lines).toEqual([
      { kind: 'publicHolidays', day: parseDay('2026-12-25'), holidays: ['christmas'], regional: false },
    ])
  })

  it('announces public holidays apart on lines apart', () => {
    const inDecember = watchListOf({
      month: parseDay('2026-12-01'),
      now: ON_17_NOVEMBER,
      exchanges: [],
      calendar: THE_SALES_CALENDAR_IN_PARIS,
      zones: [],
    })

    expect(inDecember.filter(({ kind }) => kind === 'publicHolidays')).toEqual([
      { kind: 'publicHolidays', day: parseDay('2026-12-25'), holidays: ['christmas'], regional: false },
      { kind: 'publicHolidays', day: parseDay('2027-01-01'), holidays: ['newYearsDay'], regional: false },
    ])
  })

  it('lists the soonest first', () => {
    const lines = watched(
      [
        planned('on the 27th', '2026-12-27T10:00:00+01:00'),
        planned('on the 29th', '2026-11-29T10:00:00+01:00'),
      ],
      ['B'],
    )

    expect(lines.map((line) => line.kind)).toEqual([
      'exchange',
      'schoolHolidays',
      'publicHolidays',
      'exchange',
    ])
  })

  it('lists the five soonest lines', () => {
    const sundays = ['2026-11-22', '2026-11-29', '2026-12-06', '2026-12-13', '2026-12-20', '2026-12-27']

    const lines = watched(sundays.toReversed().map((sunday) => planned(sunday, `${sunday}T10:00:00+01:00`)))

    expect(lines.map(({ day }) => dayOf(day))).toEqual([
      '2026-11-22',
      '2026-11-29',
      '2026-12-06',
      '2026-12-13',
      '2026-12-20',
    ])
  })

  it('leaves out an exchange no longer planned', () => {
    const cancelled = planned('meeting', '2026-11-29T18:45:00+01:00')

    expect(exchangesIn(watched([{ exchange: { ...cancelled.exchange, status: 'cancelled' } }]))).toEqual([])
  })
})
