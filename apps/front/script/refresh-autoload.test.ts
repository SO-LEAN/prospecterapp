import { spawnSync } from 'node:child_process'
import {
  chmodSync,
  existsSync,
  mkdirSync,
  mkdtempSync,
  readFileSync,
  rmSync,
  utimesSync,
  writeFileSync,
} from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

/** The script a PHP project's test targets run before their tests (make/refresh-autoload.sh). */
const REFRESH_AUTOLOAD = resolve('../../make/refresh-autoload.sh')

/** Composer's double: it writes the arguments of each call on a line of the file $CALLS, then exits with $COMPOSER_EXIT. */
const COMPOSER = `#!/bin/sh
echo "$@" >> "$CALLS"
exit "$COMPOSER_EXIT"
`
const COMPOSER_SUCCEEDS = 0
const COMPOSER_FAILS = 3

/** The times of the project's files, in seconds since the epoch: vendor's install, then a change an hour later. */
const INSTALLED = 1_000_000_000
const AN_HOUR_LATER = INSTALLED + 3_600

/** A PHP project whose vendor is installed, with Composer's double on the path. */
function anInstalledProject(): string {
  const project = mkdtempSync(join(tmpdir(), 'refresh-autoload-'))
  mkdirSync(join(project, 'vendor/composer'), { recursive: true })
  mkdirSync(join(project, 'bin'))
  writeFileSync(join(project, 'bin/composer'), COMPOSER)
  chmodSync(join(project, 'bin/composer'), 0o755)
  writeAt(project, 'composer.json', INSTALLED)
  writeAt(project, 'composer.lock', INSTALLED)
  writeAt(project, 'vendor/composer/installed.json', INSTALLED)
  writeAt(project, 'vendor/autoload.php', INSTALLED)
  return project
}

function writeAt(project: string, file: string, time: number): void {
  writeFileSync(join(project, file), '')
  utimesSync(join(project, file), time, time)
}

function callsOf(project: string): string {
  return join(project, 'composer-calls')
}

/** Runs the script in the project, Composer exiting with the given status, and gives the script's exit status. */
function refresh(project: string, composerExit = COMPOSER_SUCCEEDS): number | null {
  return spawnSync('sh', [REFRESH_AUTOLOAD], {
    cwd: project,
    env: withComposersDouble(project, composerExit),
  }).status
}

/** The environment that puts Composer's double first on the path, exiting with the given status. */
function withComposersDouble(project: string, composerExit = COMPOSER_SUCCEEDS): NodeJS.ProcessEnv {
  return {
    ...process.env,
    PATH: `${join(project, 'bin')}:${process.env.PATH}`,
    CALLS: callsOf(project),
    COMPOSER_EXIT: String(composerExit),
  }
}

/** Composer's calls in the project so far. */
function composerCalls(project: string): string[] {
  const calls = callsOf(project)
  return existsSync(calls) ? readFileSync(calls, 'utf8').trim().split('\n') : []
}

function composerCallsOnRefresh(project: string): string[] {
  refresh(project)
  return composerCalls(project)
}

describe("the autoload of a PHP project's vendor", () => {
  it('is written again when composer.json has changed since', () => {
    const project = anInstalledProject()
    writeAt(project, 'composer.json', AN_HOUR_LATER)

    expect(composerCallsOnRefresh(project)).toEqual(['dump-autoload --quiet'])
  })

  it('is written again when composer.lock has changed since', () => {
    const project = anInstalledProject()
    writeAt(project, 'composer.lock', AN_HOUR_LATER)

    expect(composerCallsOnRefresh(project)).toEqual(['dump-autoload --quiet'])
  })

  it('is written again once only, even when Composer finds nothing to change in it', () => {
    const project = anInstalledProject()
    writeAt(project, 'composer.json', AN_HOUR_LATER)
    composerCallsOnRefresh(project)

    expect(composerCallsOnRefresh(project)).toEqual(['dump-autoload --quiet'])
  })

  it('is left as it is when neither composer.json nor composer.lock has changed since', () => {
    expect(composerCallsOnRefresh(anInstalledProject())).toEqual([])
  })

  it('is written again on the next run when Composer failed to write it', () => {
    const project = anInstalledProject()
    writeAt(project, 'composer.json', AN_HOUR_LATER)
    refresh(project, COMPOSER_FAILS)

    expect(composerCallsOnRefresh(project)).toEqual(['dump-autoload --quiet', 'dump-autoload --quiet'])
  })
})

describe('the tests of a PHP project whose autoload is up to date', () => {
  it('run: the script succeeds', () => {
    expect(refresh(anInstalledProject())).toBe(0)
  })
})

describe('the tests of a PHP project whose autoload Composer wrote again', () => {
  it('run: the script succeeds', () => {
    const project = anInstalledProject()
    writeAt(project, 'composer.json', AN_HOUR_LATER)

    expect(refresh(project)).toBe(0)
  })
})

describe('the tests of a PHP project whose autoload Composer failed to write', () => {
  it("do not run: the script fails with Composer's status", () => {
    const project = anInstalledProject()
    writeAt(project, 'composer.json', AN_HOUR_LATER)

    expect(refresh(project, COMPOSER_FAILS)).toBe(COMPOSER_FAILS)
  })
})

describe('the tests of a PHP project whose dependencies were never installed', () => {
  it('do not run: the script fails, says which command installs them and leaves Composer alone', () => {
    const project = anInstalledProject()
    rmSync(join(project, 'vendor'), { recursive: true })

    const run = spawnSync('sh', [REFRESH_AUTOLOAD], {
      cwd: project,
      encoding: 'utf8',
      env: withComposersDouble(project),
    })

    expect(run.status).toBe(1)
    expect(run.stderr).toBe(
      "The Composer dependencies are not installed: run make vendor from the repository's root.\n",
    )
    expect(composerCalls(project)).toEqual([])
  })
})
