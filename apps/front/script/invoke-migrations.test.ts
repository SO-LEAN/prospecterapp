import { spawnSync } from 'node:child_process'
import { chmodSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

/** The script a deployment runs to have an instance's migrations function run its pending migrations (make migrate). */
const INVOKE_MIGRATIONS = resolve('../../make/invoke-migrations.sh')

/**
 * The AWS CLI as the script calls it. It logs each call in $CALLS. The wait fails when $WAIT_FAILS is set. The
 * invocation fails when $INVOKE_FAILS is set. Otherwise it writes $FUNCTION_ANSWER in its outfile, its last argument, and prints $FUNCTION_ERROR, None by default, as
 * --query FunctionError --output text does.
 */
const AWS_CLI = `#!/bin/sh
echo "$*" >> "$CALLS"
case "$1 $2" in
  'lambda wait') test -z "$WAIT_FAILS" ;;
  'lambda invoke')
    test -z "$INVOKE_FAILS" || exit 254
    for outfile in "$@"; do :; done
    printf '%s' "$FUNCTION_ANSWER" > "$outfile"
    echo "\${FUNCTION_ERROR:-None}" ;;
esac
`

type Run = { status: number | null; output: string; calls: string[] }

function invokedOn(instance: string, env: Record<string, string>): Run {
  const folder = mkdtempSync(join(tmpdir(), 'invoke-migrations-'))
  mkdirSync(join(folder, 'bin'))
  writeFileSync(join(folder, 'bin/aws'), AWS_CLI)
  chmodSync(join(folder, 'bin/aws'), 0o755)
  const calls = join(folder, 'calls')
  writeFileSync(calls, '')
  const run = spawnSync('sh', [INVOKE_MIGRATIONS, instance], {
    env: { ...process.env, PATH: `${join(folder, 'bin')}:${process.env.PATH}`, CALLS: calls, ...env },
    encoding: 'utf8',
  })
  return { status: run.status, output: run.stdout, calls: readFileSync(calls, 'utf8').trim().split('\n') }
}

const ANSWERED = '{"exitCode":0,"output":"No migration was pending."}'

describe("a deployment runs the pending migrations in its instance's migrations function", () => {
  it("invokes the instance's function once its update is done, and prints its answer", () => {
    const run = invokedOn('dev', { FUNCTION_ANSWER: ANSWERED })

    expect(run.status).toBe(0)
    expect(run.output).toContain(ANSWERED)
    expect(run.calls[0]).toBe('lambda wait function-updated-v2 --function-name prospecter-dev-api-migrations')
    expect(run.calls[1]).toMatch(
      /^lambda invoke --function-name prospecter-dev-api-migrations .*--payload "app:migrations:run" /,
    )
  })

  it('fails when the migrations failed, after printing what the command said', () => {
    const failed =
      '{"errorType":"Bref\\\\ConsoleRuntime\\\\CommandFailed","errorMessage":"20261230093000 campaigns failed"}'

    const run = invokedOn('prod', { FUNCTION_ANSWER: failed, FUNCTION_ERROR: 'Unhandled' })

    expect(run.status).not.toBe(0)
    expect(run.output).toContain('20261230093000 campaigns failed')
  })

  it('fails without invoking the function when its update does not end', () => {
    const run = invokedOn('dev', { FUNCTION_ANSWER: ANSWERED, WAIT_FAILS: 'yes' })

    expect(run.status).not.toBe(0)
    expect(run.calls).toEqual([
      'lambda wait function-updated-v2 --function-name prospecter-dev-api-migrations',
    ])
  })

  it('fails when the function cannot be invoked', () => {
    const run = invokedOn('dev', { INVOKE_FAILS: 'yes' })

    expect(run.status).not.toBe(0)
  })
})
