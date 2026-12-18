import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { THE_SALES_CALENDAR_IN_PARIS, THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { NonWorkingDayMarker } from './non-working-day-marker'

/** Sunday 29 November 2026, 9:00 in the browser's time zone. */
const A_SUNDAY = new Date(2026, 10, 29, 9).toISOString()

describe('NonWorkingDayMarker', () => {
  it('says an exchange on a Sunday falls on a day off', () => {
    render(<NonWorkingDayMarker moment={A_SUNDAY} calendar={THE_SALES_CALENDAR_IN_PARIS} />)

    expect(screen.getByText('dimanche, jour non ouvré')).toHaveClass('border-destructive', 'text-destructive')
  })

  it('says an exchange on a public holiday falls on a day off', () => {
    render(
      <NonWorkingDayMarker
        moment={new Date(2026, 11, 25, 9).toISOString()}
        calendar={THE_SALES_CALENDAR_IN_PARIS}
      />,
    )

    expect(screen.getByText('vendredi, jour non ouvré')).toBeInTheDocument()
  })

  it('reads the public holidays of the account’s region', () => {
    const goodFriday = new Date(2027, 2, 26, 9).toISOString()
    render(<NonWorkingDayMarker moment={goodFriday} calendar={THE_SALES_CALENDAR_IN_STRASBOURG} />)

    expect(screen.getByText('vendredi, jour non ouvré')).toBeInTheDocument()
  })

  it.each([
    ['a working day', new Date(2026, 10, 30, 9)],
    ['a likely bridge', new Date(2026, 4, 15, 9)],
    ['a day of school holidays', new Date(2026, 11, 21, 9)],
    ['Good Friday, outside Alsace-Moselle', new Date(2027, 2, 26, 9)],
  ])('says nothing on %s', (_day, moment) => {
    const { container } = render(
      <NonWorkingDayMarker moment={moment.toISOString()} calendar={THE_SALES_CALENDAR_IN_PARIS} />,
    )

    expect(container).toBeEmptyDOMElement()
  })
})
