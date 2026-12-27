import config, { THE_SPA_TESTS } from '../vite.config'

/** Longer waits for the screens, which Stryker's first run slows down (`screen-waits.ts`), after the SPA's own setup. */
const THE_SCREEN_WAITS = './mutation/screen-waits.ts'

/**
 * The tests the SPA's mutation runs: the `spa` project only. The tools' tests cover no line of the SPA, and each
 * static mutant would run them all (docs/architecture/tests.md).
 */
export default {
  ...config,
  test: {
    ...config.test,
    projects: [{ ...THE_SPA_TESTS, test: { ...THE_SPA_TESTS.test, setupFiles: [THE_SCREEN_WAITS] } }],
  },
}
