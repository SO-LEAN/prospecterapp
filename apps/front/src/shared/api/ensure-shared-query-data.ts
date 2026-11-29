import {
  CancelledError,
  type EnsureQueryDataOptions,
  type QueryClient,
  type QueryKey,
} from '@tanstack/react-query'

/**
 */
export function ensureSharedQueryData<TQueryFnData, TError, TData, TQueryKey extends QueryKey>(
  queryClient: QueryClient,
  options: EnsureQueryDataOptions<TQueryFnData, TError, TData, TQueryKey>,
): Promise<TData> {
  return queryClient
    .ensureQueryData(options)
    .catch((error: unknown) =>
      isLeftByItsReaders(error) ? ensureSharedQueryData(queryClient, options) : Promise.reject(error),
    )
}

function isLeftByItsReaders(error: unknown): boolean {
  return error instanceof CancelledError && error.revert === true
}
