import { describe, expect, it } from 'vitest'
import { type Artifact, staleArtifacts } from './stale-artifacts.ts'

const anArtifact = (id: number, name: string, createdAt: string): Artifact => ({
  id,
  name,
  created_at: createdAt,
})

describe('the mutation artifacts a re-run leaves stale', () => {
  it("are a shard's older artifacts, its newest kept, whatever their ids", () => {
    const failed = anArtifact(200, 'shard-front-4-of-5', '2026-12-07T09:28:50Z')
    const passed = anArtifact(100, 'shard-front-4-of-5', '2026-12-07T09:49:29Z')

    expect(staleArtifacts([failed, passed], ['front'])).toEqual([failed])
  })

  it('are every summary of a part mutated in shards, which its summary job publishes again', () => {
    const first = anArtifact(1, 'mutation-front', '2026-12-07T09:42:27Z')
    const second = anArtifact(2, 'mutation-front', '2026-12-07T09:49:50Z')

    expect(staleArtifacts([first, second], ['front'])).toEqual([first, second])
  })

  it("leave the other jobs' artifacts, which the mutation jobs never replace", () => {
    const first = anArtifact(1, 'e2e-report', '2026-12-07T09:42:27Z')
    const second = anArtifact(2, 'e2e-report', '2026-12-07T09:49:50Z')

    expect(staleArtifacts([first, second], [])).toEqual([])
  })

  it('are the older summaries of a part mutated in a single job, its newest kept', () => {
    const failed = anArtifact(200, 'mutation-core', '2026-12-07T09:28:19Z')
    const passed = anArtifact(100, 'mutation-core', '2026-12-07T09:51:02Z')

    expect(staleArtifacts([failed, passed], ['front'])).toEqual([failed])
  })

  it("are a failed shard's empty artifact and the part's two summaries, in a real run where shard 4 of 5 failed and then passed", () => {
    const artifactsOfTheRun = [
      anArtifact(16048325881, 'mutation-front', '2026-12-07T09:49:50Z'),
      anArtifact(16047450021, 'shard-front-3-of-5', '2026-12-07T09:31:10Z'),
      anArtifact(16047436974, 'shard-front-1-of-5', '2026-12-07T09:42:08Z'),
      anArtifact(16047420204, 'shard-front-2-of-5', '2026-12-07T09:32:29Z'),
      anArtifact(16047416817, 'mutation-front', '2026-12-07T09:42:27Z'),
      anArtifact(16046901604, 'shard-front-4-of-5', '2026-12-07T09:28:50Z'),
      anArtifact(16046863283, 'shard-front-4-of-5', '2026-12-07T09:49:29Z'),
      anArtifact(16046815757, 'mutation-core', '2026-12-07T09:28:19Z'),
      anArtifact(16045289917, 'shard-front-5-of-5', '2026-12-07T09:31:21Z'),
    ]

    const stale = staleArtifacts(artifactsOfTheRun, ['front']).map((artifact) => artifact.id)

    expect(stale.toSorted()).toEqual([16046901604, 16047416817, 16048325881])
  })
})
