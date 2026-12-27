import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { components } from '@/shared/api/schema'
import { usePreferences } from '@/shared/stores/preferences'
import { Field } from '@/shared/ui/form/field'
import { myAccountIs } from '@/test/my-account'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import { aPlannedMeeting, plannedOn } from '@/test/planned-exchanges'
import { DateField } from './date-field'

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

type PlannedExchange = components['schemas']['PlannedExchangesResource']['items'][number]

function ADay({ initial }: { initial: string }) {
  const [day, setDay] = useState(initial)

  return (
    <Field label="Date">
      <DateField day={day} onDayChange={setDay} />
    </Field>
  )
}

function AMoment({
  initial,
  durationInMinutes,
  optional,
  offersToday,
  past,
}: {
  initial: { day: string; time: string }
  durationInMinutes?: number
  optional?: boolean
  offersToday?: boolean
  past?: boolean
}) {
  const [day, setDay] = useState(initial.day)
  const [time, setTime] = useState(initial.time)

  return (
    <Field label="Quand">
      <DateField
        day={day}
        onDayChange={setDay}
        time={{ value: time, onChange: setTime, durationInMinutes, optional }}
        offersToday={offersToday}
        past={past}
      />
    </Field>
  )
}

function renderTheMoment(
  day: string,
  time: string,
  planned: PlannedExchange[] = [],
  durationInMinutes?: number,
  optional?: boolean,
  offersToday?: boolean,
) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  if (day) plannedOn(queryClient, day, planned)
  render(
    <QueryClientProvider client={queryClient}>
      <AMoment
        initial={{ day, time }}
        durationInMinutes={durationInMinutes}
        optional={optional}
        offersToday={offersToday}
      />
    </QueryClientProvider>,
  )

  return userEvent.setup()
}

function renderTheField(day: string) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  render(
    <QueryClientProvider client={queryClient}>
      <ADay initial={day} />
    </QueryClientProvider>,
  )

  return userEvent.setup()
}

/** Each zone a day marks as on holiday, with the colour it marks it in. */
const zoneMarksOf = (day: HTMLElement) =>
  [...day.querySelectorAll('[data-zone]')].map((mark) => [
    mark.getAttribute('data-zone'),
    [...mark.classList].find((name) => name.startsWith('bg-zone-')),
  ])

describe('DateField', () => {
  it('reads the chosen day in bold, with what it is worth for selling under it', () => {
    renderTheField('2026-12-21')

    const field = screen.getByLabelText('Date')
    expect(field.querySelector('strong')).toHaveTextContent('lun. 21 déc.')
    expect(field).toHaveTextContent('vacances de Noël, toutes zones')
  })

  it('names the zones on holiday under the chosen day', () => {
    renderTheField('2027-02-15')

    expect(screen.getByLabelText('Date').textContent).toBe('lun. 15 févr. 2027vacances d’hiver, zones A et C')
  })

  it.each([
    ['a public holiday by its name', '2026-12-25', 'ven. 25 déc.Noël'],
    [
      "a public holiday of the account's region on a weekend day by its name",
      '2026-12-26',
      'sam. 26 déc.Saint-Étienne',
    ],
    ['a weekend day', '2026-11-28', 'sam. 28 nov.week-end'],
    ['a likely bridge', '2026-07-13', 'lun. 13 juil.pont probable'],
    ['nothing more for a working day', '2026-11-26', 'jeu. 26 nov.'],
  ])('tells %s', (_what, day, read) => {
    renderTheField(day)

    expect(screen.getByLabelText('Date').textContent).toBe(read)
  })

  it("opens the chosen day's month, its weekend days dimmed, its public holidays orange and named", async () => {
    const user = renderTheField('2026-12-21')

    await user.click(screen.getByLabelText('Date'))

    expect(screen.getByText('Décembre 2026')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'samedi 12 décembre 2026, week-end' })).toHaveClass(
      'text-muted-foreground',
    )
    for (const [name, holiday] of [
      ['vendredi 25 décembre 2026, Noël', 'Noël'],
      ['samedi 26 décembre 2026, Saint-Étienne', 'Saint-Étienne'],
    ]) {
      const theHoliday = screen.getByRole('button', { name })
      expect(theHoliday).toHaveClass('text-day-holiday')
      expect(theHoliday).toHaveAttribute('title', holiday)
    }
  })

  it('marks a day of school holidays with the colour of its zone', async () => {
    const user = renderTheField('2027-02-08')

    await user.click(screen.getByLabelText('Date'))

    const theDay = screen.getByRole('button', { name: 'lundi 8 février 2027, vacances d’hiver, zone C' })
    expect(zoneMarksOf(theDay)).toEqual([['C', 'bg-zone-c']])
  })

  it('marks a day that several zones spend on holiday with the colour of each, in the order A, B, C', async () => {
    const user = renderTheField('2027-02-22')

    await user.click(screen.getByLabelText('Date'))

    const theDay = screen.getByRole('button', {
      name: 'lundi 22 février 2027, vacances d’hiver, zones A et B',
    })
    expect(zoneMarksOf(theDay)).toEqual([
      ['A', 'bg-zone-a'],
      ['B', 'bg-zone-b'],
    ])
  })

  it('marks the school holidays of every zone, whatever zones the member chose to show', async () => {
    act(() => usePreferences.setState({ schoolZones: ['B'] }))
    const user = renderTheField('2026-02-09')

    await user.click(screen.getByLabelText('Date'))

    const theDay = screen.getByRole('button', { name: 'lundi 9 février 2026, vacances d’hiver, zone A' })
    expect(zoneMarksOf(theDay)).toEqual([['A', 'bg-zone-a']])
  })

  it('leaves the other working days unmarked', async () => {
    const user = renderTheField('2026-12-21')

    await user.click(screen.getByLabelText('Date'))

    expect(zoneMarksOf(screen.getByRole('button', { name: 'vendredi 18 décembre 2026' }))).toEqual([])
  })

  it('chooses the day clicked, and closes', async () => {
    const user = renderTheField('2026-12-21')

    await user.click(screen.getByLabelText('Date'))
    await user.click(
      screen.getByRole('button', { name: 'mardi 22 décembre 2026, vacances de Noël, toutes zones' }),
    )

    expect(screen.getByLabelText('Date').textContent).toBe('mar. 22 déc.vacances de Noël, toutes zones')
    expect(screen.queryByText('Décembre 2026')).not.toBeInTheDocument()
  })

  it('skips the weekend and the public holidays with the arrows', async () => {
    const user = renderTheField('2026-12-24')

    await user.click(screen.getByLabelText('Date'))
    await user.keyboard('{ArrowRight}')

    const monday = screen.getByRole('button', {
      name: 'lundi 28 décembre 2026, vacances de Noël, toutes zones',
    })
    expect(monday).toHaveAttribute('aria-pressed', 'true')
    expect(monday).toHaveFocus()
  })

  it('reaches every day, weekend and public holidays too, with Shift and the arrows', async () => {
    const user = renderTheField('2026-12-24')

    await user.click(screen.getByLabelText('Date'))
    await user.keyboard('{Shift>}{ArrowRight}{/Shift}')

    expect(screen.getByRole('button', { name: 'vendredi 25 décembre 2026, Noël' })).toHaveFocus()
    expect(screen.getByLabelText('Date').textContent).toBe('ven. 25 déc.Noël')
    await user.keyboard('{Shift>}{ArrowLeft}{/Shift}')
    expect(screen.getByLabelText('Date').textContent).toBe('jeu. 24 déc.vacances de Noël, toutes zones')
  })

  it('goes back over them with the left arrow', async () => {
    const user = renderTheField('2026-12-28')

    await user.click(screen.getByLabelText('Date'))
    await user.keyboard('{ArrowLeft}')

    expect(
      screen.getByRole('button', { name: 'jeudi 24 décembre 2026, vacances de Noël, toutes zones' }),
    ).toHaveFocus()
    expect(screen.getByLabelText('Date').textContent).toBe('jeu. 24 déc.vacances de Noël, toutes zones')
  })

  it('browses the next months and the previous ones', async () => {
    const user = renderTheField('2026-11-25')

    await user.click(screen.getByLabelText('Date'))
    await user.click(screen.getByRole('button', { name: 'Mois suivant' }))
    expect(screen.getByText('Décembre 2026')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Mois précédent' }))
    await user.click(screen.getByRole('button', { name: 'Mois précédent' }))
    expect(screen.getByText('Octobre 2026')).toBeInTheDocument()
  })

  it('lays the weeks out from Monday to Sunday', async () => {
    const user = renderTheField('2026-11-25')

    await user.click(screen.getByLabelText('Date'))

    expect(screen.getAllByRole('columnheader').map((weekday) => weekday.textContent)).toEqual([
      'lun.',
      'mar.',
      'mer.',
      'jeu.',
      'ven.',
      'sam.',
      'dim.',
    ])
    const [firstWeek, , , , , lastWeek] = screen.getAllByRole('row').slice(1)
    expect([...(firstWeek?.children ?? [])].map((cell) => cell.textContent)).toEqual([
      '',
      '',
      '',
      '',
      '',
      '',
      '1',
    ])
    expect([...(lastWeek?.children ?? [])].map((cell) => cell.textContent)).toEqual([
      '30',
      '',
      '',
      '',
      '',
      '',
      '',
    ])
  })

  it('looks like the form’s other fields, outlined', () => {
    renderTheField('2026-11-26')

    expect(screen.getByLabelText('Date')).toHaveClass('border', 'bg-background')
  })

  it('invites to choose a day while none is chosen', () => {
    renderTheField('')

    expect(screen.getByLabelText('Date')).toHaveTextContent('Choisir un jour')
  })
})

describe('DateField shortcuts', () => {
  beforeEach(() => {
    vi.setSystemTime(new Date('2026-11-25T15:00'))
  })

  it.each([
    ['Demain', 'jeu. 26 nov.'],
    ['Lundi', 'lun. 30 nov.'],
    ['+1 semaine', 'mer. 2 déc.'],
    ['+1 mois', 'ven. 25 déc. → lun. 28 déc.'],
    ['+3 jours ouvrés', 'lun. 30 nov.'],
  ])('shows where « %s » leads: %s', async (shortcut, day) => {
    const user = renderTheField('2026-11-25')

    await user.click(screen.getByLabelText('Date'))

    const shortcuts = within(screen.getByRole('group', { name: 'Raccourcis' }))
    expect(shortcuts.getByRole('button', { name: (name) => name.startsWith(shortcut) })).toHaveTextContent(
      `${shortcut}${day}`,
    )
  })

  it('chooses the working day a shortcut proposes, and closes', async () => {
    const user = renderTheField('2026-11-25')

    await user.click(screen.getByLabelText('Date'))
    await user.click(screen.getByRole('button', { name: (name) => name.startsWith('+1 mois') }))

    expect(screen.getByLabelText('Date').textContent).toBe('lun. 28 déc.vacances de Noël, toutes zones')
    expect(screen.queryByRole('group', { name: 'Raccourcis' })).not.toBeInTheDocument()
  })

  it('offers « Aujourd’hui » first when the field asks for it', async () => {
    const user = renderTheMoment('2026-11-25', '16:00', [], undefined, true, true)

    await user.click(screen.getByLabelText('Quand'))

    const [first] = within(screen.getByRole('group', { name: 'Raccourcis' })).getAllByRole('button')
    expect(first).toHaveTextContent('Aujourd’huimer. 25 nov.')
  })

  it('moves no shortcut off a working day in the school holidays', async () => {
    vi.setSystemTime(new Date('2026-12-20T15:00'))
    const user = renderTheField('2026-12-20')

    await user.click(screen.getByLabelText('Date'))

    const tomorrow = screen.getByRole('button', { name: (name) => name.startsWith('Demain') })
    expect(tomorrow).toHaveTextContent(/^Demainlun\. 21 déc\.$/)
    expect(tomorrow).not.toHaveAttribute('title')
  })

  it('offers « Demain » first otherwise', async () => {
    const user = renderTheField('2026-11-25')

    await user.click(screen.getByLabelText('Date'))

    const [first] = within(screen.getByRole('group', { name: 'Raccourcis' })).getAllByRole('button')
    expect(first).toHaveTextContent('Demainjeu. 26 nov.')
  })

  it('sets a shortcut’s day at 9:00 where the time is required, and leaves the slots open', async () => {
    const user = renderTheMoment('2026-11-25', '16:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: (name) => name.startsWith('Demain') }))

    expect(screen.getByLabelText('Quand')).toHaveTextContent('jeu. 26 nov. · 9h00')
    expect(screen.getByRole('list', { name: 'Créneaux du jeu. 26 nov.' })).toBeInTheDocument()
  })

  it('sets only a shortcut’s day where the time is optional', async () => {
    const user = renderTheMoment('2026-11-25', '16:00', [], undefined, true)

    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: (name) => name.startsWith('Demain') }))

    expect(screen.getByLabelText('Quand')).toHaveTextContent('jeu. 26 nov. · 16h00')
  })

  it('says why a shortcut proposes the Tuesday after a Monday that is a public holiday', async () => {
    vi.setSystemTime(new Date('2027-03-24T15:00'))
    const user = renderTheField('2027-03-24')

    await user.click(screen.getByLabelText('Date'))

    const monday = screen.getByRole('button', { name: (name) => name.startsWith('Lundi') })
    expect(monday).toHaveTextContent('Lundilun. 29 mars → mar. 30 mars')
    expect(monday).toHaveAttribute('title', 'lun. 29 mars : Lundi de Pâques')
  })
})

describe('DateField typed as it is said', () => {
  beforeEach(() => {
    vi.setSystemTime(new Date('2026-11-25T15:00'))
  })

  it.each([
    ['jeu 10h', 'jeu. 26 nov. · 10h00'],
    ['dans 2 sem', 'mer. 9 déc.'],
    ['21/12', 'lun. 21 déc.'],
    ['demain 14h30', 'jeu. 26 nov. · 14h30'],
  ])('reads « %s » as %s before choosing it', async (typed, read) => {
    const user = renderTheMoment('2026-11-25', '16:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), typed)

    expect(screen.getByLabelText('Taper une date')).toHaveAccessibleDescription(read)
    expect(screen.getByLabelText('Quand').textContent).toBe('mer. 25 nov. · 16h00')
  })

  it('chooses the day and the time read on Enter, and closes', async () => {
    const user = renderTheMoment('2026-11-25', '16:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), 'jeu 10h{Enter}')

    expect(screen.getByLabelText('Quand').textContent).toBe('jeu. 26 nov. · 10h00')
    expect(screen.queryByLabelText('Taper une date')).not.toBeInTheDocument()
  })

  it('chooses the day read on Enter, and stays open for its time', async () => {
    const user = renderTheMoment('2026-11-25', '16:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), '21/12{Enter}')

    expect(screen.getByLabelText('Quand')).toHaveTextContent('lun. 21 déc. · 16h00')
    expect(screen.getByText('Décembre 2026')).toBeInTheDocument()
    expect(screen.getByRole('list', { name: 'Créneaux du lun. 21 déc.' })).toBeInTheDocument()
    expect(screen.getByLabelText('Taper une date')).toHaveValue('')
  })

  it('keeps the day alone in a field without a time', async () => {
    const user = renderTheField('2026-11-25')

    await user.click(screen.getByLabelText('Date'))
    await user.type(screen.getByLabelText('Taper une date'), 'jeu 10h')

    expect(screen.getByLabelText('Taper une date')).toHaveAccessibleDescription('jeu. 26 nov.')
    await user.keyboard('{Enter}')
    expect(screen.getByLabelText('Date').textContent).toBe('jeu. 26 nov.')
  })

  it('gives examples of what it reads', async () => {
    const user = renderTheMoment('2026-11-25', '16:00')

    await user.click(screen.getByLabelText('Quand'))

    expect(screen.getByLabelText('Taper une date')).toHaveAttribute(
      'placeholder',
      'jeu 10h, dans 2 sem, 21/12…',
    )
  })

  it('reads nothing while nothing is typed', async () => {
    const user = renderTheMoment('2026-11-25', '16:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), '  ')

    expect(screen.getByLabelText('Taper une date')).toHaveAccessibleDescription('')
  })

  it('says it does not understand « bientôt », and chooses nothing on Enter', async () => {
    const user = renderTheMoment('2026-11-25', '16:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), 'bientôt{Enter}')

    expect(screen.getByLabelText('Taper une date')).toHaveAccessibleDescription('Date non comprise')
    expect(screen.getByLabelText('Quand').textContent).toBe('mer. 25 nov. · 16h00')
  })
})

describe('DateField with a time', () => {
  it('lists the quarter hours, from 9:00 to 18:00 first, those a planned exchange takes struck through', async () => {
    const user = renderTheMoment('2026-11-26', '09:00', [
      aPlannedMeeting(new Date('2026-11-26T10:00').toISOString(), 60),
    ])

    await user.click(screen.getByLabelText('Quand'))

    const slots = within(screen.getByRole('list', { name: 'Créneaux du jeu. 26 nov.' })).getAllByRole(
      'button',
    )
    expect(slots.slice(0, 3).map((slot) => slot.textContent)).toEqual(['9h00', '9h15', '9h30'])
    expect(slots[36]).toHaveTextContent('18h00')
    expect(screen.getByRole('button', { name: '10h45, déjà pris' })).toHaveClass('line-through')
    expect(screen.getByRole('button', { name: '11h00' })).not.toHaveClass('line-through')
  })

  it('reads the chosen day and time', () => {
    renderTheMoment('2026-11-26', '10:00')

    expect(screen.getByLabelText('Quand').textContent).toBe('jeu. 26 nov. · 10h00')
  })

  it('chooses a slot already taken, and closes', async () => {
    const user = renderTheMoment('2026-11-26', '09:00', [
      aPlannedMeeting(new Date('2026-11-26T10:00').toISOString(), 60),
    ])

    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: '10h30, déjà pris' }))

    expect(screen.getByLabelText('Quand').textContent).toBe('jeu. 26 nov. · 10h30')
    expect(screen.queryByRole('list')).not.toBeInTheDocument()
  })

  it('stays open on the day chosen, for its time', async () => {
    const user = renderTheMoment('2026-11-26', '09:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: 'vendredi 27 novembre 2026' }))

    expect(screen.getByRole('list', { name: 'Créneaux du ven. 27 nov.' })).toBeInTheDocument()
    expect(screen.getByLabelText('Quand')).toHaveTextContent('ven. 27 nov. · 9h00')
  })

  it('takes the slots that the whole exchange would overlap', async () => {
    const user = renderTheMoment(
      '2026-11-26',
      '09:00',
      [aPlannedMeeting(new Date('2026-11-26T10:00').toISOString(), 60)],
      30,
    )

    await user.click(screen.getByLabelText('Quand'))

    expect(screen.getByRole('button', { name: '9h45, déjà pris' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: '9h30' })).toBeInTheDocument()
  })

  it('offers no time first, when the time is optional', async () => {
    const user = renderTheMoment('2026-11-26', '10:00', [], undefined, true)

    await user.click(screen.getByLabelText('Quand'))
    const slots = within(screen.getByRole('list', { name: 'Créneaux du jeu. 26 nov.' })).getAllByRole(
      'button',
    )
    expect(slots[0]).toHaveTextContent('Sans heure')
    await user.click(screen.getByRole('button', { name: 'Sans heure' }))

    expect(screen.getByLabelText('Quand').textContent).toBe('jeu. 26 nov.')
  })
})

describe('DateField warning of a non-working day', () => {
  it('says a public holiday is one, and proposes the working days around it or to keep it', () => {
    renderTheMoment('2026-12-25', '10:00')

    const warning = screen.getByRole('status')
    expect(within(warning).getByText('Noël, jour férié')).toBeInTheDocument()
    expect(
      within(warning)
        .getAllByRole('button')
        .map((button) => button.textContent),
    ).toEqual(['jeu. 24 déc.', 'lun. 28 déc.', 'Garder'])
  })

  it('says a public holiday that only Alsace-Moselle keeps may be a working day for a prospect elsewhere', () => {
    renderTheMoment('2027-03-26', '10:00')

    expect(screen.getByRole('status')).toHaveTextContent(
      'Vendredi saint, férié en Alsace-Moselle : votre prospect ailleurs travaille peut-être',
    )
  })

  it('names the school holidays, and proposes the last working day before them and the first one after', () => {
    renderTheMoment('2026-12-21', '10:00')

    const warning = screen.getByRole('status')
    expect(within(warning).getByText('Vacances de Noël, toutes zones')).toBeInTheDocument()
    expect(
      within(warning)
        .getAllByRole('button')
        .map((button) => button.textContent),
    ).toEqual(['ven. 18 déc.', 'lun. 4 janv. 2027', 'Garder'])
  })

  it('names the only zone on holiday, and proposes the working days out of its holidays or to keep the day', () => {
    renderTheMoment('2027-02-08', '10:00')

    const warning = screen.getByRole('status')
    expect(within(warning).getByText('Vacances d’hiver, zone C')).toBeInTheDocument()
    expect(
      within(warning)
        .getAllByRole('button')
        .map((button) => button.textContent),
    ).toEqual(['ven. 5 févr. 2027', 'lun. 22 févr. 2027', 'Garder'])
  })

  it('says a Sunday is not a working day', () => {
    renderTheMoment('2026-11-29', '10:00')

    expect(screen.getByRole('status')).toHaveTextContent('dimanche, jour non ouvré')
  })

  it('replaces the day with an alternative, at the same time', async () => {
    const user = renderTheMoment('2026-12-25', '10:00')

    await user.click(within(screen.getByRole('status')).getByRole('button', { name: 'lun. 28 déc.' }))

    expect(screen.getByLabelText('Quand').textContent).toBe(
      'lun. 28 déc. · 10h00vacances de Noël, toutes zones',
    )
  })

  it('keeps the chosen day and hides the warning', async () => {
    const user = renderTheMoment('2026-12-25', '10:00')

    await user.click(screen.getByRole('button', { name: 'Garder' }))

    expect(screen.queryByRole('status')).not.toBeInTheDocument()
    expect(screen.getByLabelText('Quand').textContent).toBe('ven. 25 déc. · 10h00Noël')
  })

  it('warns again of another day chosen after keeping one', async () => {
    const user = renderTheMoment('2026-12-25', '10:00')

    await user.click(screen.getByRole('button', { name: 'Garder' }))
    await user.click(screen.getByLabelText('Quand'))
    await user.click(screen.getByRole('button', { name: 'dimanche 27 décembre 2026, week-end' }))

    expect(screen.getByRole('status')).toHaveTextContent('dimanche, jour non ouvré')
  })

  it('says nothing of a working day', () => {
    renderTheMoment('2026-11-26', '10:00')

    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })

  it('says nothing while no day is chosen', () => {
    renderTheMoment('', '')

    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })

  it('says nothing in a field that chooses a day alone, such as an inactive period’s', () => {
    renderTheField('2026-12-25')

    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })
})

describe('DateField for a past moment', () => {
  function renderAPastMoment(day: string, time: string, planned: PlannedExchange[] = []) {
    const queryClient = new QueryClient({
      defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
    })
    myAccountIs(queryClient)
    mySalesCalendarIs(queryClient)
    plannedOn(queryClient, day, planned)
    render(
      <QueryClientProvider client={queryClient}>
        <AMoment initial={{ day, time }} past />
      </QueryClientProvider>,
    )

    return userEvent.setup()
  }

  it('strikes no slot for an overlap, which means nothing for a past moment', async () => {
    const user = renderAPastMoment('2026-11-17', '09:00', [
      aPlannedMeeting(new Date('2026-11-17T10:00').toISOString(), 60),
    ])

    await user.click(screen.getByLabelText('Quand'))

    expect(screen.getByRole('button', { name: '10h30' })).not.toHaveClass('line-through')
  })

  it('offers no shortcut, since each one leads to a future day', async () => {
    const user = renderAPastMoment('2026-11-17', '09:00')

    await user.click(screen.getByLabelText('Quand'))

    expect(screen.queryByRole('group', { name: 'Raccourcis' })).not.toBeInTheDocument()
  })

  it('reads a typed weekday as the last one', async () => {
    vi.setSystemTime(new Date('2026-11-25T15:00'))
    const user = renderAPastMoment('2026-11-17', '09:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), 'jeudi 10h')

    expect(screen.getByLabelText('Taper une date')).toHaveAccessibleDescription('jeu. 19 nov. · 10h00')
  })

  it('says a moment typed in the future cannot be a logged exchange’s', async () => {
    vi.setSystemTime(new Date('2026-11-25T15:00'))
    const user = renderAPastMoment('2026-11-17', '09:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), 'demain 10h')

    expect(screen.getByText(/ne peut pas être dans le futur/)).toHaveClass('text-destructive')
    expect(screen.getByLabelText('Taper une date')).toHaveAccessibleDescription(
      'jeu. 26 nov. · 10h00\u00a0: un échange noté ne peut pas être dans le futur',
    )
  })

  it('chooses yesterday at the time typed on Enter', async () => {
    vi.setSystemTime(new Date('2026-11-25T15:00'))
    const user = renderAPastMoment('2026-11-17', '09:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), 'hier 15h{Enter}')

    expect(screen.getByLabelText('Quand').textContent).toBe('mar. 24 nov. · 15h00')
  })

  it.each([
    ['now', '15h', 'mer. 25 nov. · 15h00'],
    ['today without a time', 'aujourd’hui', 'mer. 25 nov.'],
  ])('reads %s as a past moment', async (_what, typed, read) => {
    vi.setSystemTime(new Date('2026-11-25T15:00'))
    const user = renderAPastMoment('2026-11-17', '09:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), typed)

    expect(screen.getByLabelText('Taper une date')).toHaveAccessibleDescription(read)
  })

  it.each([
    ['a time later today', '15h15', 'mer. 25 nov. · 15h15'],
    ['tomorrow without a time', 'demain', 'jeu. 26 nov.'],
  ])('says %s is in the future', async (_what, typed, read) => {
    vi.setSystemTime(new Date('2026-11-25T15:00'))
    const user = renderAPastMoment('2026-11-17', '09:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), typed)

    expect(screen.getByLabelText('Taper une date')).toHaveAccessibleDescription(
      `${read} : un échange noté ne peut pas être dans le futur`,
    )
  })

  it('chooses no moment typed in the future on Enter', async () => {
    vi.setSystemTime(new Date('2026-11-25T15:00'))
    const user = renderAPastMoment('2026-11-17', '09:00')

    await user.click(screen.getByLabelText('Quand'))
    await user.type(screen.getByLabelText('Taper une date'), 'demain 10h{Enter}')

    expect(screen.getByLabelText('Quand').textContent).toBe('mar. 17 nov. · 9h00')
    expect(screen.getByLabelText('Taper une date')).toHaveValue('demain 10h')
  })

  it('marks a past weekend day, and proposes no other day for it', () => {
    renderAPastMoment('2026-11-15', '16:00')

    expect(screen.getByLabelText('Quand').textContent).toBe('dim. 15 nov. · 16h00week-end')
    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  })
})

describe('DateField in a sentence', () => {
  function renderAToken() {
    const queryClient = new QueryClient()
    myAccountIs(queryClient)
    mySalesCalendarIs(queryClient)
    render(
      <QueryClientProvider client={queryClient}>
        <DateField day="2026-11-17" onDayChange={vi.fn()} aria-label="Moment : mar. 17 nov." look="token" />
      </QueryClientProvider>,
    )
  }

  it('looks like the sentence’s other words, under the name the sentence gives it', () => {
    renderAToken()

    expect(screen.getByRole('button', { name: 'Moment : mar. 17 nov.' })).toHaveClass('bg-secondary')
  })
})
