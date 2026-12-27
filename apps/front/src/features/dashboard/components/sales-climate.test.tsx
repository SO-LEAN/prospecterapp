import { act, render, screen, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { dayOfIso } from '@/shared/lib/iso-day'
import { usePreferences } from '@/shared/stores/preferences'
import { THE_SALES_CALENDAR_IN_PARIS, THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { SalesClimate } from './sales-climate'

const TUESDAY_17_NOVEMBER_2026 = dayOfIso('2026-11-17')

const weeksShown = () =>
  within(screen.getByRole('list', { name: 'Huit semaines' }))
    .getAllByRole('listitem')
    .map((week) => week.getAttribute('aria-label'))

afterEach(() => act(() => usePreferences.setState({ schoolZones: ['B'] })))

describe('the sales climate', () => {
  it('judges the eight weeks from the current one, each with its working days', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(weeksShown()).toEqual([
      'S47, 16 – 20 nov., 5 jours ouvrés, Pleine',
      'S48, 23 – 27 nov., 5 jours ouvrés, Pleine',
      'S49, 30 nov. – 4 déc., 5 jours ouvrés, Pleine',
      'S50, 7 – 11 déc., 5 jours ouvrés, Pleine',
      'S51, 14 – 18 déc., 5 jours ouvrés, Pleine',
      'S52, 21 – 25 déc., 4 jours ouvrés, Creuse, zone B en vacances',
      'S53, 28 déc. – 1 janv., 4 jours ouvrés, Creuse, zone B en vacances',
      'S1, 4 – 8 janv., 5 jours ouvrés, Reprise',
    ])
  })

  it('announces the next slow week, the day to send the follow-ups by and the day selling restarts', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(
      screen.getByText(
        'Prochaine semaine creuse : S52, dans 5 semaines. Placez vos relances de décembre avant le ven. 18 déc. Reprise le lun. 4 janv.',
      ),
    ).toBeInTheDocument()
  })

  it('finds a week slow while one of the zones I chose is on holiday all week, and names that zone', () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'C'] }))
    render(<SalesClimate today={dayOfIso('2027-02-16')} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(screen.getByRole('listitem', { name: /^S8,/ })).toHaveAccessibleName(
      'S8, 22 – 26 févr., 5 jours ouvrés, Creuse, zone A en vacances',
    )
  })

  it('names every zone I chose that is on holiday all week', () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'B', 'C'] }))
    render(<SalesClimate today={dayOfIso('2027-02-16')} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(screen.getByRole('listitem', { name: /^S8,/ })).toHaveAccessibleName(
      'S8, 22 – 26 févr., 5 jours ouvrés, Creuse, zones A et B en vacances',
    )
  })

  it('names the zones on holiday all week when hovering the verdict', () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'C'] }))
    render(<SalesClimate today={dayOfIso('2027-02-16')} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    const week = screen.getByRole('listitem', { name: /^S8,/ })
    expect(within(week).getByText('Creuse')).toHaveAttribute('title', 'zone A en vacances')
  })

  it('says that no slow week comes within the eight weeks', () => {
    render(<SalesClimate today={dayOfIso('2026-12-22')} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(screen.getByText('Aucune semaine creuse à venir dans les huit semaines.')).toBeInTheDocument()
  })

  it('names the public holidays it reads, those of my account’s region', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_PARIS} />)

    expect(
      screen.getByText('8 semaines · fériés nationaux et vacances scolaires de la zone B'),
    ).toBeInTheDocument()
  })

  it('names the zones whose school holidays it reads', () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'C'] }))
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(
      screen.getByText('8 semaines · fériés d’Alsace-Moselle et vacances scolaires des zones A et C'),
    ).toBeInTheDocument()
  })

  it('names only the public holidays it reads when I chose no zone', () => {
    act(() => usePreferences.setState({ schoolZones: [] }))
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_PARIS} />)

    expect(screen.getByText('8 semaines · fériés nationaux')).toBeInTheDocument()
  })

  it('marks the current week', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(screen.getByRole('listitem', { current: 'date' })).toHaveAccessibleName(
      'S47, 16 – 20 nov., 5 jours ouvrés, Pleine',
    )
  })

  it('shows each weekday of a week with what it is worth for selling', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    const christmas = screen.getByRole('listitem', { name: /^S52/ })
    expect(
      within(christmas)
        .getAllByTitle(/2026/)
        .map((day) => day.title),
    ).toEqual([
      'lundi 21 décembre 2026, vacances de Noël, zone B',
      'mardi 22 décembre 2026, vacances de Noël, zone B',
      'mercredi 23 décembre 2026, vacances de Noël, zone B',
      'jeudi 24 décembre 2026, vacances de Noël, zone B',
      'vendredi 25 décembre 2026, Noël, vacances de Noël, zone B',
    ])
  })

  it('hatches a public holiday among the weekdays, an ordinary weekday left plain', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(screen.getByTitle('vendredi 25 décembre 2026, Noël, vacances de Noël, zone B')).toHaveClass(
      'holiday-hatching',
    )
    expect(screen.getByTitle('lundi 16 novembre 2026').className).not.toMatch(/hatching/)
  })

  it.each([
    ['2027-02-16', 'bg-zone-a', undefined, 'bg-zone-c'],
    ['2027-02-23', 'bg-zone-a', 'bg-zone-b', undefined],
  ])(
    'draws each zone’s days on holiday in the zone’s colour, as the calendar does, in the week of %s',
    (today, a, b, c) => {
      act(() => usePreferences.setState({ schoolZones: ['A', 'B', 'C'] }))
      render(<SalesClimate today={dayOfIso(today)} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

      const week = screen.getByRole('listitem', { current: 'date' })
      expect(
        Array.from(week.querySelectorAll('[data-slot="school-zone"]'), (zone) => [
          zone.textContent,
          zone.querySelector('[data-on-holiday="true"]')?.className.match(/bg-\S+/)?.[0],
        ]),
      ).toEqual([
        ['A', a],
        ['B', b],
        ['C', c],
      ])
    },
  )

  it('draws a row of each zone I chose under the weekdays, its days on holiday marked', () => {
    act(() => usePreferences.setState({ schoolZones: ['A', 'B', 'C'] }))
    render(<SalesClimate today={dayOfIso('2027-02-16')} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    const week = screen.getByRole('listitem', { current: 'date' })
    expect(
      Array.from(week.querySelectorAll('[data-slot="school-zone"]'), (zone) => [
        zone.textContent,
        Array.from(zone.querySelectorAll('[data-on-holiday]'), (day) => day.getAttribute('data-on-holiday')),
      ]),
    ).toEqual([
      ['A', ['true', 'true', 'true', 'true', 'true']],
      ['B', ['false', 'false', 'false', 'false', 'false']],
      ['C', ['true', 'true', 'true', 'true', 'true']],
    ])
  })

  it('lays each week on the rows its weeks share, so that dates on two lines move no other row', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    const week = screen.getByRole('listitem', { name: /^S49/ })
    expect(week).toHaveClass('row-span-6', 'grid', 'grid-rows-subgrid')
    expect(week.children).toHaveLength(6)
  })

  it('shows each weekday by its initial', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    const current = screen.getByRole('listitem', { current: 'date' })
    expect(
      within(current)
        .getAllByTitle(/2026/)
        .map((day) => day.textContent),
    ).toEqual(['L', 'M', 'M', 'J', 'V'])
  })

  it('names an ordinary working day by its date alone', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    const current = screen.getByRole('listitem', { current: 'date' })
    expect(within(current).getAllByTitle(/2026/)[0]).toHaveAttribute('title', 'lundi 16 novembre 2026')
  })

  it('asks nothing of the network', () => {
    const theNetwork = vi.spyOn(globalThis, 'fetch')

    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(theNetwork).not.toHaveBeenCalled()
    theNetwork.mockRestore()
  })
})
