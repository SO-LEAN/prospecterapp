import { afterEach, beforeEach } from 'vitest'

/** The media query of a phone's screen, below 768 px. */
const A_PHONE = '(max-width: 767px)'

/** Gives each test of the block a phone's screen. */
export function onAPhone() {
  const theTestsMatchMedia = window.matchMedia

  beforeEach(() => {
    window.matchMedia = (query: string) =>
      ({
        matches: query === A_PHONE,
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
