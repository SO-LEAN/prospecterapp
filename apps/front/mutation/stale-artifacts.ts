/**
 * The mutation artifacts a re-run leaves stale. A re-run keeps the earlier attempts' artifacts under the same names.
 * download-artifact, like gh run download, then takes one per name by its id, which does not follow its date. The CI's
 * job `mutation attempts` removes these (.github/workflows/ci.yml, docs/architecture/workflow.md).
 */

/** An artifact of a workflow run, as GitHub's REST API lists it. */
export type Artifact = { id: number; name: string; created_at: string }

/** The artifacts the mutation jobs publish: a shard's, and a part's summary. */
const isAMutationArtifact = (artifact: Artifact) => /^(shard|mutation)-/.test(artifact.name)

const byDate = (one: Artifact, other: Artifact) => one.created_at.localeCompare(other.created_at)

/** The artifacts a newer one of the same name replaced. */
const olderThanTheNewest = (artifacts: Artifact[]) => artifacts.toSorted(byDate).slice(0, -1)

/**
 * Each mutation artifact that a newer one with the same name replaced, and every summary of a part mutated in shards,
 * which its summary job publishes again from the shards kept.
 */
export function staleArtifacts(artifacts: Artifact[], partsInShards: string[]): Artifact[] {
  const summariesPublishedAgain = new Set(partsInShards.map((part) => `mutation-${part}`))
  const byName = Object.groupBy(artifacts.filter(isAMutationArtifact), (artifact) => artifact.name)
  return Object.entries(byName).flatMap(([name, named = []]) =>
    summariesPublishedAgain.has(name) ? named : olderThanTheNewest(named),
  )
}
