import { infiniteQueryOptions } from '@tanstack/react-query'
import { fetchClient } from './client'
import { dataOf, nextSliceOf } from './slices'

const MARK = '#'
const SEPARATOR = ','

/** The URL keeps the tags' names without their mark (`IT_SERVICES_FIRM,EMAIL`), so that a filter can be shared as a link. */
export const chosenTagsIn = (search: string): string[] =>
  search === '' ? [] : search.split(SEPARATOR).map((name) => MARK + name)

export const searchOfTags = (tags: string[]): string =>
  tags.map((tag) => (tag.startsWith(MARK) ? tag.slice(MARK.length) : tag)).join(SEPARATOR)

/** Each slice gives the total count (ADR 0143). */
export const taggedContactSlicesQuery = (tags: string) =>
  infiniteQueryOptions({
    queryKey: ['get', '/api/tagged-contacts', { params: { query: { tags } } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/tagged-contacts', {
          params: { query: { tags, after: pageParam } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })
