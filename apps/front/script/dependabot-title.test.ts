import { spawnSync } from 'node:child_process'
import { chmodSync, existsSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

/** The script the title check runs on a Dependabot pull request (.github/workflows/pull-request-title.yml). */
const DEPENDABOT_TITLE = resolve('../../make/dependabot-title.sh')

/**
 * The GitHub CLI's double: it answers the pull request's commits with $COMMIT, refuses the renaming when $REFUSED is
 * set, and writes each call as a line of $CALLS.
 */
const GH = `#!/bin/sh
echo "$@" >> "$CALLS"
case "$*" in
*--jq*) cat "$COMMIT" ;;
*PATCH*) [ -z "$REFUSED" ] || { echo 'HTTP 403: Resource not accessible by integration' >&2; exit 1; } ;;
esac
`

const A_SINGLE_UPDATE_IN_A_GROUP =
  'chore: Bump amazon/aws-cli from 2.44.7 to 2.44.8 in /docker/lambda in the docker group across 1 directory'

const ITS_COMMIT =
  'chore: Bump amazon/aws-cli\n\nBumps the docker group with 1 update in the /docker/lambda directory: amazon/aws-cli.\n'

interface Renaming {
  status: number | null
  printed: string
  calls: string[]
}

/**
 * What the script prints and asks GitHub when the pull request 749 of o/r, whose commit is ITS_COMMIT, has this title,
 * and how it ends. GitHub refuses the renaming when refused is true.
 */
function dependabotTitleOf(title: string, refused = false): Renaming {
  const folder = mkdtempSync(join(tmpdir(), 'dependabot-title-'))
  mkdirSync(join(folder, 'bin'))
  writeFileSync(join(folder, 'bin/gh'), GH)
  chmodSync(join(folder, 'bin/gh'), 0o755)
  writeFileSync(join(folder, 'commit'), ITS_COMMIT)
  const calls = join(folder, 'calls')
  const run = spawnSync('sh', [DEPENDABOT_TITLE, 'o/r', '749', title], {
    encoding: 'utf8',
    env: {
      ...process.env,
      PATH: `${join(folder, 'bin')}:${process.env.PATH}`,
      CALLS: calls,
      COMMIT: join(folder, 'commit'),
      REFUSED: refused ? 'yes' : '',
    },
  })
  return {
    status: run.status,
    printed: run.stdout,
    calls: existsSync(calls) ? readFileSync(calls, 'utf8').trimEnd().split('\n') : [],
  }
}

describe("a Dependabot pull request's title", () => {
  it("becomes its commit's subject when it breaks the rule", () => {
    expect(dependabotTitleOf(A_SINGLE_UPDATE_IN_A_GROUP)).toEqual({
      status: 0,
      printed: 'chore: Bump amazon/aws-cli\n',
      calls: [
        'api repos/o/r/pulls/749/commits --jq .[-1].commit.message',
        'api --method PATCH repos/o/r/pulls/749 -f title=chore: Bump amazon/aws-cli',
      ],
    })
  })

  it('stays as it is when it keeps the rule', () => {
    expect(dependabotTitleOf('chore: Bump the docker group across 2 directories with 2 updates')).toEqual({
      status: 0,
      printed: '',
      calls: [],
    })
  })

  it('fails the check when GitHub refuses to rename the pull request', () => {
    expect(dependabotTitleOf(A_SINGLE_UPDATE_IN_A_GROUP, true)).toEqual({
      status: 1,
      printed: '',
      calls: [
        'api repos/o/r/pulls/749/commits --jq .[-1].commit.message',
        'api --method PATCH repos/o/r/pulls/749 -f title=chore: Bump amazon/aws-cli',
      ],
    })
  })
})
