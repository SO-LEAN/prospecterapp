import { spawnSync } from 'node:child_process'
import { join } from 'node:path'
import { describe, expect, it } from 'vitest'

const FRONT = join(import.meta.dirname, '..')
const VITEST = join(FRONT, 'node_modules/.bin/vitest')
const THE_SPAS_MUTATION_CONFIG = 'mutation/vitest-spa.config.ts'
const THE_FRONTS_CONFIG = 'vite.config.ts'
/** Vitest loads the front's configuration, its plugins included, twice as slow while `make ci` runs beside. */
const TIMEOUT_OF_A_LISTING = 60_000

/** The test files Vitest finds with a configuration, by their path from the front, without running them. */
function testFilesOf(config: string): string[] {
  const listing = spawnSync(VITEST, ['list', '--filesOnly', '--config', config], {
    cwd: FRONT,
    encoding: 'utf8',
    env: { PATH: process.env.PATH, HOME: process.env.HOME },
  })
  if (listing.status !== 0) throw new Error(`vitest list failed: ${listing.stderr}`)
  return listing.stdout
    .split('\n')
    .map(pathOfAListedFile)
    .filter((file) => file !== '')
}

/** Vitest lists a file as `[project] path`. */
function pathOfAListedFile(line: string): string {
  return line.replace(/^\[[^\]]+\] /, '').trim()
}

const isALintTest = (file: string) => file.startsWith('lint/')

describe('the tests the mutation of the SPA runs', () => {
  it(
    'leave out the tests of the lint rules, which cover no line of the SPA',
    () => {
      expect(testFilesOf(THE_SPAS_MUTATION_CONFIG).filter(isALintTest)).toEqual([])
    },
    TIMEOUT_OF_A_LISTING,
  )

  it(
    'leave them to the tests of the front',
    () => {
      expect(testFilesOf(THE_FRONTS_CONFIG).filter(isALintTest)).toContain('lint/real-clock.test.ts')
    },
    TIMEOUT_OF_A_LISTING,
  )
})
