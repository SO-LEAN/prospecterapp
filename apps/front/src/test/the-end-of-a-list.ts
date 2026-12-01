import { act } from '@testing-library/react'
import { afterEach, beforeEach, vi } from 'vitest'

/** An observer a list started, whose watched element the test brings into view or out of it. */
type Observed = {
  callback: IntersectionObserverCallback
  options: IntersectionObserverInit | undefined
  watched: Element[]
}

const observers: Observed[] = []

class AnObserver {
  readonly entry: Observed

  constructor(callback: IntersectionObserverCallback, options?: IntersectionObserverInit) {
    this.entry = { callback, options, watched: [] }
    observers.push(this.entry)
  }

  observe(element: Element) {
    this.entry.watched.push(element)
  }

  unobserve() {}

  disconnect() {
    this.entry.watched = []
  }
}

/** Replaces the browser's IntersectionObserver for each test of the file, so that the test scrolls the lists itself. */
export function scrollingTheListsByHand() {
  beforeEach(() => {
    observers.length = 0
    vi.stubGlobal('IntersectionObserver', AnObserver)
  })

  afterEach(() => {
    vi.unstubAllGlobals()
  })
}

/** Brings the end of each list shown into view, or out of it. */
export function theEndIsInView(inView: boolean) {
  act(() => {
    for (const { callback, watched } of observers) {
      const entries = watched.map(
        (target) => ({ target, isIntersecting: inView }) as IntersectionObserverEntry,
      )
      if (entries.length > 0) callback(entries, {} as IntersectionObserver)
    }
  })
}

/** How each observer the lists started watches. */
export const theObserversOptions = () => observers.map(({ options }) => options)
