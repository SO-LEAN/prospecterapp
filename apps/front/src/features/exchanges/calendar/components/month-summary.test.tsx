import { screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { THE_SALES_CALENDAR_IN_PARIS } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { parseDay } from '../dates'
import { MonthSummary } from './month-summary'

/** The month's summary, at the top right of the grid. */

const NOVEMBER = parseDay('2026-11-01')

describe('the month’s summary', () => {
  it('reads the month’s exchanges and those to come from the calendar’s answer', async () => {
    await renderInARouter(
      <MonthSummary
        summed={{ month: '2026-11', exchanges: 11, upcoming: 2 }}
        month={NOVEMBER}
        calendar={THE_SALES_CALENDAR_IN_PARIS}
      />,
    )

    expect(await screen.findByText('11 échanges · 2 à venir · 1 jour férié')).toBeInTheDocument()
  })

  it('counts the month’s public holidays on a weekday, to its last day', async () => {
    await renderInARouter(
      <MonthSummary
        summed={{ month: '2026-05', exchanges: 1, upcoming: 0 }}
        month={parseDay('2026-05-01')}
        calendar={THE_SALES_CALENDAR_IN_PARIS}
      />,
    )

    expect(await screen.findByText('1 échange · 0 à venir · 4 jours fériés')).toBeInTheDocument()
  })

  it('says nothing when the calendar sums up no month', async () => {
    await renderInARouter(
      <MonthSummary summed={null} month={NOVEMBER} calendar={THE_SALES_CALENDAR_IN_PARIS} />,
    )

    expect(screen.queryByText(/à venir/)).not.toBeInTheDocument()
  })
})
