import { act, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, describe, expect, it, onTestFinished, vi } from 'vitest'
import { scrollingTheListsByHand, theEndIsInView, theObserversOptions } from '@/test/the-end-of-a-list'
import { ContinuousList, type Slices } from './continuous-list'

/** A list that loads its next slice by itself once the member reaches its end. */

scrollingTheListsByHand()

const someSlices = (overrides: Partial<Slices> = {}): Slices => ({
  hasNextPage: true,
  isFetchingNextPage: false,
  isFetchNextPageError: false,
  fetchNextPage: vi.fn(),
  ...overrides,
})

function renderTheList(slices: Slices, rows = 3) {
  return render(theList(slices, rows))
}

const theList = (slices: Slices, rows: number, seeks = false) => (
  <ContinuousList slices={slices} loaded={rows} seeks={seeks}>
    <Rows count={rows} />
  </ContinuousList>
)

function Rows({ count }: { count: number }) {
  return (
    <table>
      <tbody>
        {Array.from({ length: count }, (_, index) => `Ligne ${index + 1}`).map((row) => (
          <tr key={row}>
            <td>
              <button type="button">{row}</button>
            </td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}

describe('ContinuousList', () => {
  it('asks for the next slice once the member reaches the end', () => {
    const slices = someSlices()
    renderTheList(slices)

    theEndIsInView(true)

    expect(slices.fetchNextPage).toHaveBeenCalledOnce()
  })

  it('asks for nothing once no slice follows', () => {
    const slices = someSlices({ hasNextPage: false })
    renderTheList(slices)

    theEndIsInView(true)

    expect(slices.fetchNextPage).not.toHaveBeenCalled()
  })

  it('asks for nothing while a slice loads', () => {
    const slices = someSlices({ isFetchingNextPage: true })
    renderTheList(slices)

    theEndIsInView(true)

    expect(slices.fetchNextPage).not.toHaveBeenCalled()
  })

  it('stops asking once a slice failed', () => {
    const slices = someSlices({ isFetchNextPageError: true })
    renderTheList(slices)

    theEndIsInView(true)

    expect(slices.fetchNextPage).not.toHaveBeenCalled()
  })

  it('asks for the slice after while the end stays in view, so that a tall screen fills itself', () => {
    const slices = someSlices()
    const { rerender } = renderTheList(slices)
    theEndIsInView(true)

    rerender(theList({ ...slices, isFetchingNextPage: true }, 3))
    rerender(theList(slices, 6))

    expect(slices.fetchNextPage).toHaveBeenCalledTimes(2)
  })

  it('waits for the member to reach the end again once it left the view', () => {
    const slices = someSlices()
    const { rerender } = renderTheList(slices)
    theEndIsInView(true)
    rerender(theList({ ...slices, isFetchingNextPage: true }, 3))
    theEndIsInView(false)

    rerender(theList(slices, 6))

    expect(slices.fetchNextPage).toHaveBeenCalledOnce()
  })

  it('reads one slice after another while it seeks a row it does not hold yet, its end out of view', () => {
    const slices = someSlices()
    const { rerender } = render(theList(slices, 3, true))
    rerender(theList({ ...slices, isFetchingNextPage: true }, 3, true))

    rerender(theList(slices, 6, true))

    expect(slices.fetchNextPage).toHaveBeenCalledTimes(2)
  })

  it('counts the end as reached 200 px before it shows, so that the next slice arrives in time', () => {
    renderTheList(someSlices())

    expect(theObserversOptions()).toEqual([{ rootMargin: '0px 0px 200px 0px' }])
  })

  describe('at the keyboard', () => {
    it('asks for the next slice once the focus reaches the last loaded row', () => {
      const slices = someSlices()
      renderTheList(slices)

      act(() => screen.getByRole('button', { name: 'Ligne 3' }).focus())

      expect(slices.fetchNextPage).toHaveBeenCalledOnce()
    })

    it('asks for nothing while the focus moves on another row', () => {
      const slices = someSlices()
      renderTheList(slices)

      act(() => screen.getByRole('button', { name: 'Ligne 2' }).focus())

      expect(slices.fetchNextPage).not.toHaveBeenCalled()
    })
    it.each([
      ['no slice follows', { hasNextPage: false }],
      ['a slice loads', { isFetchingNextPage: true }],
      ['a slice failed', { isFetchNextPageError: true }],
    ])('asks for nothing on the last row once %s', (_, state) => {
      const slices = someSlices(state)
      renderTheList(slices)

      act(() => screen.getByRole('button', { name: 'Ligne 3' }).focus())

      expect(slices.fetchNextPage).not.toHaveBeenCalled()
    })

    it('asks for nothing on the last row once the slice it asked for started loading', () => {
      const slices = someSlices()
      const { rerender } = renderTheList(slices)
      rerender(theList({ ...slices, isFetchingNextPage: true }, 3))

      act(() => screen.getByRole('button', { name: 'Ligne 3' }).focus())

      expect(slices.fetchNextPage).not.toHaveBeenCalled()
    })

    it('asks for nothing when the focus enters a list that has no row yet', () => {
      const slices = someSlices()
      renderTheList(slices, 0)

      act(() => screen.getByRole('button', { name: 'Charger plus' }).focus())

      expect(slices.fetchNextPage).not.toHaveBeenCalled()
    })
  })

  describe('a list whose rows are the items of its own ordered list, as a feed’s part', () => {
    const FEED_ROWS = ':scope > ol > li'

    const aFeedPart = (slices: Slices, count: number) => (
      <ContinuousList slices={slices} loaded={count} rows={FEED_ROWS}>
        <ol>
          {Array.from({ length: count }, (_, index) => `Ligne ${index + 1}`).map((row) => (
            <li key={row}>
              <button type="button">{row}</button>
            </li>
          ))}
        </ol>
      </ContinuousList>
    )

    it('asks for the next slice once the focus reaches its last item', () => {
      const slices = someSlices()
      render(aFeedPart(slices, 3))

      act(() => screen.getByRole('button', { name: 'Ligne 3' }).focus())

      expect(slices.fetchNextPage).toHaveBeenCalledOnce()
    })

    it('makes the items of the next slice arrive with a short animation', () => {
      const animated = vi.spyOn(Element.prototype, 'animate').mockReturnValue(new EventTarget() as Animation)
      onTestFinished(() => {
        vi.restoreAllMocks()
      })
      theSystemReducesMotion(false)
      const slices = someSlices()
      const { rerender } = render(aFeedPart(slices, 3))
      theEndIsInView(true)

      rerender(aFeedPart(slices, 4))

      expect(animated.mock.contexts.map((item) => (item as Element).textContent)).toEqual(['Ligne 4'])
    })
  })

  describe('what it says', () => {
    it('says that the next slice loads', () => {
      renderTheList(someSlices({ isFetchingNextPage: true }))

      expect(screen.getByRole('status')).toHaveTextContent('Chargement…')
    })
    it('says that nothing follows once everything is loaded', () => {
      renderTheList(someSlices({ hasNextPage: false }))

      expect(screen.getByRole('status')).toHaveTextContent('Fin de la liste')
    })

    it('keeps quiet at its end when it is one part of a longer whole, as a feed’s part', () => {
      render(
        <ContinuousList slices={someSlices({ hasNextPage: false })} loaded={3} saysItsEnd={false}>
          <Rows count={3} />
        </ContinuousList>,
      )

      expect(screen.getByRole('status')).toBeEmptyDOMElement()
    })

    it('sets what it says and « Charger plus » where its holder places them, as a feed on its rule', () => {
      render(
        <ContinuousList slices={someSlices()} loaded={3} className="justify-start ps-11.5">
          <Rows count={3} />
        </ContinuousList>,
      )

      expect(screen.getByRole('status')).toHaveClass('justify-start', 'ps-11.5')
      expect(screen.getByRole('status')).not.toHaveClass('justify-center')
      expect(screen.getByRole('button', { name: 'Charger plus' }).parentElement).toHaveClass(
        'justify-start',
        'ps-11.5',
      )
    })
  })

  describe('for a screen reader', () => {
    it('keeps « Charger plus », hidden from sight, which asks for the next slice', async () => {
      const slices = someSlices()
      renderTheList(slices)
      const loadMore = screen.getByRole('button', { name: 'Charger plus' })

      await userEvent.click(loadMore)

      expect(slices.fetchNextPage).toHaveBeenCalledOnce()
      expect(loadMore).toHaveClass('sr-only')
    })
    it('keeps « Charger plus » disabled while a slice loads, so that a second press does not restart it', () => {
      renderTheList(someSlices({ isFetchingNextPage: true }))

      expect(screen.getByRole('button', { name: 'Charger plus' })).toBeDisabled()
    })

    it('shows « Charger plus » once a slice failed, so that the member asks again', () => {
      renderTheList(someSlices({ isFetchNextPageError: true }))

      expect(screen.getByRole('button', { name: 'Charger plus' })).not.toHaveClass('sr-only')
    })

    it('leaves out « Charger plus » once nothing follows', () => {
      renderTheList(someSlices({ hasNextPage: false }))

      expect(screen.queryByRole('button', { name: 'Charger plus' })).not.toBeInTheDocument()
    })
  })

  describe('the rows a slice adds', () => {
    /** They fade in as they rise 4 px, in 220 ms on the enter curve. */
    const AN_ARRIVAL = {
      keyframes: [
        { opacity: 0, transform: 'translateY(4px)' },
        { opacity: 1, transform: 'none' },
      ],
      options: { duration: 220, easing: 'cubic-bezier(0, 0, 0.2, 1)' },
    }

    /** The rows animated, by their text, and how. */
    const animated = vi.fn<(row: string | null, keyframes: unknown, options: unknown) => void>()

    beforeEach(() => {
      animated.mockReset()
      vi.spyOn(Element.prototype, 'animate').mockImplementation(function (this: Element, keyframes, options) {
        animated(this.textContent, keyframes, options)
        return new EventTarget() as Animation
      })
      theSystemReducesMotion(false)
    })

    afterEach(() => {
      vi.restoreAllMocks()
    })

    it('makes the rows of the next slice arrive with a short animation', () => {
      const slices = someSlices()
      const { rerender } = renderTheList(slices)
      theEndIsInView(true)

      rerender(theList(slices, 5))

      expect(animated.mock.calls).toEqual([
        ['Ligne 4', AN_ARRIVAL.keyframes, AN_ARRIVAL.options],
        ['Ligne 5', AN_ARRIVAL.keyframes, AN_ARRIVAL.options],
      ])
    })

    it('animates only the rows of the latest slice', () => {
      const slices = someSlices()
      const { rerender } = renderTheList(slices)
      theEndIsInView(true)
      rerender(theList(slices, 5))
      rerender(theList({ ...slices, isFetchingNextPage: true }, 5))
      animated.mockReset()

      rerender(theList(slices, 7))

      expect(animated.mock.calls.map(([row]) => row)).toEqual(['Ligne 6', 'Ligne 7'])
    })

    it('leaves the rows still when the list grew without asking for its next slice, as a new search does', () => {
      const slices = someSlices()
      const { rerender } = renderTheList(slices)

      rerender(theList(slices, 5))

      expect(animated).not.toHaveBeenCalled()
    })

    it('leaves the arriving rows still under the system’s « réduire les animations »', () => {
      theSystemReducesMotion(true)
      const slices = someSlices()
      const { rerender } = renderTheList(slices)
      theEndIsInView(true)

      rerender(theList(slices, 5))

      expect(animated).not.toHaveBeenCalled()
      expect(screen.getByRole('button', { name: 'Ligne 5' })).toBeInTheDocument()
    })
  })
})

/** Sets the system's « réduire les animations » setting. */
function theSystemReducesMotion(reduces: boolean) {
  vi.stubGlobal('matchMedia', (query: string) => ({
    matches: reduces && query === '(prefers-reduced-motion: reduce)',
  }))
}
