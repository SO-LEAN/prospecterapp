import type { QueryClient } from '@tanstack/react-query'
import { myBookingPageQuery } from '@/features/booking/queries'
import { connectionsQuery } from '@/features/connectors/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'

const nothingToShow = () => undefined

/**
 * The page waits for the banners' reads, so that a banner never pushes it down once shown. A failed read is not asked
 * again before the page opens.
 */
export const theBannersReads = (queryClient: QueryClient) =>
  Promise.all([
    ensureSharedQueryData(queryClient, { ...connectionsQuery(), retry: false }).catch(nothingToShow),
    ensureSharedQueryData(queryClient, { ...myBookingPageQuery(), retry: false }).catch(nothingToShow),
  ])
