import {
  createMemoryHistory,
  createRootRoute,
  createRoute,
  createRouter,
  Link,
  Outlet,
  RouterProvider,
  useNavigate,
} from '@tanstack/react-router'
import { act, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { useSearchAsYouType } from './use-search-as-you-type'

const LONGER_THAN_THE_DEBOUNCE_MS = 400

const waitLongerThanTheDebounce = () =>
  new Promise((resolve) => setTimeout(resolve, LONGER_THAN_THE_DEBOUNCE_MS))

const BABBAGE = '0190a1c0-0000-7000-8000-000000000001'

/** The organization list searched as you type, and an organization whose data arrive when `arrived` is called. */
function theListAndASlowOrganization() {
  let arrived = () => {}
  const rootRoute = createRootRoute({ component: Outlet })
  const organizationsRoute = createRoute({ getParentRoute: () => rootRoute, path: '/organizations' })
  const listRoute = createRoute({
    getParentRoute: () => organizationsRoute,
    path: '/',
    validateSearch: (search: Record<string, unknown>) => ({
      q: typeof search.q === 'string' ? search.q : '',
    }),
    component: function List() {
      const { q } = listRoute.useSearch()
      const navigate = useNavigate({ from: '/organizations/' })
      const [query, setQuery] = useSearchAsYouType(q, (typed) =>
        navigate({ search: { q: typed }, replace: true }),
      )
      return (
        <>
          <input type="search" value={query} onChange={(event) => setQuery(event.target.value)} />
          <Link to="/organizations/$organizationId" params={{ organizationId: BABBAGE }}>
            Babbage & Co
          </Link>
        </>
      )
    },
  })
  const organizationRoute = createRoute({
    getParentRoute: () => organizationsRoute,
    path: '$organizationId',
    loader: () => new Promise<void>((resolve) => (arrived = resolve)),
    component: () => <h1>Babbage & Co</h1>,
  })
  const router = createRouter({
    routeTree: rootRoute.addChildren([organizationsRoute.addChildren([listRoute, organizationRoute])]),
    history: createMemoryHistory({ initialEntries: ['/organizations'] }),
  })

  return { router, organizationDataArrive: () => arrived() }
}

/**
 * The organization list searched as you type, opened at `path`, beside a link that clears its search. The queries in
 * `slow` get their results only when `arrive` is called with them.
 */
function theListSearchedAt(path: string, slow: string[] = []) {
  const arrivals = new Map<string, () => void>()
  const rootRoute = createRootRoute({ component: Outlet })
  const organizationsRoute = createRoute({ getParentRoute: () => rootRoute, path: '/organizations' })
  const listRoute = createRoute({
    getParentRoute: () => organizationsRoute,
    path: '/',
    validateSearch: (search: Record<string, unknown>) => ({
      q: typeof search.q === 'string' ? search.q : '',
    }),
    loaderDeps: ({ search: { q } }) => ({ q }),
    loader: ({ deps: { q } }) =>
      slow.includes(q) ? new Promise<void>((resolve) => arrivals.set(q, resolve)) : undefined,
    component: function List() {
      const { q } = listRoute.useSearch()
      const navigate = useNavigate({ from: '/organizations/' })
      const [query, setQuery] = useSearchAsYouType(q, (typed) =>
        navigate({ search: { q: typed }, replace: true }),
      )
      return (
        <>
          <input type="search" value={query} onChange={(event) => setQuery(event.target.value)} />
          <Link to="/organizations" search={{ q: '' }}>
            Organisations
          </Link>
        </>
      )
    },
  })
  const router = createRouter({
    routeTree: rootRoute.addChildren([organizationsRoute.addChildren([listRoute])]),
    history: createMemoryHistory({ initialEntries: [path] }),
  })

  return { router, arrive: (query: string) => act(() => arrivals.get(query)?.()) }
}

describe('useSearchAsYouType', () => {
  it('shows the query again when the member goes back to it', async () => {
    const { router } = theListSearchedAt('/organizations?q=saf')
    render(<RouterProvider router={router} />)
    await userEvent.click(await screen.findByRole('link', { name: 'Organisations' }))
    await waitFor(() => expect(screen.getByRole('searchbox')).toHaveValue(''))

    act(() => router.history.back())

    await waitFor(() => expect(screen.getByRole('searchbox')).toHaveValue('saf'))
  })

  it('shows a typed query again when the member goes back to it', async () => {
    const { router } = theListSearchedAt('/organizations')
    render(<RouterProvider router={router} />)
    const searchbox = await screen.findByRole('searchbox')
    await userEvent.type(searchbox, 'saf')
    await waitLongerThanTheDebounce()
    await userEvent.click(screen.getByRole('link', { name: 'Organisations' }))
    await waitFor(() => expect(searchbox).toHaveValue(''))

    act(() => router.history.back())

    await waitFor(() => expect(router.state.location.search).toEqual({ q: 'saf' }))
    expect(searchbox).toHaveValue('saf')
  })

  it('keeps what the member typed while the results of an earlier query arrive', async () => {
    const { router, arrive } = theListSearchedAt('/organizations', ['sa'])
    render(<RouterProvider router={router} />)
    const searchbox = await screen.findByRole('searchbox')
    await userEvent.type(searchbox, 'sa')
    await waitLongerThanTheDebounce()

    await userEvent.type(searchbox, 'f')
    await arrive('sa')

    expect(router.state.location.search).toEqual({ q: 'sa' })
    expect(searchbox).toHaveValue('saf')
  })

  it('writes the query in the URL once typed', async () => {
    const { router } = theListAndASlowOrganization()
    render(<RouterProvider router={router} />)

    await userEvent.type(await screen.findByRole('searchbox'), 'Babbage')
    await waitLongerThanTheDebounce()

    expect(router.state.location.search).toEqual({ q: 'Babbage' })
  })

  it('does not bring the list back when a link was followed before the query was written', async () => {
    const { router, organizationDataArrive } = theListAndASlowOrganization()
    render(<RouterProvider router={router} />)

    await userEvent.type(await screen.findByRole('searchbox'), 'Babbage')
    await userEvent.click(screen.getByRole('link', { name: 'Babbage & Co' }))
    await waitLongerThanTheDebounce()
    organizationDataArrive()

    expect(await screen.findByRole('heading', { name: 'Babbage & Co' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe(`/organizations/${BABBAGE}`)
  })
})
