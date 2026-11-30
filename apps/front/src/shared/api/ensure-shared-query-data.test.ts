import {
  CancelledError,
  InfiniteQueryObserver,
  infiniteQueryOptions,
  QueryClient,
  QueryObserver,
  queryOptions,
} from '@tanstack/react-query'
import { describe, expect, it } from 'vitest'
import { ensureSharedInfiniteQueryData, ensureSharedQueryData } from './ensure-shared-query-data'

const ACCOUNT = { name: 'Paul' }

function anAccountRequestAnswering() {
  const answers: Array<(account: typeof ACCOUNT) => void> = []
  const options = queryOptions({
    queryKey: ['account'],
    queryFn: ({ signal }) =>
      new Promise<typeof ACCOUNT>((resolve, reject) => {
        signal.addEventListener('abort', () => reject(signal.reason))
        answers.push(resolve)
      }),
  })
  const answer = () => {
    for (const resolve of answers) {
      resolve(ACCOUNT)
    }
  }

  return { options, answer }
}

/** What StrictMode does to a component that reads the query: the component subscribes, leaves, then subscribes again. */
function aComponentMountedTwice(reader: Pick<QueryObserver, 'subscribe'>) {
  reader.subscribe(() => {})()
  reader.subscribe(() => {})
}

describe('ensureSharedQueryData', () => {
  it('gives the data of the query', async () => {
    const queryClient = new QueryClient()
    const { options, answer } = anAccountRequestAnswering()

    const loaded = ensureSharedQueryData(queryClient, options)
    answer()

    await expect(loaded).resolves.toEqual(ACCOUNT)
  })

  it('gives the data once the request started again, when the only component reading it left while it ran', async () => {
    const queryClient = new QueryClient()
    const { options, answer } = anAccountRequestAnswering()

    const loaded = ensureSharedQueryData(queryClient, options)
    aComponentMountedTwice(new QueryObserver(queryClient, options))
    await Promise.resolve()
    answer()

    await expect(loaded).resolves.toEqual(ACCOUNT)
  })

  it('asks no more once the queries are cleared while it runs, as signing out does', async () => {
    const queryClient = new QueryClient()
    const { options, answer } = anAccountRequestAnswering()

    const loaded = ensureSharedQueryData(queryClient, options)
    queryClient.clear()
    await Promise.resolve()
    answer()

    await expect(loaded).rejects.toBeInstanceOf(CancelledError)
  })

  it('fails as the request fails', async () => {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const refused = new Error('refused')

    await expect(
      ensureSharedQueryData(queryClient, { queryKey: ['account'], queryFn: () => Promise.reject(refused) }),
    ).rejects.toBe(refused)
  })
})

const A_SLICE = { items: ['Safran SA'] }

/** The first slice of a list, which the shell's « Nouveau » reads too. It answers once asked to, or fails once cancelled. */
function aListRequestAnswering() {
  const answers: Array<(slice: typeof A_SLICE) => void> = []
  const options = infiniteQueryOptions({
    queryKey: ['organizations'],
    queryFn: ({ signal }) =>
      new Promise<typeof A_SLICE>((resolve, reject) => {
        signal.addEventListener('abort', () => reject(signal.reason))
        answers.push(resolve)
      }),
    initialPageParam: undefined,
    getNextPageParam: () => undefined,
  })
  const answer = () => {
    for (const resolve of answers) {
      resolve(A_SLICE)
    }
  }

  return { options, answer }
}

describe('ensureSharedInfiniteQueryData', () => {
  it('gives the first slice once the request started again, when the only component reading it left while it ran', async () => {
    const queryClient = new QueryClient()
    const { options, answer } = aListRequestAnswering()

    const loaded = ensureSharedInfiniteQueryData(queryClient, options)
    aComponentMountedTwice(new InfiniteQueryObserver(queryClient, options))
    await Promise.resolve()
    answer()

    await expect(loaded).resolves.toEqual({ pages: [A_SLICE], pageParams: [undefined] })
  })

  it('asks no more once the queries are cleared while it runs, as signing out does', async () => {
    const queryClient = new QueryClient()
    const { options, answer } = aListRequestAnswering()

    const loaded = ensureSharedInfiniteQueryData(queryClient, options)
    queryClient.clear()
    await Promise.resolve()
    answer()

    await expect(loaded).rejects.toBeInstanceOf(CancelledError)
  })

  it('fails as the request fails', async () => {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const refused = new Error('refused')

    await expect(
      ensureSharedInfiniteQueryData(queryClient, {
        ...aListRequestAnswering().options,
        queryFn: () => Promise.reject(refused),
      }),
    ).rejects.toBe(refused)
  })
})
