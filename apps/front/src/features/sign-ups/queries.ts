import { infiniteQueryOptions } from '@tanstack/react-query'
import { fetchClient } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { dataOf, nextSliceOf } from '@/shared/api/slices'

export type SignUpReview = components['schemas']['SignUpReviewResource']

/** The sign-ups to validate, frozen ones included, or the refused ones, kept apart (ADR 0262). */
export type SignUpList = 'toValidate' | 'refused'

export const signUpKeys = { all: ['get', '/api/sign-ups'] as const }

/** A list of sign-ups, slice by slice, the oldest first. « Charger plus » asks for the next slice. */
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
