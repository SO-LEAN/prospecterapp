import { spawnSync } from 'node:child_process'
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { describe, expect, it, onTestFinished } from 'vitest'

/** The script that lists the deployed changes the local code lacks, before a command on an instance (make/aws.mk). */
const MISSING_DEPLOYED_CHANGES = resolve('../../make/missing-deployed-changes.sh')

/** The branch an instance deploys, and the local code's branch. */
const DEPLOYED = 'main'
const LOCAL = 'dev'

const AN_AUTHOR = {
  GIT_AUTHOR_NAME: 'A developer',
  GIT_AUTHOR_EMAIL: 'developer@example.com',
  GIT_COMMITTER_NAME: 'A developer',
  GIT_COMMITTER_EMAIL: 'developer@example.com',
}

function git(repository: string, ...args: string[]): string {
  const run = spawnSync('git', args, {
    cwd: repository,
    env: { ...process.env, ...AN_AUTHOR },
    encoding: 'utf8',
  })
  if (run.status !== 0) {
    throw new Error(`git ${args.join(' ')} failed: ${run.stderr}`)
  }
  return run.stdout.trim()
}

/** A repository whose dev branch, the local code, was released on main once. */
function aReleasedRepository(): string {
  const repository = mkdtempSync(join(tmpdir(), 'missing-deployed-changes-'))
  onTestFinished(() => rmSync(repository, { recursive: true, force: true }))
  git(repository, 'init', '-q', '-b', LOCAL)
  commit(repository, 'Dockerfile', 'FROM php:8.5.11\n', 'feat: run on PHP 8.5.11')
  git(repository, 'branch', DEPLOYED)
  return repository
}

function commit(repository: string, file: string, content: string, subject: string): string {
  writeFileSync(join(repository, file), content)
  git(repository, 'add', file)
  git(repository, 'commit', '-q', '-m', subject)
  return git(repository, 'rev-parse', 'HEAD')
}

/** A hotfix committed on the deployed branch. */
function hotfix(repository: string, file: string, content: string, subject: string): string {
  git(repository, 'switch', '-q', DEPLOYED)
  const hotfixCommit = commit(repository, file, content, subject)
  git(repository, 'switch', '-q', LOCAL)
  return hotfixCommit
}

/** The deployed branch receives the local branch by a merge commit. */
function release(repository: string): void {
  git(repository, 'switch', '-q', DEPLOYED)
  git(repository, 'merge', '-q', '--no-ff', '-m', 'release: next version', LOCAL)
  git(repository, 'switch', '-q', LOCAL)
}

function shortHash(repository: string, commitHash: string): string {
  return git(repository, 'rev-parse', '--short', commitHash)
}

/** The deployed changes that the local branch lacks, as the script prints them when run in the given directory. */
function missingDeployedChanges(repository: string, directory = '.'): string {
  const run = spawnSync('sh', [MISSING_DEPLOYED_CHANGES, DEPLOYED], {
    cwd: join(repository, directory),
    encoding: 'utf8',
  })
  return run.stdout.trim()
}

describe('a hotfix that the local code lacks', () => {
  it('is missing, by its short hash and its subject', () => {
    const repository = aReleasedRepository()
    const deployedHotfix = hotfix(repository, 'Dockerfile', 'FROM php:8.5.12\n', 'fix: run on PHP 8.5.12')

    expect(missingDeployedChanges(repository)).toBe(
      `${shortHash(repository, deployedHotfix)} fix: run on PHP 8.5.12`,
    )
  })
  it("is missing while the local code holds another hotfix's cherry-pick", () => {
    const repository = aReleasedRepository()
    commit(repository, 'LICENSE', 'MIT\n', 'docs: license Prospecter')
    const cherryPickedHotfix = hotfix(
      repository,
      'SECURITY.md',
      'Report a flaw privately.\n',
      'docs: say how to report a flaw',
    )
    git(repository, 'cherry-pick', cherryPickedHotfix)
    const deployedHotfix = hotfix(repository, 'Dockerfile', 'FROM php:8.5.12\n', 'fix: run on PHP 8.5.12')

    expect(missingDeployedChanges(repository)).toBe(
      `${shortHash(repository, deployedHotfix)} fix: run on PHP 8.5.12`,
    )
  })
})

describe('a hotfix to a file that the local code changed otherwise', () => {
  it('is missing', () => {
    const repository = aReleasedRepository()
    commit(repository, 'Dockerfile', 'FROM php:8.5.11\nRUN apk add git\n', 'chore: give the image git')
    const deployedHotfix = hotfix(repository, 'Dockerfile', 'FROM php:8.5.12\n', 'fix: run on PHP 8.5.12')

    expect(missingDeployedChanges(repository)).toBe(
      `${shortHash(repository, deployedHotfix)} fix: run on PHP 8.5.12`,
    )
  })
})

describe('a hotfix that the local code holds as a cherry-pick no release merged yet', () => {
  it('is not missing', () => {
    const repository = aReleasedRepository()
    commit(repository, 'LICENSE', 'MIT\n', 'docs: license Prospecter')
    const deployedHotfix = hotfix(repository, 'Dockerfile', 'FROM php:8.5.12\n', 'fix: run on PHP 8.5.12')
    git(repository, 'cherry-pick', deployedHotfix)

    expect(missingDeployedChanges(repository)).toBe('')
  })
})

describe('a release that the deployed branch merged', () => {
  it('is not missing: the deployed branch receives the local one by merge commits', () => {
    const repository = aReleasedRepository()
    commit(repository, 'LICENSE', 'MIT\n', 'docs: license Prospecter')
    release(repository)

    expect(missingDeployedChanges(repository)).toBe('')
  })
})

describe('a hotfix that the local code holds as a cherry-pick', () => {
  it('is not missing once a release merged the cherry-pick into the deployed branch', () => {
    const repository = aReleasedRepository()
    commit(repository, 'LICENSE', 'MIT\n', 'docs: license Prospecter')
    const deployedHotfix = hotfix(repository, 'Dockerfile', 'FROM php:8.5.12\n', 'fix: run on PHP 8.5.12')
    git(repository, 'cherry-pick', deployedHotfix)
    release(repository)
    commit(repository, 'README.md', 'Prospecter\n', 'docs: describe Prospecter')

    expect(missingDeployedChanges(repository)).toBe('')
  })
})

describe("a hotfix cherry-picked, seen from one of the repository's folders", () => {
  it('is not missing', () => {
    const repository = aReleasedRepository()
    commit(repository, 'LICENSE', 'MIT\n', 'docs: license Prospecter')
    const deployedHotfix = hotfix(repository, 'Dockerfile', 'FROM php:8.5.12\n', 'fix: run on PHP 8.5.12')
    git(repository, 'cherry-pick', deployedHotfix)
    release(repository)
    mkdirSync(join(repository, 'api'))

    expect(missingDeployedChanges(repository, 'api')).toBe('')
  })
})
