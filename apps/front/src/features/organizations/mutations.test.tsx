import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, render, renderHook, screen, waitFor } from '@testing-library/react'
import type { ReactNode } from 'react'
import { Toaster, toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { AFTER_THE_REACTIONS_MS } from '@/shared/api/reactions'
import { theDashboardInTheCacheOf } from '@/test/the-dashboard'
import {
  useImportOrganization,
  useRelocate,
  useReviseFromDirectory,
  useReviseLegalIdentity,
  useStartProspecting,
  useStopProspecting,
} from './mutations'
import { type Organization, organizationQuery, organizationsToLocateSlicesQuery } from './queries'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ACME = '0190a1c0-0000-7000-8000-000000000002'
const GLOBEX = '0190a1c0-0000-7000-8000-000000000004'

const acme: Organization = {
  id: ACME,
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  revision: 1,
  name: 'ACME',
  legalIdentity: { corporateName: 'ACME' },
  contactDetails: { links: [] },
  contactIds: [],
  possibleDuplicates: [],
  createdByAnAI: false,
  createdAt: '2026-10-26T09:00:00+00:00',
  modifiedAt: '2026-10-26T09:00:00+00:00',
  _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } },
}

const START_PROSPECTING = { href: '/api/organizations', method: 'POST' }

/** A link that the organization gives to change one of its parts. */
const linkTo = (part: string, method: string) => ({ href: `/api/organizations/${ACME}/${part}`, method })

const legalIdentity = { corporateName: 'ACME', form: null, type: null, siret: null }

function withACache({ children }: { children: ReactNode }) {
  return <QueryClientProvider client={new QueryClient()}>{children}</QueryClientProvider>
}

function withTheCache(queryClient: QueryClient) {
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>
  )
}

function givenTheApiAnswers(organization: Organization) {
  theApi.mockResolvedValue(Response.json(organization))
  render(<Toaster />)
}

/** Sonner removes a closed toast after its own timer. Once the test is over, that timer would find no window. */
async function waitForTheToastsToBeRemoved() {
  act(() => {
    toast.dismiss()
  })
  await waitFor(() => expect(document.querySelector('[data-sonner-toast]')).toBeNull())
}

afterEach(async () => {
  vi.useRealTimers()
  await waitForTheToastsToBeRemoved()
  theApi.mockReset()
})

describe('the intentions on an organization', () => {
  it('confirm that the prospecting of a new organization starts', async () => {
    givenTheApiAnswers(acme)
    const { result } = renderHook(useStartProspecting, { wrapper: withACache })

    await act(() =>
      result.current.mutateAsync({
        link: START_PROSPECTING,
        body: { legalIdentity, address: null, observations: null, holdingId: null },
      }),
    )

    expect(await screen.findByText('Vous prospectez ACME')).toBeInTheDocument()
    expect(screen.queryByText('Modification enregistrée')).not.toBeInTheDocument()
  })

  it('confirm that a section of the organization is saved', async () => {
    givenTheApiAnswers(acme)
    const { result } = renderHook(useReviseLegalIdentity, { wrapper: withACache })

    await act(() =>
      result.current.mutateAsync({ link: linkTo('legal-identity', 'PATCH'), body: legalIdentity }),
    )

    expect(await screen.findByText('Modification enregistrée')).toBeInTheDocument()
  })

  it('have the dashboard read again once the reactions to the gesture counted the new organization', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiAnswers(acme)
    const queryClient = new QueryClient()
    const dashboard = theDashboardInTheCacheOf(queryClient)
    const { result } = renderHook(useStartProspecting, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        link: START_PROSPECTING,
        body: { legalIdentity, address: null, observations: null, holdingId: null },
      }),
    )

    expect(await dashboard.isReadAgainAfterTheReactions()).toBe(true)
  })

  it('have the organizations to locate read again once the reactions counted where the organization moved', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiAnswers(acme)
    const queryClient = new QueryClient()
    const toLocate = organizationsToLocateSlicesQuery().queryKey
    const { result } = renderHook(useRelocate, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        link: linkTo('address', 'PATCH'),
        body: { street: null, postalCode: null, city: 'Strasbourg', country: null },
      }),
    )
    queryClient.setQueryData(toLocate, { pages: [], pageParams: [] })
    await vi.advanceTimersByTimeAsync(AFTER_THE_REACTIONS_MS)

    expect(queryClient.getQueryState(toLocate)?.isInvalidated).toBe(true)
  })

  it('have the organizations to locate read again once the reactions erased the organization no longer prospected', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    const queryClient = new QueryClient()
    const toLocate = organizationsToLocateSlicesQuery().queryKey
    const { result } = renderHook(() => useStopProspecting(ACME), { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({ link: { href: `/api/organizations/${ACME}`, method: 'DELETE' } }),
    )
    queryClient.setQueryData(toLocate, { pages: [], pageParams: [] })
    await vi.advanceTimersByTimeAsync(AFTER_THE_REACTIONS_MS)

    expect(queryClient.getQueryState(toLocate)?.isInvalidated).toBe(true)
  })

  it('drop the record of the organization no longer prospected, and only its own', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    const queryClient = new QueryClient()
    queryClient.setQueryData(organizationQuery(ACME).queryKey, { id: ACME } as Organization)
    queryClient.setQueryData(organizationQuery(GLOBEX).queryKey, { id: GLOBEX } as Organization)
    const { result } = renderHook(() => useStopProspecting(ACME), { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({ link: { href: `/api/organizations/${ACME}`, method: 'DELETE' } }),
    )

    expect(queryClient.getQueryData(organizationQuery(ACME).queryKey)).toBeUndefined()
    expect(queryClient.getQueryData(organizationQuery(GLOBEX).queryKey)).toEqual({ id: GLOBEX })
  })

  it('have the tags of a new organization read again once the reactions recorded where it is', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiAnswers(acme)
    const queryClient = new QueryClient()
    const organizationTags = ['get', '/api/organizations/{id}/tags', { params: { path: { id: ACME } } }]
    const { result } = renderHook(useStartProspecting, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        link: START_PROSPECTING,
        body: { legalIdentity, address: null, observations: null, holdingId: null },
      }),
    )
    queryClient.setQueryData(organizationTags, { tags: [], automatic: [] })
    await vi.advanceTimersByTimeAsync(AFTER_THE_REACTIONS_MS)

    expect(queryClient.getQueryState(organizationTags)?.isInvalidated).toBe(true)
  })

  it('have the tags of the organization and of the contacts read again once the reactions recorded where it moved', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiAnswers(acme)
    const queryClient = new QueryClient()
    const organizationTags = ['get', '/api/organizations/{id}/tags', { params: { path: { id: ACME } } }]
    const contactTags = ['get', '/api/contacts/{id}/tags', { params: { path: { id: ACME } } }]
    const { result } = renderHook(useRelocate, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        link: linkTo('address', 'PATCH'),
        body: { street: null, postalCode: null, city: 'Illkirch-Graffenstaden', country: null },
      }),
    )
    queryClient.setQueryData(organizationTags, { tags: [], automatic: [] })
    queryClient.setQueryData(contactTags, { tags: [], inherited: [], automatic: [] })
    await vi.advanceTimersByTimeAsync(AFTER_THE_REACTIONS_MS)

    expect(queryClient.getQueryState(organizationTags)?.isInvalidated).toBe(true)
    expect(queryClient.getQueryState(contactTags)?.isInvalidated).toBe(true)
  })

  it('have the tags of the organization read again once the reactions recorded where the directory moved it', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiAnswers(acme)
    const queryClient = new QueryClient()
    const organizationTags = ['get', '/api/organizations/{id}/tags', { params: { path: { id: ACME } } }]
    const { result } = renderHook(() => useReviseFromDirectory(() => 'Mise à jour'), {
      wrapper: withTheCache(queryClient),
    })

    await act(() =>
      result.current.mutateAsync({
        link: linkTo('directory-revision', 'POST'),
        body: {
          corporateName: null,
          form: null,
          siret: null,
          address: { street: '2 RUE DES CLEFS', postalCode: '68000', city: 'COLMAR', country: 'FR' },
        },
      }),
    )
    queryClient.setQueryData(organizationTags, { tags: [], automatic: [] })
    await vi.advanceTimersByTimeAsync(AFTER_THE_REACTIONS_MS)

    expect(queryClient.getQueryState(organizationTags)?.isInvalidated).toBe(true)
  })

  it('have the dashboard read again once the reactions counted an imported organization', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiAnswers(acme)
    const queryClient = new QueryClient()
    const dashboard = theDashboardInTheCacheOf(queryClient)
    const { result } = renderHook(useImportOrganization, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        link: START_PROSPECTING,
        body: { legalIdentity, address: null, observations: null, holdingId: null },
      }),
    )

    expect(await dashboard.isReadAgainAfterTheReactions()).toBe(true)
  })

  it('have the tags of an imported organization read again once the reactions recorded where it is', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    givenTheApiAnswers(acme)
    const queryClient = new QueryClient()
    const organizationTags = ['get', '/api/organizations/{id}/tags', { params: { path: { id: ACME } } }]
    const { result } = renderHook(useImportOrganization, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        link: START_PROSPECTING,
        body: { legalIdentity, address: null, observations: null, holdingId: null },
      }),
    )
    queryClient.setQueryData(organizationTags, { tags: [], automatic: [] })
    await vi.advanceTimersByTimeAsync(AFTER_THE_REACTIONS_MS)

    expect(queryClient.getQueryState(organizationTags)?.isInvalidated).toBe(true)
  })

  it('have my organizations’ list read again once an organization is imported', async () => {
    givenTheApiAnswers(acme)
    const queryClient = new QueryClient()
    const list = ['get', '/api/organizations', { params: { query: { q: '' } } }, 'slices']
    queryClient.setQueryData(list, { pages: [], pageParams: [] })
    const { result } = renderHook(useImportOrganization, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({
        link: START_PROSPECTING,
        body: { legalIdentity, address: null, observations: null, holdingId: null },
      }),
    )

    expect(queryClient.getQueryState(list)?.isInvalidated).toBe(true)
  })

  it('confirm no imported organization by a toast, since the import tells what came of each line', async () => {
    givenTheApiAnswers(acme)
    const confirmation = vi.spyOn(toast, 'success')
    const { result } = renderHook(useImportOrganization, { wrapper: withACache })

    await act(() =>
      result.current.mutateAsync({
        link: START_PROSPECTING,
        body: { legalIdentity, address: null, observations: null, holdingId: null },
      }),
    )

    expect(confirmation).not.toHaveBeenCalled()
    confirmation.mockRestore()
  })

  it('confirm nothing and keep nothing when the API answers no organization', async () => {
    theApi.mockResolvedValue(new Response(null, { status: 204 }))
    const confirmation = vi.spyOn(toast, 'success')
    const queryClient = new QueryClient()
    const { result } = renderHook(useReviseLegalIdentity, { wrapper: withTheCache(queryClient) })

    await act(() =>
      result.current.mutateAsync({ link: linkTo('legal-identity', 'PATCH'), body: legalIdentity }),
    )

    expect(confirmation).not.toHaveBeenCalled()
    expect(queryClient.getQueryCache().getAll()).toEqual([])
    confirmation.mockRestore()
  })
})
