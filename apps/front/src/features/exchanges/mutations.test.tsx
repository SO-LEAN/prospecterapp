import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { theDashboardInTheCacheOf } from '@/test/the-dashboard'
import { theTemperaturesInTheCacheOf } from '@/test/the-temperatures'
import { parseDay, periodOf } from './calendar/dates'
import { calendarQuery } from './calendar/queries'
import {
  useAttachFiles,
  useCancelExchange,
  useCatchUpGmail,
  useCorrectExchange,
  useEraseExchange,
  useMarkExchangeDone,
  useMarkExchangeMissed,
  useMoveExchange,
  useNoteExchange,
  useNoteOrganizationExchange,
  usePlanExchange,
  usePlanOrganizationExchange,
} from './mutations'
import {
  type ExchangeDetail,
  exchangeQuery,
  organizationUpcomingQuery,
  timelineQuery,
  upcomingQuery,
} from './queries'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const GRACE = '0190a1c0-0000-7000-8000-000000000003'
const A_CALL = '0190a1c0-0000-7000-8000-000000000004'
const ACME = '0190a1c0-0000-7000-8000-000000000005'
const A_WEEK_OF_MY_CALENDAR = calendarQuery(periodOf('week', parseDay('2026-11-16'))).queryKey

/** A period of my calendar in the cache. A gesture on an exchange must read it again. */
function myCalendarInTheCacheOf(queryClient: QueryClient) {
  queryClient.setQueryData(A_WEEK_OF_MY_CALENDAR, { items: [] })
  return { isReadAgain: () => queryClient.getQueryState(A_WEEK_OF_MY_CALENDAR)?.isInvalidated }
}

function withTheCache(queryClient: QueryClient) {
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )
}

afterEach(() => {
  vi.useRealTimers()
  theApi.mockReset()
})

describe('the gestures on the exchanges', () => {
  it('have the dashboard read again once the reactions to a noted exchange counted it', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(
      Response.json(
        { items: [], _links: { self: { href: '/', method: 'GET' } } },
        { status: 201, headers: { Location: `/api/exchanges/${A_CALL}` } },
      ),
    )
    const queryClient = new QueryClient()
    const dashboard = theDashboardInTheCacheOf(queryClient)
    const calendar = myCalendarInTheCacheOf(queryClient)
    const { result } = renderHook(useNoteExchange, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        contactId: GRACE,
        link: { href: `/api/contacts/${GRACE}/exchanges`, method: 'POST' },
        body: {
          channel: 'call',
          direction: 'inbound',
          occurredAt: '2026-11-11T09:00:00+00:00',
          text: null,
          missed: false,
        },
      }),
    )

    expect(await dashboard.isReadAgainAfterTheReactions()).toBe(true)
    expect(calendar.isReadAgain()).toBe(true)
  })

  it('have the dashboard read again once the reactions to an erased exchange counted it', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    const queryClient = new QueryClient()
    const dashboard = theDashboardInTheCacheOf(queryClient)
    const { result } = renderHook(() => useEraseExchange(A_CALL), { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({ link: { href: `/api/exchanges/${A_CALL}`, method: 'DELETE' } }),
    )

    expect(await dashboard.isReadAgainAfterTheReactions()).toBe(true)
  })

  const A_HELD_CALL = {
    channel: 'call',
    direction: 'inbound',
    occurredAt: '2026-10-18T09:00:00+00:00',
    text: null,
    missed: false,
  } as const
  const aTimeline = () =>
    Response.json(
      { items: [], _links: { self: { href: '/', method: 'GET' } } },
      { status: 201, headers: { Location: `/api/exchanges/${A_CALL}` } },
    )

  it.each([
    [
      'noted with a contact',
      useNoteExchange,
      aTimeline,
      {
        contactId: GRACE,
        link: { href: `/api/contacts/${GRACE}/exchanges`, method: 'POST' },
        body: A_HELD_CALL,
      },
    ],
    [
      'noted from the card of an organization',
      useNoteOrganizationExchange,
      aTimeline,
      {
        organizationId: ACME,
        link: { href: `/api/organizations/${ACME}/exchanges`, method: 'POST' },
        body: { exchange: A_HELD_CALL },
      },
    ],
    [
      'marked done',
      useMarkExchangeDone,
      () => Response.json({ id: A_CALL }),
      {
        link: { href: `/api/exchanges/${A_CALL}/done`, method: 'POST' },
        body: { occurredAt: '2026-10-18T09:00:00+00:00', text: null },
      },
    ],
    [
      'corrected',
      useCorrectExchange,
      () => Response.json({ id: A_CALL }),
      { link: { href: `/api/exchanges/${A_CALL}`, method: 'PATCH' }, body: A_HELD_CALL },
    ],
    [
      'imported from Gmail',
      useCatchUpGmail,
      () => new Response(null, { status: 202 }),
      {
        correspondent: {
          contactId: GRACE,
          reimportGmail: { href: `/api/contacts/${GRACE}/gmail-imports`, method: 'POST' },
        },
        period: 'last12Months',
      },
    ],
    [
      'erased',
      () => useEraseExchange(A_CALL),
      () => new Response(null, { status: 204 }),
      { link: { href: `/api/exchanges/${A_CALL}`, method: 'DELETE' } },
    ],
  ] as const)(
    'have the temperatures read again once the reactions to an exchange %s computed them',
    async (_gesture, useGesture, answer, gesture) => {
      vi.useFakeTimers({ shouldAdvanceTime: true })
      theApi.mockResolvedValue(answer())
      const queryClient = new QueryClient()
      const temperatures = theTemperaturesInTheCacheOf(queryClient)
      const { result } = renderHook(useGesture as typeof useEraseExchange, {
        wrapper: withTheCache(queryClient),
      })

      await act(() => result.current.mutateAsync(gesture as Parameters<typeof result.current.mutateAsync>[0]))

      expect(await temperatures.areReadAgainAfterTheReactions()).toBe(true)
    },
  )

  it.each([
    ['marked done', useMarkExchangeDone, { occurredAt: '2026-11-10T13:00:00+00:00', text: null }, true],
    ['marked missed', useMarkExchangeMissed, undefined, true],
    ['cancelled', useCancelExchange, { canceller: null }, true],
    ['moved', useMoveExchange, { occurredAt: '2099-11-18T08:00:00+00:00' }, false],
  ] as const)(
    'show a planned exchange %s in its detail and read its timelines again',
    async (_gesture, useGesture, body, counted) => {
      vi.useFakeTimers({ shouldAdvanceTime: true })
      const handled = { id: A_CALL, status: 'done' } as ExchangeDetail
      theApi.mockResolvedValue(Response.json(handled))
      const queryClient = new QueryClient()
      const dashboard = theDashboardInTheCacheOf(queryClient)
      const calendar = myCalendarInTheCacheOf(queryClient)
      queryClient.setQueryData(timelineQuery(GRACE).queryKey, { pages: [], pageParams: [] })
      const { result } = renderHook(useGesture as typeof useMarkExchangeDone, {
        wrapper: withTheCache(queryClient),
      })

      await act(() =>
        result.current.mutateAsync({
          link: { href: `/api/exchanges/${A_CALL}/gesture`, method: 'POST' },
          body,
        } as Parameters<typeof result.current.mutateAsync>[0]),
      )

      expect(queryClient.getQueryData(exchangeQuery(A_CALL).queryKey)).toEqual(handled)
      expect(queryClient.getQueryState(timelineQuery(GRACE).queryKey)?.isInvalidated).toBe(true)
      expect(await dashboard.isReadAgainAfterTheReactions()).toBe(counted)
      expect(calendar.isReadAgain()).toBe(true)
    },
  )

  it.each([
    [
      'with a contact',
      () => usePlanExchange(GRACE),
      {
        link: { href: `/api/contacts/${GRACE}/upcoming-exchanges`, method: 'POST' },
        body: { channel: 'call', occurredAt: '2099-11-18T08:00:00+00:00' },
      },
    ],
    [
      'from the card of an organization',
      () => usePlanOrganizationExchange(ACME),
      {
        link: { href: `/api/organizations/${ACME}/upcoming-exchanges`, method: 'POST' },
        body: { exchange: { channel: 'call', occurredAt: '2099-11-18T08:00:00+00:00' } },
      },
    ],
  ] as const)(
    'have my calendar read again once an exchange is planned %s',
    async (_from, usePlan, planned) => {
      theApi.mockResolvedValue(
        Response.json({ items: [], _links: { self: { href: '/', method: 'GET' } } }, { status: 201 }),
      )
      const queryClient = new QueryClient()
      const calendar = myCalendarInTheCacheOf(queryClient)
      const { result } = renderHook(usePlan as () => ReturnType<typeof usePlanExchange>, {
        wrapper: withTheCache(queryClient),
      })

      await act(() => result.current.mutateAsync(planned as Parameters<typeof result.current.mutateAsync>[0]))

      expect(calendar.isReadAgain()).toBe(true)
    },
  )

  it.each([
    [
      'with a contact',
      () => usePlanExchange(GRACE),
      upcomingQuery(GRACE).queryKey,
      {
        link: { href: `/api/contacts/${GRACE}/upcoming-exchanges`, method: 'POST' },
        body: { channel: 'call', occurredAt: '2099-11-18T08:00:00+00:00' },
      },
    ],
    [
      'with an organization',
      () => usePlanOrganizationExchange(ACME),
      organizationUpcomingQuery(ACME).queryKey,
      {
        link: { href: `/api/organizations/${ACME}/upcoming-exchanges`, method: 'POST' },
        body: { exchange: { channel: 'call', occurredAt: '2099-11-18T08:00:00+00:00' } },
      },
    ],
  ] as const)(
    'show the upcoming exchanges the API answered once an exchange is planned %s',
    async (_with, usePlan, upcoming, planned) => {
      const answered = { items: [], _links: { self: { href: '/', method: 'GET' } } }
      theApi.mockResolvedValue(Response.json(answered, { status: 201 }))
      const queryClient = new QueryClient()
      const { result } = renderHook(usePlan as () => ReturnType<typeof usePlanExchange>, {
        wrapper: withTheCache(queryClient),
      })

      await act(() => result.current.mutateAsync(planned as Parameters<typeof result.current.mutateAsync>[0]))

      expect(queryClient.getQueryData(upcoming)).toEqual({ pages: [answered], pageParams: [undefined] })
    },
  )

  it('show in its detail the exchange that each attached file answered', async () => {
    const attachFile = { href: `/api/exchanges/${A_CALL}/attachments`, method: 'POST' }
    const anExchangeWith = (attachments: string[]) =>
      ({ id: A_CALL, attachments, _links: { attachFile } }) as unknown as ExchangeDetail
    theApi.mockImplementation(async (input) => {
      if (!(input instanceof Request)) return new Response(null, { status: 204 })
      if (new URL(input.url).pathname === '/api/uploads') {
        return Response.json({
          upload: 'an-upload',
          url: 'https://storage.test/upload',
          fields: {},
          heaviest: 1_000,
        })
      }
      return Response.json(anExchangeWith([((await input.json()) as { name: string }).name]))
    })
    const queryClient = new QueryClient()
    queryClient.setQueryData(exchangeQuery(A_CALL).queryKey, anExchangeWith([]))
    const { result } = renderHook(useAttachFiles, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({ exchangeId: A_CALL, files: [new File(['brief'], 'brief.pdf')] }),
    )

    expect(queryClient.getQueryData(exchangeQuery(A_CALL).queryKey)).toEqual(anExchangeWith(['brief.pdf']))
  })
})
