// Biome keeps no baseline, so this test reads the comments with Babel and compares them with comments.baseline.json.
// The PHPStan rule CommentsSayWhatCodeCannotRule holds the same rule (docs/architecture/clean-code.md).
// make baseline writes the baseline again.

import { readdirSync, readFileSync } from 'node:fs'
import { join } from 'node:path'
import { parseSync } from '@babel/core'
import { describe, expect, it } from 'vitest'

type Deviation = 'prose' | 'head' | 'adr'
type Module = NonNullable<ReturnType<typeof parseSync>>
type Comment = NonNullable<Module['comments']>[number]
type Counts = Partial<Record<Deviation, number>>

const FRONT = join(import.meta.dirname, '..')
const CODE = /\.tsx?$/
const COMPONENTS = /\.tsx$/
const DECLARATIONS = /\.d\.ts$/
const NOT_OURS =
  /^(node_modules|dist|coverage|playwright-report|test-results|blob-report|reports|\.stryker-tmp|public)\//
const GENERATED = [
  'src/app/routeTree.gen.ts',
  'src/shared/api/schema.d.ts',
  'src/shared/api/auth-schema.d.ts',
]
const JSDOC = /^\*/
const ANNOTATION = /^@/
const RECORD = /\bADRs? \d+/
const COMMENT_MARKS = /^[\s*]+|[\s*]+$/g
const HEAD_PROSE_LINES = 3

function parsed(source: string, path: string): Module | null {
  const typescript: ['typescript', { dts: boolean }] = ['typescript', { dts: DECLARATIONS.test(path) }]
  return parseSync(source, {
    configFile: false,
    babelrc: false,
    sourceType: 'module',
    parserOpts: { plugins: COMPONENTS.test(path) ? [typescript, 'jsx'] : [typescript] },
  })
}

function proseLinesIn(comment: Comment): number {
  let prose = 0
  let followsAnAnnotation = false
  for (const line of comment.value.split('\n').map((text) => text.replace(COMMENT_MARKS, ''))) {
    if (ANNOTATION.test(line)) followsAnAnnotation = true
    else if (line === '') followsAnAnnotation = false
    else if (!followsAnAnnotation) prose++
  }
  return prose
}

function lineAfter(comment: Comment): number {
  return (comment.loc?.end.line ?? 0) + 1
}

function adjacentCommentsBefore(module: Module, firstStatementStart: number): Comment[] {
  const run: Comment[] = []
  for (const comment of module.comments ?? []) {
    const previous = run.at(-1)
    const adjacent = previous === undefined || comment.loc?.start.line === lineAfter(previous)
    if (!adjacent || (comment.end ?? 0) > firstStatementStart) break
    run.push(comment)
  }
  return run
}

function headOf(module: Module): Comment[] {
  const [statement] = module.program.body
  const opening = adjacentCommentsBefore(module, statement?.start ?? Number.POSITIVE_INFINITY)
  const last = opening.at(-1)
  if (last === undefined || statement === undefined || statement.type === 'ImportDeclaration') return opening
  const standsApart = (statement.loc?.start.line ?? 0) > lineAfter(last)
  return standsApart ? opening : []
}

function deviationsIn(source: string, path = 'module.tsx'): Deviation[] {
  const module = parsed(source, path)
  if (module === null) return []
  const head = headOf(module)
  const others = (module.comments ?? []).filter((comment) => !head.includes(comment))
  const headProse = head.reduce((lines, comment) => lines + proseLinesIn(comment), 0)
  const jsDocsWithProse = others.filter(
    (comment) => comment.type === 'CommentBlock' && JSDOC.test(comment.value) && proseLinesIn(comment) > 0,
  )
  const citations = others.filter((comment) => RECORD.test(comment.value))
  return [
    ...(headProse > HEAD_PROSE_LINES ? ['head' as const] : []),
    ...jsDocsWithProse.map((): Deviation => 'prose'),
    ...citations.map((): Deviation => 'adr'),
  ]
}

describe('a comment of the front', () => {
  it('refuses prose in a function’s JSDoc', () => {
    expect(
      deviationsIn('import { a } from "a"\n\n/** Formats a day. */\nexport function formatted() {}\n'),
    ).toEqual(['prose'])
  })

  it('accepts a JSDoc of annotations, their text running on until a blank line', () => {
    const annotated = [
      'import { a } from "a"',
      '',
      '/**',
      ' * @param day the day to format,',
      ' *   as the API writes it',
      ' * @deprecated',
      ' */',
      'export function formatted(day: string) {}',
    ].join('\n')

    expect(deviationsIn(annotated)).toEqual([])
  })

  it('refuses prose after an annotation and a blank line', () => {
    const annotated = [
      'const a = 1',
      '',
      '/**',
      ' * @deprecated',
      ' *',
      ' * Formats a day.',
      ' */',
      'export const b = 2',
    ].join('\n')

    expect(deviationsIn(annotated)).toEqual(['prose'])
  })

  it('accepts three lines of prose at the head of a module', () => {
    const head = [
      '/**',
      ' * Google refuses an event over 2,500 attendees.',
      ' * So the invitation splits them.',
      ' * Each batch is its own event.',
      ' */',
      'import { a } from "a"',
    ].join('\n')

    expect(deviationsIn(head)).toEqual([])
  })

  it('refuses a fourth line of prose at the head of a module', () => {
    const head = [
      '// Google refuses an event over 2,500 attendees.',
      '// So the invitation splits them.',
      '// Each batch is its own event.',
      '// The batches share a title.',
      '',
      'export const a = 1',
    ].join('\n')

    expect(deviationsIn(head)).toEqual(['head'])
  })

  it('reads a JSDoc on the first statement as that statement’s, not as the head', () => {
    expect(deviationsIn('/** Formats a day. */\nexport function formatted() {}\n')).toEqual(['prose'])
  })

  it('refuses an ADR cited in a line comment of a function', () => {
    const cited = [
      'export function batches() {',
      '  // Google refuses big events (ADR 0042)',
      '  return 2500',
      '}',
    ].join('\n')

    expect(deviationsIn(cited)).toEqual(['adr'])
  })

  it('accepts an ADR cited at the head of a module', () => {
    expect(deviationsIn('// Google refuses big events (ADR 0042).\nimport { a } from "a"\n')).toEqual([])
  })
})

function codeOfTheFront(): string[] {
  return readdirSync(FRONT, { recursive: true, encoding: 'utf8' })
    .filter((path) => CODE.test(path) && !NOT_OURS.test(path) && !GENERATED.includes(path))
    .sort()
}

function deviationsByFile(): Record<string, Counts> {
  const byFile = codeOfTheFront().map((path) => {
    const counted: Counts = {}
    for (const deviation of deviationsIn(readFileSync(join(FRONT, path), 'utf8'), path)) {
      counted[deviation] = (counted[deviation] ?? 0) + 1
    }
    return [path, counted] as const
  })
  return Object.fromEntries(byFile.filter(([, counted]) => Object.keys(counted).length > 0))
}

describe('the comments of the front', () => {
  it('deviate from the rule no more than its baseline lists', async () => {
    await expect(`${JSON.stringify(deviationsByFile(), null, 2)}\n`).toMatchFileSnapshot(
      'comments.baseline.json',
    )
  })
})
