import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { startOfDay } from '../../calendar/dates'
import { type DayExchange, type MyDay, myDayQuery } from '../queries'
import { UpcomingFigure } from './upcoming-figure'

/** Friday 13 November 2026, 10:00 in the browser's time zone. */
const NOW = new Date(2026, 10, 13, 10, 0)
const NO_BREAK_SPACE = '\u00a0'

/** Only what the figure reads of an exchange of my day: when it starts and what became of it. */
const planned = (occurredAt: Date) =>
  ({
    exchange: { id: occurredAt.toISOString(), occurredAt: occurredAt.toISOString(), status: 'planned' },
  }) as DayExchange

const aDayOf = (today: DayExchange[], next: DayExchange[], upcoming: number): MyDay => ({
  today,
  next,
  upcoming,
  _links: { self: { href: '/api/me/day', method: 'GET' } },
})

async function showTheFigureOf(myDay: MyDay) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
  })
  queryClient.setQueryData(myDayQuery(startOfDay(NOW)).queryKey, myDay)
  await renderInARouter(
    <QueryClientProvider client={queryClient}>
      <ul>
        <UpcomingFigure />
      </ul>
    </QueryClientProvider>,
  )
}

beforeEach(() => {
  vi.setSystemTime(NOW)
})

describe('the figure of the appointments to come', () => {
  it('writes the count my day gives on the line of figures, and leads to the agenda', async () => {
    await showTheFigureOf(aDayOf([planned(new Date(2026, 10, 13, 11, 0))], [], 2))

    const figure = screen.getByRole('link', {
      name: `2 rendez-vous à venir${NO_BREAK_SPACE}: voir l’agenda`,
    })
    expect(figure).toHaveAttribute('href', '/calendar?view=agenda')
    expect(screen.getByRole('listitem')).toHaveTextContent(/^2 rendez-vous à venir$/)
  })

  it('shows every exchange my day counts to come, beyond the next ones it lists', async () => {
    const fiveNext = [16, 17, 18, 19, 20].map((day) => planned(new Date(2026, 10, day, 9, 0)))
    await showTheFigureOf(aDayOf([], fiveNext, 12))

    expect(
      screen.getByRole('link', { name: `12 rendez-vous à venir${NO_BREAK_SPACE}: voir l’agenda` }),
    ).toBeInTheDocument()
  })
})
