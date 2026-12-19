import { type QueryClient, useQueryClient } from '@tanstack/react-query'
import { createStore, type StoreApi, useStore } from 'zustand'
import { countOf, type ExchangesToProcess } from './queries'
import { queueOf } from './queue'

type Leaving = { keys: ReadonlySet<string> }

/**
 * The lines of « À traiter » that left while their gesture can still be taken back, kept for each query client. They
 * outlive the page, as the gesture's toast does.
 */
const leavingByClient = new WeakMap<QueryClient, StoreApi<Leaving>>()

function leavingOf(queryClient: QueryClient): StoreApi<Leaving> {
  const known = leavingByClient.get(queryClient)
  if (known) return known
  const leaving = createStore<Leaving>(() => ({ keys: new Set() }))
  leavingByClient.set(queryClient, leaving)
  return leaving
}

/** The handled lines, taken away at once wherever the things to process show, while their gesture can still be taken back. */
export function useLeavingLines() {
  const leaving = leavingOf(useQueryClient())
  const keys = useStore(leaving, (state) => state.keys)

  return {
    has: (key: string) => keys.has(key),
    /** Takes the line away. The returned function puts it back when its gesture is taken back. */
    add: (key: string) => {
      leaving.setState(({ keys }) => ({ keys: new Set(keys).add(key) }))
      return () =>
        leaving.setState(({ keys }) => {
          const back = new Set(keys)
          back.delete(key)
          return { keys: back }
        })
    },
  }
}

/** How much is left to process once the leaving lines are taken away. It is 0 until what is to process is read. */
export function useLeftToProcess(toProcess: ExchangesToProcess | undefined): number {
  const leaving = useLeavingLines()
  if (!toProcess) return 0

  return countOf(toProcess) - queueOf(toProcess).filter(({ key }) => leaving.has(key)).length
}
