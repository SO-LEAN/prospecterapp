import { infiniteQueryOptions, queryOptions } from '@tanstack/react-query'
import { fetchClient } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { dataOf, nextSliceOf } from '@/shared/api/slices'

export type SignUpReview = components['schemas']['SignUpReviewResource']

export type SignUpList = 'toValidate' | 'refused'

export const signUpKeys = { all: ['get', '/api/sign-ups'] as const }

export const signUpSlicesQuery = (list: SignUpList) =>
  infiniteQueryOptions({
    queryKey: [...signUpKeys.all, { params: { query: { list } } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/sign-ups', { params: { query: { list, after: pageParam } }, signal }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

/** Its key sits under the lists' key, so a decision marks it stale with them. */
export const signUpsAwaitingValidationQuery = () =>
  queryOptions({
    queryKey: [...signUpKeys.all, 'awaiting-validation'],
    queryFn: async ({ signal }) =>
      dataOf(await fetchClient.GET('/api/sign-ups/awaiting-validation', { signal })),
  })

export type ListedAccount = components['schemas']['ListedAccountResource']

export const accountSlicesQuery = () =>
  infiniteQueryOptions({
    queryKey: ['get', '/api/accounts', 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(await fetchClient.GET('/api/accounts', { params: { query: { after: pageParam } }, signal })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })
