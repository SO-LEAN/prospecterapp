import {
  CancelledError,
  type EnsureInfiniteQueryDataOptions,
  type EnsureQueryDataOptions,
  type InfiniteData,
  type QueryClient,
  type QueryKey,
} from '@tanstack/react-query'

/**
 * `ensureQueryData` for a loader whose query a component outside its route also reads: the shell's user menu reads
 * the account, and the sidebar's counts read the dashboard's figures and the campaigns. That component can leave while
 * the request runs, as the query's last reader (StrictMode mounts it twice, folding the sidebar mounts the counts
 * again). TanStack Query then cancels the request and reverts the query. The loader asks again and waits for that new
 * request, so the cancellation is not a page failure.
 */
export function ensureSharedQueryData<TQueryFnData, TError, TData, TQueryKey extends QueryKey>(
  queryClient: QueryClient,
  options: EnsureQueryDataOptions<TQueryFnData, TError, TData, TQueryKey>,
): Promise<TData> {
  return askedAgainWhileItsReadersLeave(() => queryClient.ensureQueryData(options))
}

/**
 * `ensureSharedQueryData` for a list read one slice after another: the shell's « Nouveau » reads the organizations'
 * and the contacts' first slices, which their lists load unsearched.
 */
export function ensureSharedInfiniteQueryData<
  TQueryFnData,
  TError,
  TData,
  TQueryKey extends QueryKey,
  TPageParam,
>(
  queryClient: QueryClient,
  options: EnsureInfiniteQueryDataOptions<TQueryFnData, TError, TData, TQueryKey, TPageParam>,
): Promise<InfiniteData<TData, TPageParam>> {
  return askedAgainWhileItsReadersLeave(() => queryClient.ensureInfiniteQueryData(options))
}

function askedAgainWhileItsReadersLeave<T>(load: () => Promise<T>): Promise<T> {
  return load().catch((error: unknown) =>
    isLeftByItsReaders(error) ? askedAgainWhileItsReadersLeave(load) : Promise.reject(error),
  )
}

function isLeftByItsReaders(error: unknown): boolean {
  return error instanceof CancelledError && error.revert === true
}
