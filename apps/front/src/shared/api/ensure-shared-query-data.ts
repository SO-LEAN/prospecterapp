import {
  CancelledError,
  type EnsureInfiniteQueryDataOptions,
  type EnsureQueryDataOptions,
  type InfiniteData,
  type QueryClient,
  type QueryKey,
} from '@tanstack/react-query'

/**
 * A component outside the loader's route may leave while the request runs, as the query's last reader. TanStack
 * Query then cancels the request and reverts the query. The loader asks again, so the cancellation is not a page
 * failure (`docs/architecture/front.md`).
 */
export function ensureSharedQueryData<TQueryFnData, TError, TData, TQueryKey extends QueryKey>(
  queryClient: QueryClient,
  options: EnsureQueryDataOptions<TQueryFnData, TError, TData, TQueryKey>,
): Promise<TData> {
  return askedAgainWhileItsReadersLeave(() => queryClient.ensureQueryData(options))
}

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
