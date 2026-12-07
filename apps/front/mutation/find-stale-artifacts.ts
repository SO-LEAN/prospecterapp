/**
 * Prints the id of each mutation artifact a re-run left stale, one per line, from the run's artifacts (a JSON array, as
 * GitHub's REST API lists them) and the parts mutated in shards (a JSON array). This file only reads and prints; what
 * it prints is decided and tested in `stale-artifacts.ts`.
 * node apps/front/mutation/find-stale-artifacts.ts <artifacts.json> <parts in shards> (make mutation-stale-artifacts).
 */
import { readFileSync } from 'node:fs'
import { type Artifact, staleArtifacts } from './stale-artifacts.ts'

const [artifactsFile, partsInShards] = process.argv.slice(2)
if (artifactsFile === undefined || partsInShards === undefined) {
  throw new Error(
    'Usage: node apps/front/mutation/find-stale-artifacts.ts <artifacts.json> <parts in shards>',
  )
}

const artifacts: Artifact[] = JSON.parse(readFileSync(artifactsFile, 'utf8'))
const stale = staleArtifacts(artifacts, JSON.parse(partsInShards))

process.stdout.write(stale.map((artifact) => `${artifact.id}\n`).join(''))
