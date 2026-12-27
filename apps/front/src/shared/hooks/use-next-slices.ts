import { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react'
import { ARRIVAL_MOTION } from '@/shared/ui/motion'

export type Slices = {
  hasNextPage: boolean
  isFetchingNextPage: boolean
  isFetchNextPageError: boolean
  fetchNextPage: () => unknown
}

/** A list whose slice failed can read no more of its items. */
export const holdsAllItsItems = ({
  data,
  hasNextPage,
  isFetchNextPageError,
}: Pick<Slices, 'hasNextPage' | 'isFetchNextPageError'> & { data: unknown }) =>
  data !== undefined && (!hasNextPage || isFetchNextPageError)

export const TABLE_ROWS = 'tbody > tr'

type Options = {
  /** A feed's part passes its own ordered list's items (ADR 0249). */
  rows?: string
  /** A list that seeks a row reads its slices, whether its end is in view or not. */
  seeks: boolean
}

/** ADR 0246. */
export function useNextSlices(slices: Slices, loaded: number, { rows = TABLE_ROWS, seeks }: Options) {
  const { hasNextPage, isFetchingNextPage, isFetchNextPageError, fetchNextPage } = slices
  const [endInView, setEndInView] = useState(false)
  const end = useEndInView(setEndInView)
  const list = useRef<HTMLDivElement>(null)
  const loadNext = useArrivals(list, loaded, fetchNextPage, rows)
  const readable = hasNextPage && !isFetchingNextPage && !isFetchNextPageError
  const readsNext = (endInView || seeks) && readable

  useEffect(() => {
    if (readsNext) loadNext()
  }, [readsNext, loadNext])
  useLastRowFocused(list, rows, readable ? loadNext : undefined)

  return { list, end, loadNext }
}

/** The keyboard moves the focus to the last row, which asks for the next slice. */
function useLastRowFocused(
  list: { current: HTMLElement | null },
  rows: string,
  loadNext: (() => void) | undefined,
) {
  useEffect(() => {
    const element = list.current
    if (!element || !loadNext) return
    const onFocusIn = (event: FocusEvent) => {
      if (event.target instanceof Element && isInTheLastRow(event.target, element, rows)) loadNext()
    }
    element.addEventListener('focusin', onFocusIn)
    return () => element.removeEventListener('focusin', onFocusIn)
  }, [list, rows, loadNext])
}

const rowsOf = (list: HTMLElement, rows: string) => [...list.querySelectorAll<HTMLElement>(rows)]

function isInTheLastRow(element: Element, list: HTMLElement, rows: string) {
  return rowsOf(list, rows).at(-1)?.contains(element) ?? false
}

/** The stylesheet cannot still the rows that a script animates. */
const motionIsReduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

/** Neither the first slice nor a new search animates. */
function useArrivals(
  list: { current: HTMLElement | null },
  loaded: number,
  fetchNextPage: () => unknown,
  rows: string,
) {
  const askedAt = useRef<number | null>(null)

  useLayoutEffect(() => {
    const from = askedAt.current
    if (from === null || !list.current) return
    askedAt.current = null
    if (motionIsReduced()) return
    for (const row of rowsOf(list.current, rows).slice(from, loaded))
      row.animate(ARRIVAL_MOTION.keyframes, ARRIVAL_MOTION.options)
  }, [list, loaded, rows])

  return useCallback(() => {
    askedAt.current = loaded
    void fetchNextPage()
  }, [loaded, fetchNextPage])
}

/** The end counts as reached 200 px before it shows, so that the next slice arrives in time. */
const AHEAD_OF_THE_END = '0px 0px 200px 0px'

function useEndInView(onChange: (inView: boolean) => void) {
  return useCallback(
    (element: HTMLElement | null) => {
      if (!element) return
      const observer = new IntersectionObserver(([entry]) => onChange(entry?.isIntersecting ?? false), {
        rootMargin: AHEAD_OF_THE_END,
      })
      observer.observe(element)
      return () => observer.disconnect()
    },
    [onChange],
  )
}
