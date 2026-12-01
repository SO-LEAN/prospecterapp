import { afterEach, beforeEach } from 'vitest'

/** The media query of a screen wide enough for a list's preview beside it (`lg`). */
const A_WIDE_SCREEN = '(min-width: 64rem)'

/** Gives each test of the block a screen wide enough for a list's reading pane. */
export function onAWideScreen() {
  const theTestsMatchMedia = window.matchMedia

  beforeEach(() => {
    window.matchMedia = (query: string) =>
      ({
        matches: query === A_WIDE_SCREEN,
        media: query,
        onchange: null,
        addEventListener() {},
        removeEventListener() {},
        addListener() {},
        removeListener() {},
        dispatchEvent: () => false,
      }) as MediaQueryList
  })

  afterEach(() => {
    window.matchMedia = theTestsMatchMedia
  })
}
