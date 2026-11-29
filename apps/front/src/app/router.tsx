import type { QueryClient } from '@tanstack/react-query'
import { createRouter } from '@tanstack/react-router'
import { PRELOADING, SCROLL_RESTORATION } from './preloading'
import { queryClient } from './query-client'
import { routeTree } from './routeTree.gen'

export type RouterContext = {
  queryClient: QueryClient
}

export const router = createRouter({
  routeTree,
  context: { queryClient },
  ...PRELOADING,
  ...SCROLL_RESTORATION,
})

declare module '@tanstack/react-router' {
  interface Register {
    router: typeof router
  }
}
