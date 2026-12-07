import { configure } from '@testing-library/react'

/**
 * Stryker's first run instruments every test to record its coverage, with one runner per processor. On the CI's runner,
 * a screen that usually renders in a few hundred milliseconds then took more than Testing Library's 1 s, and its findBy
 * failed the whole run. The SPA's mutation judges what a test asserts, not how fast a screen renders: its waits get 5 s.
 * A wait that sets its own timeout keeps it.
 */
const A_SCREEN_WAIT_UNDER_MUTATION_MS = 5_000

configure({ asyncUtilTimeout: A_SCREEN_WAIT_UNDER_MUTATION_MS })
