import { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react'
import { ARRIVAL_MOTION } from '@/shared/ui/motion'

/** What a list knows of its slices: whether another one follows, whether it loads or failed, and how to ask for it. */
export type Slices = {
  hasNextPage: boolean
  isFetchingNextPage: boolean
  isFetchNextPageError: boolean
  fetchNextPage: () => unknown
}

/**
 * Whether a list holds all its items: it read them, and no slice follows, or it can read no more of them since a slice
 * failed.
 */
export const holdsAllItsItems = ({
  data,
  hasNextPage,
  isFetchNextPageError,
}: Pick<Slices, 'hasNextPage' | 'isFetchNextPageError'> & { data: unknown }) =>
  data !== undefined && (!hasNextPage || isFetchNextPageError)

/** A table's rows, the rows a list holds unless it says otherwise. */
export const TABLE_ROWS = 'tbody > tr'

type Options = {
  /** The list's rows within it: a table's by default, a feed's part passes its own ordered list's items (ADR 0249). */
  rows?: string
  /** Whether the list seeks a row it does not hold yet, which it reads its slices for, its end in view or not. */
  seeks?: boolean
}

/**
 * Loads a list's next slice by itself while the element that marks the list's end is in view (ADR 0246), or while the
 * list seeks a row it does not hold yet. It reads one slice at a time, and stops once a slice fails. The rows a slice
 * adds arrive with a short animation.
 */
export function useNextSlices(
  slices: Slices,
  loaded: number,
  { rows = TABLE_ROWS, seeks = false }: Options = {},
) {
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

/** Asks for the next slice once the focus reaches the list's last row, as the keyboard moves it there. */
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

/** Whether an element sits in the last row of the list that holds it. */
function isInTheLastRow(element: Element, list: HTMLElement, rows: string) {
  return rowsOf(list, rows).at(-1)?.contains(element) ?? false
}

/** The system's « réduire les animations »: the rows then arrive still, which the stylesheet cannot do for a script. */
const motionIsReduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

/**
 * Asks for the next slice, and animates the rows it adds once they show. Neither the first slice nor a new search
 * animates: only the rows that follow those loaded when the next slice was asked for.
 */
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

/** Watches the element that marks the list's end, and tells whether it is in view. */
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
