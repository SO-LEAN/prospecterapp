import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { Field } from '@/shared/ui/form/field'
import { DateField } from './date-field'

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

type Account = components['schemas']['AccountResource']

const AN_ACCOUNT_IN_STRASBOURG: Account = {
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: {
    legalIdentity: { corporateName: 'Babbage & Co' },
    address: { street: null, postalCode: '67000', city: 'Strasbourg', country: 'FR' },
  },
  _links: { self: { href: '/api/me', method: 'GET' } },
}

function ADay({ initial }: { initial: string }) {
  const [day, setDay] = useState(initial)

  return (
    <Field label="Date">
      <DateField day={day} onDayChange={setDay} />
    </Field>
  )
}

function renderTheField(day: string) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  queryClient.setQueryData(api.queryOptions('get', '/api/me').queryKey, AN_ACCOUNT_IN_STRASBOURG)
  render(
    <QueryClientProvider client={queryClient}>
      <ADay initial={day} />
    </QueryClientProvider>,
  )

  return userEvent.setup()
}

describe('DateField', () => {
  it('reads the chosen day in bold, with what it is worth for selling under it', () => {
    renderTheField('2026-12-21')

    const field = screen.getByLabelText('Date')
    expect(field.querySelector('strong')).toHaveTextContent('lun. 21 déc.')
    expect(field).toHaveTextContent('vacances scolaires')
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

  it('underlines the school holidays in sand, and leaves the other working days plain', async () => {
    const user = renderTheField('2026-12-21')

    await user.click(screen.getByLabelText('Date'))

    expect(screen.getByRole('button', { name: 'vendredi 18 décembre 2026' })).not.toHaveClass('underline')
    expect(screen.getByRole('button', { name: 'lundi 21 décembre 2026, vacances scolaires' })).toHaveClass(
      'underline',
      'decoration-day-vacation',
    )
  })

  it('chooses the day clicked, and closes', async () => {
    const user = renderTheField('2026-12-21')

    await user.click(screen.getByLabelText('Date'))
    await user.click(screen.getByRole('button', { name: 'mardi 22 décembre 2026, vacances scolaires' }))

    expect(screen.getByLabelText('Date').textContent).toBe('mar. 22 déc.vacances scolaires')
    expect(screen.queryByText('Décembre 2026')).not.toBeInTheDocument()
  })

  it('skips the weekend and the public holidays with the arrows', async () => {
    const user = renderTheField('2026-12-24')

    await user.click(screen.getByLabelText('Date'))
    await user.keyboard('{ArrowRight}')

    const monday = screen.getByRole('button', { name: 'lundi 28 décembre 2026, vacances scolaires' })
    expect(monday).toHaveAttribute('aria-pressed', 'true')
    expect(monday).toHaveFocus()
  })

  it('goes back over them with the left arrow', async () => {
    const user = renderTheField('2026-12-28')

    await user.click(screen.getByLabelText('Date'))
    await user.keyboard('{ArrowLeft}')

    expect(screen.getByRole('button', { name: 'jeudi 24 décembre 2026, vacances scolaires' })).toHaveFocus()
    expect(screen.getByLabelText('Date').textContent).toBe('jeu. 24 déc.vacances scolaires')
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

  it('invites to choose a day while none is chosen', () => {
    renderTheField('')

    expect(screen.getByLabelText('Date')).toHaveTextContent('Choisir un jour')
  })
})
