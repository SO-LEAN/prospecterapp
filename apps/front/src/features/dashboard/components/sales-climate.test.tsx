import { act, render, screen, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { dayOfIso } from '@/shared/lib/iso-day'
import { usePreferences } from '@/shared/stores/preferences'
import { SalesClimate } from './sales-climate'

const TUESDAY_17_NOVEMBER_2026 = dayOfIso('2026-11-17')

const weeksShown = () =>
  within(screen.getByRole('list', { name: 'Huit semaines' }))
    .getAllByRole('listitem')
    .map((week) => week.getAttribute('aria-label'))

afterEach(() => act(() => usePreferences.setState({ schoolZones: ['B'] })))

describe('the sales climate', () => {
  it('judges the eight weeks from the current one, each with its working days', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar="alsaceMoselle" />)

    expect(weeksShown()).toEqual([
      'S47, 16 – 20 nov., 5 jours ouvrés, Pleine',
      'S48, 23 – 27 nov., 5 jours ouvrés, Pleine',
      'S49, 30 nov. – 4 déc., 5 jours ouvrés, Pleine',
      'S50, 7 – 11 déc., 5 jours ouvrés, Pleine',
      'S51, 14 – 18 déc., 5 jours ouvrés, Pleine',
      'S52, 21 – 25 déc., 4 jours ouvrés, Creuse',
      'S53, 28 déc. – 1 janv., 4 jours ouvrés, Creuse',
      'S1, 4 – 8 janv., 5 jours ouvrés, Reprise',
    ])
  })

  it('announces the next slow week, the day to send the follow-ups by and the day selling restarts', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar="alsaceMoselle" />)

    expect(
      screen.getByText(
        'Prochaine semaine creuse : S52, dans 5 semaines. Placez vos relances de décembre avant le ven. 18 déc. Reprise le lun. 4 janv.',
      ),
    ).toBeInTheDocument()
  })

  it('finds a week full while one of the zones I chose is at school', () => {
    act(() => usePreferences.setState({ schoolZones: ['B', 'C'] }))
    render(<SalesClimate today={dayOfIso('2027-02-16')} calendar="alsaceMoselle" />)

    expect(screen.getByRole('listitem', { name: /^S8,/ })).toHaveAccessibleName(
      'S8, 22 – 26 févr., 5 jours ouvrés, Pleine',
    )
  })

  it('says that no slow week comes within the eight weeks', () => {
    render(<SalesClimate today={dayOfIso('2026-12-22')} calendar="alsaceMoselle" />)

    expect(screen.getByText('Aucune semaine creuse à venir dans les huit semaines.')).toBeInTheDocument()
  })

  it('names the public holidays it reads, those of my account’s region', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar="national" />)

    expect(
      screen.getByText('8 semaines · fériés nationaux et vacances scolaires de la zone B'),
    ).toBeInTheDocument()
  })

  it('marks the current week', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar="alsaceMoselle" />)

    expect(screen.getByRole('listitem', { current: 'date' })).toHaveAccessibleName(
      'S47, 16 – 20 nov., 5 jours ouvrés, Pleine',
    )
  })

  it('shows each weekday of a week with what it is worth for selling', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar="alsaceMoselle" />)

    const christmas = screen.getByRole('listitem', { name: /^S52/ })
    expect(
      within(christmas)
        .getAllByTitle(/2026/)
        .map((day) => day.title),
    ).toEqual([
      'lundi 21 décembre 2026, vacances scolaires',
      'mardi 22 décembre 2026, vacances scolaires',
      'mercredi 23 décembre 2026, vacances scolaires',
      'jeudi 24 décembre 2026, vacances scolaires',
      'vendredi 25 décembre 2026, Noël',
    ])
  })

  it('shows each weekday by its initial', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar="alsaceMoselle" />)

    const current = screen.getByRole('listitem', { current: 'date' })
    expect(
      within(current)
        .getAllByTitle(/2026/)
        .map((day) => day.textContent),
    ).toEqual(['L', 'M', 'M', 'J', 'V'])
  })

  it('names an ordinary working day by its date alone', () => {
    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar="alsaceMoselle" />)

    const current = screen.getByRole('listitem', { current: 'date' })
    expect(within(current).getAllByTitle(/2026/)[0]).toHaveAttribute('title', 'lundi 16 novembre 2026')
  })

  it('asks nothing of the network', () => {
    const theNetwork = vi.spyOn(globalThis, 'fetch')

    render(<SalesClimate today={TUESDAY_17_NOVEMBER_2026} calendar="alsaceMoselle" />)

    expect(theNetwork).not.toHaveBeenCalled()
    theNetwork.mockRestore()
  })
})
