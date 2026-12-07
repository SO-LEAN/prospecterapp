import { spawnSync } from 'node:child_process'
import { mkdtempSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { describe, expect, it } from 'vitest'

/** The script the CI's job `mutation stale artifacts` runs through make mutation-stale-artifacts. */
const FIND_STALE_ARTIFACTS = join(import.meta.dirname, 'find-stale-artifacts.ts')

function run(...args: string[]) {
  return spawnSync('node', [FIND_STALE_ARTIFACTS, ...args], { encoding: 'utf8' })
}

function aFileOf(artifacts: unknown[]): string {
  const file = join(mkdtempSync(join(tmpdir(), 'artifacts-')), 'artifacts.json')
  writeFileSync(file, JSON.stringify(artifacts))
  return file
}

describe('the stale mutation artifacts found from the command line', () => {
  it('are printed by their ids, one per line', () => {
    const artifacts = aFileOf([
      { id: 16046901604, name: 'shard-front-4-of-5', created_at: '2026-12-07T09:28:50Z' },
      { id: 16046863283, name: 'shard-front-4-of-5', created_at: '2026-12-07T09:49:29Z' },
    ])

    expect(run(artifacts, '["front"]').stdout).toBe('16046901604\n')
  })

  it('are not looked for when the parts mutated in shards are missing: the script prints its usage instead', () => {
    const finding = run(aFileOf([]))

    expect(finding.status).not.toBe(0)
    expect(finding.stderr).toContain(
      'Usage: node apps/front/mutation/find-stale-artifacts.ts <artifacts.json> <parts in shards>',
    )
  })
})
