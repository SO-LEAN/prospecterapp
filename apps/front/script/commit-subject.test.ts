import { spawnSync } from 'node:child_process'
import { chmodSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

/** The script the commit-msg hook runs on a message, and the CI on a branch's commits (make/commit-subject.sh). */
const COMMIT_SUBJECT = resolve('../../make/commit-subject.sh')

const A_BODY = 'The member sees at once why the form refuses the name.'

/** The hook's refusal of a message without a body. */
const NO_BODY_REFUSED = {
  status: 1,
  output: expect.stringMatching(
    /^Commit refused: the message has no body: say in it why the commit is needed/,
  ),
}

const TRAILERS =
  'Refs SO-LEAN/prospecterapp-backlog#642\n\nCo-Authored-By: A developer <developer@example.com>\n'

/**
 * Git's double for the CI's mode: a repository of commits, each a file named after its hash in $COMMITS, listed in the
 * file $COMMITS/order. It writes each call's arguments as a line of $CALLS.
 */
const GIT = `#!/bin/sh
echo "$@" >> "$CALLS"
format=
for argument; do
	case $argument in --format=*) format=\${argument#--format=} ;; esac
done
case $format in
%B) eval "commit=\\\${$#}"; cat "$COMMITS/$commit" ;;
*)
	tab=$(printf '\\t')
	while read -r commit; do
		printf '%s%s%s\\n' "$commit" "$tab" "$(head -n 1 "$COMMITS/$commit")"
	done < "$COMMITS/order"
	;;
esac
`

interface Judgement {
  status: number | null
  output: string
}

function aMessageFile(message: string): string {
  const file = join(mkdtempSync(join(tmpdir(), 'commit-subject-')), 'COMMIT_EDITMSG')
  writeFileSync(file, message)
  return file
}

/** What the commit-msg hook says of the message git is about to commit. */
function hookJudges(message: string): Judgement {
  const run = spawnSync('sh', [COMMIT_SUBJECT, aMessageFile(message)], { encoding: 'utf8' })
  return { status: run.status, output: run.stdout + run.stderr }
}

/** A repository whose commits, from the newest, have these hashes and messages, with git's double on the path. */
function aRepository(commits: Record<string, string>): string {
  const repository = mkdtempSync(join(tmpdir(), 'commit-subjects-'))
  mkdirSync(join(repository, 'bin'))
  writeFileSync(join(repository, 'bin/git'), GIT)
  chmodSync(join(repository, 'bin/git'), 0o755)
  mkdirSync(join(repository, 'commits'))
  for (const [hash, message] of Object.entries(commits)) {
    writeFileSync(join(repository, 'commits', hash), message)
  }
  writeFileSync(
    join(repository, 'commits/order'),
    Object.keys(commits)
      .map((hash) => `${hash}\n`)
      .join(''),
  )
  return repository
}

/** What the CI says of the commits these revisions list in the repository. */
function ciJudges(repository: string, ...revisions: string[]): Judgement {
  const run = spawnSync('sh', [COMMIT_SUBJECT, '--commits', ...revisions], {
    encoding: 'utf8',
    env: {
      ...process.env,
      PATH: `${join(repository, 'bin')}:${process.env.PATH}`,
      COMMITS: join(repository, 'commits'),
      CALLS: join(repository, 'calls'),
    },
  })
  return { status: run.status, output: run.stdout + run.stderr }
}

function gitCallsIn(repository: string): string[] {
  return readFileSync(join(repository, 'calls'), 'utf8').trim().split('\n')
}

describe('a commit whose message follows the rule', () => {
  it('is accepted by the hook, which says nothing', () => {
    expect(hookJudges(`fix: refuse an empty name\n\n${A_BODY}\n`)).toEqual({ status: 0, output: '' })
  })

  it('is accepted by the CI, which says nothing', () => {
    const repository = aRepository({ a1b2c3d: `fix: refuse an empty name\n\n${A_BODY}\n` })

    expect(ciJudges(repository, 'HEAD')).toEqual({ status: 0, output: '' })
  })
})

describe('a subject without a conventional type', () => {
  it('is refused by the hook, which names the types and keeps the message', () => {
    const file = aMessageFile(`refuse an empty name\n\n${A_BODY}\n`)

    const run = spawnSync('sh', [COMMIT_SUBJECT, file], { encoding: 'utf8' })

    expect(run.status).toBe(1)
    expect(run.stdout).toBe(
      'Commit refused: the subject "refuse an empty name" has no conventional type: start it with one of feat, fix, ' +
        `refactor, chore, docs, test, then ": ".\nYour message is kept in ${file}.\n`,
    )
  })

  it.each([
    'feat(front): refuse an empty name',
    'fix:refuse an empty name',
    'fix: ',
    'build: refuse an empty name',
  ])('is refused when it reads "%s"', (subject) => {
    expect(hookJudges(`${subject}\n\n${A_BODY}\n`)).toEqual({
      status: 1,
      output: expect.stringMatching(/^Commit refused: the subject ".*" has no conventional type: /),
    })
  })

  it.each(['feat', 'fix', 'refactor', 'chore', 'docs', 'test'])(
    'leaves out a subject that starts with "%s: "',
    (type) => {
      expect(hookJudges(`${type}: refuse an empty name\n\n${A_BODY}\n`).status).toBe(0)
    },
  )

  it('is refused by the CI, which names the commit', () => {
    const repository = aRepository({ a1b2c3d: `refuse an empty name\n\n${A_BODY}\n` })

    expect(ciJudges(repository, 'HEAD')).toEqual({
      status: 1,
      output:
        'Commit a1b2c3d: the subject "refuse an empty name" has no conventional type: start it with one of feat, ' +
        'fix, refactor, chore, docs, test, then ": ".\n',
    })
  })
})

describe('a subject over 72 characters', () => {
  const OF_73_CHARACTERS = `fix: refuse ${'a'.repeat(61)}`

  it('is refused by the hook, which gives its length', () => {
    expect(hookJudges(`${OF_73_CHARACTERS}\n\n${A_BODY}\n`).output).toMatch(
      /^Commit refused: the subject has 73 characters, over the limit of 72\.\n/,
    )
  })

  it('is refused', () => {
    expect(hookJudges(`${OF_73_CHARACTERS}\n\n${A_BODY}\n`).status).toBe(1)
  })

  it('is counted in characters, not in bytes', () => {
    expect(hookJudges(`fix: refuse ${'é'.repeat(60)}\n\n${A_BODY}\n`).status).toBe(0)
  })

  it('leaves out a 72-character subject', () => {
    expect(hookJudges(`fix: refuse ${'a'.repeat(60)}\n\n${A_BODY}\n`).status).toBe(0)
  })
})

describe('a subject that is not in the imperative', () => {
  it('is refused by the hook, which names its first word and gives an example', () => {
    expect(hookJudges(`test: the opportunity has no notes\n\n${A_BODY}\n`)).toEqual({
      status: 1,
      output: expect.stringMatching(
        /^Commit refused: the subject's first word, "the", is not a verb in the imperative: write the subject as an order, as in "fix: refuse an empty name"\.\n/,
      ),
    })
  })

  it.each([
    'a',
    'an',
    'one',
    'each',
    'every',
    'no',
    'its',
    'their',
    'this',
    'that',
    'these',
    'those',
    'all',
    'some',
    'any',
    'my',
    'our',
    'your',
    'when',
    'if',
    'what',
    'how',
    'The',
  ])('is refused when its first word is "%s"', (word) => {
    expect(hookJudges(`test: ${word} opportunity has no notes\n\n${A_BODY}\n`)).toEqual({
      status: 1,
      output: expect.stringMatching(
        new RegExp(`^Commit refused: the subject's first word, "${word}", is not a verb in the imperative`),
      ),
    })
  })

  it.each(['refuses', 'refused', 'refusing'])('is refused when its first word is "%s"', (word) => {
    expect(hookJudges(`fix: ${word} an empty name\n\n${A_BODY}\n`).output).toMatch(
      new RegExp(`^Commit refused: the subject's first word, "${word}", is not a verb in the imperative`),
    )
  })
})

describe('a verb that ends like a conjugated form', () => {
  it.each([
    'process',
    'address',
    'pass',
    'access',
    'dismiss',
    'focus',
    'need',
    'embed',
    'proceed',
    'bring',
    'string',
  ])('is accepted when the subject starts with "%s"', (verb) => {
    expect(hookJudges(`fix: ${verb} the name\n\n${A_BODY}\n`)).toEqual({ status: 0, output: '' })
  })
})

describe('an adverb before the verb', () => {
  it('is accepted', () => {
    expect(hookJudges(`fix: only disable a removed member's Cognito user\n\n${A_BODY}\n`)).toEqual({
      status: 0,
      output: '',
    })
  })
})

describe('a message without a body', () => {
  it('is refused by the hook, which asks for the why', () => {
    expect(hookJudges('fix: refuse an empty name\n')).toEqual({
      status: 1,
      output: expect.stringMatching(
        /^Commit refused: the message has no body: say in it why the commit is needed, after a blank line\.\n/,
      ),
    })
  })

  it('is refused when git shows the diff below the message (git commit --verbose)', () => {
    const scissors =
      '# ------------------------ >8 ------------------------\n# Do not modify or remove the line above.\n'

    expect(
      hookJudges(`fix: refuse an empty name\n\n${scissors}diff --git a/name.ts b/name.ts\n+refuse\n`),
    ).toEqual(NO_BODY_REFUSED)
  })

  it('is refused when the subject is followed by its trailers only', () => {
    expect(hookJudges(`fix: refuse an empty name\n\n${TRAILERS}`)).toEqual(NO_BODY_REFUSED)
  })

  it('is refused by the CI, which names the commit', () => {
    const repository = aRepository({ a1b2c3d: `fix: refuse an empty name\n\n${TRAILERS}` })

    expect(ciJudges(repository, 'HEAD')).toEqual({
      status: 1,
      output:
        'Commit a1b2c3d: the message has no body: say in it why the commit is needed, after a blank line.\n',
    })
  })
})

describe('a body followed by trailers', () => {
  it('is accepted', () => {
    expect(hookJudges(`fix: refuse an empty name\n\n${A_BODY}\n\n${TRAILERS}`)).toEqual({
      status: 0,
      output: '',
    })
  })
})

describe('a subject that breaks both rules', () => {
  it('is refused with both rules named', () => {
    expect(hookJudges(`refuse ${'a'.repeat(70)}\n\n${A_BODY}\n`).output).toMatch(
      /has no conventional type.*\n.*has 77 characters, over the limit of 72\.\n/,
    )
  })
})

describe('the subject of a message', () => {
  it("is its first line that is neither empty nor a comment of git's template", () => {
    expect(
      hookJudges(`# Please enter the commit message\n\n  \nfix: refuse an empty name\n\n${A_BODY}\n`).status,
    ).toBe(0)
  })
})

describe('an empty message', () => {
  it('is left to git to refuse: the hook says nothing of it', () => {
    expect(hookJudges('# Please enter the commit message\n\n')).toEqual({ status: 0, output: '' })
  })
})

describe('a subject that git writes itself', () => {
  it.each([
    "Merge branch 'dev' into feature/642-check-commit-messages",
    'Revert "fix: refuse an empty name"',
    'Reapply "fix: refuse an empty name"',
    'fixup! fix: refuse an empty name',
    'squash! fix: refuse an empty name',
    'amend! fix: refuse an empty name',
  ])('is accepted by the hook when it reads "%s"', (subject) => {
    expect(hookJudges(`${subject}\n`)).toEqual({ status: 0, output: '' })
  })
})

describe('a commit still to squash', () => {
  it('is refused by the CI, which says how to squash it', () => {
    const repository = aRepository({ a1b2c3d: 'fixup! fix: refuse an empty name\n' })

    expect(ciJudges(repository, 'HEAD')).toEqual({
      status: 1,
      output:
        'Commit a1b2c3d: "fixup! fix: refuse an empty name" is still to squash: git rebase --autosquash origin/dev.\n',
    })
  })
})

describe('the commits the CI judges', () => {
  it('are those the revisions list, merges aside', () => {
    const repository = aRepository({ a1b2c3d: `fix: refuse an empty name\n\n${A_BODY}\n` })

    ciJudges(repository, 'HEAD', '--not', 'origin/dev', 'origin/main')

    expect(gitCallsIn(repository)[0]).toBe(
      'log --no-merges --format=%h\t%s HEAD --not origin/dev origin/main',
    )
  })

  it('are all judged, each named', () => {
    const repository = aRepository({
      a1b2c3d: `refuse an empty name\n\n${A_BODY}\n`,
      e4f5a6b: `fix: refuse an empty name\n\n${A_BODY}\n`,
      c7d8e9f: `refuse a blank name\n\n${A_BODY}\n`,
    })

    expect(ciJudges(repository, 'HEAD').output).toMatch(/^Commit a1b2c3d: .*\nCommit c7d8e9f: .*\n$/)
  })
})

/** What the CI says of a pull request's title. */
function ciJudgesTheTitle(title: string): Judgement {
  const run = spawnSync('sh', [COMMIT_SUBJECT, '--title', title], { encoding: 'utf8' })
  return { status: run.status, output: run.stdout + run.stderr }
}

describe("a pull request's title", () => {
  it('is accepted when it follows the rule, though it has no body', () => {
    expect(ciJudgesTheTitle('fix: refuse an empty name')).toEqual({ status: 0, output: '' })
  })

  it('is accepted when GitHub writes it to revert a pull request', () => {
    expect(ciJudgesTheTitle('Revert "fix: refuse an empty name"')).toEqual({ status: 0, output: '' })
  })

  it('is refused like a commit subject, the rule named', () => {
    expect(ciJudgesTheTitle('feat: the opportunity has no notes')).toEqual({
      status: 1,
      output:
        "The pull request's title breaks the rule of a commit's subject: the subject's first word, \"the\", is not a " +
        'verb in the imperative: write the subject as an order, as in "fix: refuse an empty name".\n',
    })
  })
})
