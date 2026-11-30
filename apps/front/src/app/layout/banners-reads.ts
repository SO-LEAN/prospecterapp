import type { QueryClient } from '@tanstack/react-query'
import { myBookingPageQuery } from '@/features/booking/queries'
import { connectionsQuery } from '@/features/connectors/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'

/** A banner whose read fails shows nothing. */
const nothingToShow = () => undefined

/**
 * The banners above every page read my connections and my booking page. The page waits for them, so that a banner
 * shows with it and never pushes it down once shown. Their reads never fail the page, nor hold it while they are
 * retried: a failed read is not asked again before the page opens. The banners read again once shown.
 */
export const theBannersReads = (queryClient: QueryClient) =>
  Promise.all([
    ensureSharedQueryData(queryClient, { ...connectionsQuery(), retry: false }).catch(nothingToShow),
    ensureSharedQueryData(queryClient, { ...myBookingPageQuery(), retry: false }).catch(nothingToShow),
  ])
