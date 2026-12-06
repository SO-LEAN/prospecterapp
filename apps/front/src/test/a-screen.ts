import { afterEach, beforeEach } from 'vitest'
import { A_PHONE, A_WIDE_SCREEN } from '@/shared/hooks/use-matches-media'

/** Gives each test of the block a screen that matches one media query, and no other. */
function onAScreenMatching(theScreen: string) {
  const theTestsMatchMedia = window.matchMedia

  beforeEach(() => {
    window.matchMedia = (query: string) =>
      ({
        matches: query === theScreen,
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

/** Gives each test of the block a phone's screen. */
export const onAPhone = () => onAScreenMatching(A_PHONE)

/** Gives each test of the block a screen wide enough for a list's reading pane. */
export const onAWideScreen = () => onAScreenMatching(A_WIDE_SCREEN)
