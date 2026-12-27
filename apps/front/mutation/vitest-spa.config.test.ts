import { spawnSync } from 'node:child_process'
import { readdirSync } from 'node:fs'
import { join } from 'node:path'
import { describe, expect, it } from 'vitest'

const FRONT = join(import.meta.dirname, '..')
const VITEST = join(FRONT, 'node_modules/.bin/vitest')
const THE_SPAS_MUTATION_CONFIG = 'mutation/vitest-spa.config.ts'
const THE_FRONTS_CONFIG = 'vite.config.ts'
/** Vitest loads the front's configuration and its plugins. While `make ci` runs alongside, that takes twice as long. */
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
const isAnSpaTest = (file: string) => file.startsWith('src/')

/** The lint rules' test files, as they sit on disk. */
function lintTestsOnDisk(): string[] {
  return readdirSync(join(FRONT, 'lint'))
    .filter((file) => file.endsWith('.test.ts'))
    .map((file) => `lint/${file}`)
    .sort()
}

describe("the tests the SPA's mutation runs", () => {
  it(
    "are the SPA's tests only, which leaves out the lint rules' tests",
    () => {
      const files = testFilesOf(THE_SPAS_MUTATION_CONFIG)

      expect(files).not.toEqual([])
      expect(files.filter((file) => !isAnSpaTest(file))).toEqual([])
    },
    TIMEOUT_OF_A_LISTING,
  )

  it(
    "leave the lint rules' tests to the front's tests",
    () => {
      expect(testFilesOf(THE_FRONTS_CONFIG).filter(isALintTest).sort()).toEqual(lintTestsOnDisk())
    },
    TIMEOUT_OF_A_LISTING,
  )
})

/** The setup files of each project Vitest resolves from a configuration, by their path from the front. */
function setupFilesOf(config: string): Record<string, string[]> {
  const resolving = spawnSync(
    'node',
    [
      '--input-type=module',
      '--eval',
      `import { createVitest } from 'vitest/node'
const vitest = await createVitest('test', { config: '${config}', watch: false })
const files = vitest.projects.map((project) => [project.name, project.config.setupFiles.map((file) => file.replace('${FRONT}/', ''))])
await vitest.close()
console.log(JSON.stringify(Object.fromEntries(files)))`,
    ],
    { cwd: FRONT, encoding: 'utf8', env: { PATH: process.env.PATH, HOME: process.env.HOME } },
  )
  if (resolving.status !== 0) throw new Error(`Vitest did not resolve ${config}: ${resolving.stderr}`)
  return JSON.parse(resolving.stdout.trim().split('\n').at(-1) ?? '{}')
}

describe("the SPA's tests under mutation", () => {
  it(
    "wait 5 s for a screen, which Stryker's first run slows down, after the SPA's own setup",
    () => {
      expect(setupFilesOf(THE_SPAS_MUTATION_CONFIG)).toEqual({
        spa: ['src/test/setup.ts', 'mutation/screen-waits.ts'],
      })
    },
    TIMEOUT_OF_A_LISTING,
  )
})
