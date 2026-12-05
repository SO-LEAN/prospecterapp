import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { createMemoryHistory, createRouter, RouterProvider } from '@tanstack/react-router'
import { render } from '@testing-library/react'
import { Toaster } from 'sonner'
import { beforeEach, expect, onTestFinished } from 'vitest'
import { PRELOADING, SCROLL_RESTORATION } from '@/app/preloading'
import { mutationsToastingTheirRefusals } from '@/app/query-client'
import { routeTree } from '@/app/routeTree.gen'
import { fetchClient } from '@/shared/api/client'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { watchTheLinksServed } from './the-links-served'

/**
 * Every request of the SPA's client and every answer it reads, whatever double of `fetch` the test gives. A test fails
 * when the SPA sent a command that no link served during the test named (ADR 0224).
 */
export const theLinksServed = watchTheLinksServed()
fetchClient.use(theLinksServed.middleware)

/** Checked once the test is over, after every `afterEach`, so that a failure leaves the cleanup of the page to them. */
beforeEach(() => {
  onTestFinished(() => {
    const sentWithoutTheirLink = theLinksServed.commandsSentWithoutTheirLink()
    theLinksServed.forget()
    expect(sentWithoutTheirLink, 'Commands the SPA sent without a link served during the test').toEqual([])
  })
})

/**
 * The code of every route, which the router otherwise loads on demand, loaded while the test's file loads. Each line
 * it runs once, such as a module's constant, then runs before any test. The mutation then runs every related test
 * against that line's mutants, not only the first test that opened its route (docs/architecture/tests.md).
 */
async function loadTheCodeOfEveryRoute() {
  const router = createRouter({ routeTree, context: { queryClient: new QueryClient() } })
  await Promise.all(Object.values(router.routesById).map((route) => router.loadRouteChunk(route)))
}

await loadTheCodeOfEveryRoute()

/**
 * The SPA on its routes, opened at a path once the router loaded it: its routes, their code and their data, its scroll
 * restoration, the refusals of its mutations told in toasts and its tooltips as in the app.
 */
export async function renderTheSpaAt(path: string) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false } },
    mutationCache: mutationsToastingTheirRefusals(),
  })
  const router = createRouter({
    routeTree,
    context: { queryClient },
    ...PRELOADING,
    ...SCROLL_RESTORATION,
    history: createMemoryHistory({ initialEntries: [path] }),
  })
  await router.load()
  render(
    <QueryClientProvider client={queryClient}>
      <TooltipProvider>
        <RouterProvider router={router} />
        <Toaster />
      </TooltipProvider>
    </QueryClientProvider>,
  )
  return router
}
