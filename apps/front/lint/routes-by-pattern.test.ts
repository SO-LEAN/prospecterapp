import { spawnSync } from 'node:child_process'
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { describe, expect, it } from 'vitest'

const BIOME = join(import.meta.dirname, '../node_modules/.bin/biome')
const THE_RULE = join(import.meta.dirname, 'routes-by-pattern.grit')
const ONLY_THE_RULE = { linter: { rules: { recommended: false } }, plugins: [THE_RULE] }
const ANNOTATION = /^::error title=plugin,file=([^,]+),line=(\d+),[^:]*::(.*)$/

type Refusal = { file: string; line: number; message: string }

/** Lints a journey with the rule alone, in a project of its own: what the rule refuses, by line. */
function refusalsOf(journey: string): Refusal[] {
  const project = mkdtempSync(join(tmpdir(), 'routes-by-pattern-'))
  try {
    writeFileSync(join(project, 'biome.json'), JSON.stringify(ONLY_THE_RULE))
    writeFileSync(join(project, 'journey.spec.ts'), journey)
    const lint = spawnSync(BIOME, ['lint', '--reporter=github', 'journey.spec.ts'], {
      cwd: project,
      encoding: 'utf8',
    })
    return lint.stdout
      .split('\n')
      .map((line) => ANNOTATION.exec(line))
      .filter((annotation) => annotation !== null)
      .map(([, file, line, message]) => ({ file: file ?? '', line: Number(line), message: message ?? '' }))
  } finally {
    rmSync(project, { recursive: true, force: true })
  }
}

function linesRefused(journey: string): number[] {
  return refusalsOf(journey).map((refusal) => refusal.line)
}

describe('the rule of the journeys’ routes', () => {
  it('refuses a route by function, naming its file, its line and the rule', () => {
    const [refusal] = refusalsOf(
      `await page.route((url) => url.pathname === '/api/me', (route) => route.abort())\n`,
    )

    expect(refusal).toEqual({
      file: expect.stringMatching(/\/journey\.spec\.ts$/),
      line: 1,
      message:
        'A journey routes by pattern (a glob, a RegExp, a URLPattern), never by function: a function makes Playwright ask the journey about each request the page sends (docs/architecture/tests.md).',
    })
  })

  it('refuses every way of routing by function, on a page or a context', () => {
    const journey = [
      `await context.route((url) => url.hostname !== 'prospecter.localhost', (route) => route.abort())`,
      `await page.route(function (url) { return url.pathname === '/api/me' }, (route) => route.abort())`,
      `await page.unroute((url) => url.pathname === '/api/me')`,
      `await context.routeWebSocket((url) => url.hostname !== 'prospecter.localhost', (socket) => socket.close())`,
    ].join('\n')

    expect(linesRefused(journey)).toEqual([1, 2, 3, 4])
  })

  it('accepts a route by glob, by RegExp, by URLPattern or by a named pattern', () => {
    const journey = [
      `await context.route('https://tiles.openfreemap.org/styles/**', (route) => route.abort())`,
      `await context.route(/^https:\\/\\/elsewhere\\//, (route) => route.abort())`,
      `await page.route(new URLPattern({ pathname: '/api/me' }), (route) => route.abort())`,
      `await page.unroute(AN_ORGANIZATION)`,
      `await page.locator('form').evaluate((form) => form.reset())`,
    ].join('\n')

    expect(refusalsOf(journey)).toEqual([])
  })
})
