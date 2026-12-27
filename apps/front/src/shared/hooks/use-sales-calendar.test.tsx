import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { renderHook, waitFor } from '@testing-library/react'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { dayOfIso } from '@/shared/lib/iso-day'
import { mySalesCalendarFor } from '@/test/my-sales-calendar'
import { useSalesCalendar } from './use-sales-calendar'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

function aCache() {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )
}

const yearAskedIn = (request: Parameters<typeof globalThis.fetch>[0]) =>
  Number(new URL(request instanceof Request ? request.url : String(request)).searchParams.get('year'))

/** The API answers each year's sales calendar, for an account in Strasbourg. */
const theApiAnswersEachYear = () =>
  theApi.mockImplementation(async (request) => Response.json(mySalesCalendarFor(yearAskedIn(request))))

afterEach(() => theApi.mockReset())

describe('my sales calendar', () => {
  it('asks the API for the year before the day, its year and the year after', async () => {
    theApiAnswersEachYear()

    renderHook(() => useSalesCalendar(dayOfIso('2026-04-10')), { wrapper: aCache() })

    await waitFor(() =>
      expect(theApi.mock.calls.map(([request]) => yearAskedIn(request)).sort()).toEqual([2025, 2026, 2027]),
    )
  })

  it('holds the public holidays, the likely bridges and the school holidays the API answers for those years', async () => {
    theApiAnswersEachYear()

    const { result } = renderHook(() => useSalesCalendar(dayOfIso('2026-04-10')), { wrapper: aCache() })

    await waitFor(() =>
      expect(result.current.publicHolidays.get('2025-12-26')).toEqual({
        holiday: 'saintStephensDay',
        regional: true,
      }),
    )
    expect(result.current.publicHolidays.get('2027-03-26')).toEqual({ holiday: 'goodFriday', regional: true })
    expect(result.current.likelyBridges.has('2026-05-15')).toBe(true)
    expect(result.current.schoolHolidays).toContainEqual({
      holidays: 'winter',
      zone: 'B',
      from: '2027-02-20',
      until: '2027-03-08',
    })
  })

  it('knows no day while the API has not answered', () => {
    theApi.mockImplementation(() => new Promise(() => {}))

    const { result } = renderHook(() => useSalesCalendar(dayOfIso('2026-04-10')), { wrapper: aCache() })

    expect(result.current.publicHolidays.size).toBe(0)
  })
})
