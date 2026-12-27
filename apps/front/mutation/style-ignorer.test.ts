import type { MutatorDescriptor } from '@stryker-mutator/api/core'
import type { Logger } from '@stryker-mutator/api/logging'
import { Instrumenter } from '@stryker-mutator/instrumenter'
import { describe, expect, it } from 'vitest'
import { STYLE, styleIgnorer } from './style-ignorer.ts'

describe('the mutation of the front', () => {
  it('mutates none of the classes a ternary passes to className', async () => {
    const mutants = await mutantsOf("export const bar = <nav className={collapsed ? 'w-16' : 'w-58'} />")

    expect(mutants.ignored).toEqual([
      { code: "'w-16'", reason: STYLE },
      { code: "'w-58'", reason: STYLE },
    ])
    expect(mutants.tested).toEqual([])
  })

  it('mutates neither the classes nor the conditions passed to cn, wherever it is called', async () => {
    const mutants = await mutantsOf("export const classes = cn('px-2', collapsed && 'justify-center px-0')")

    expect(mutants.ignored).toEqual([
      { code: "'px-2'", reason: STYLE },
      { code: "collapsed && 'justify-center px-0'", reason: STYLE },
      { code: "collapsed && 'justify-center px-0'", reason: STYLE },
      { code: "collapsed && 'justify-center px-0'", reason: STYLE },
      { code: "'justify-center px-0'", reason: STYLE },
    ])
    expect(mutants.tested).toEqual([])
  })

  it('mutates neither the base classes nor the variants passed to cva', async () => {
    const mutants = await mutantsOf(
      "export const sizes = cva('inline-flex', { variants: { size: { sm: 'h-8' } } })",
    )

    expect(mutants.ignored).toEqual([
      { code: "'inline-flex'", reason: STYLE },
      { code: "{ variants: { size: { sm: 'h-8' } } }", reason: STYLE },
      { code: "{ size: { sm: 'h-8' } }", reason: STYLE },
      { code: "{ sm: 'h-8' }", reason: STYLE },
      { code: "'h-8'", reason: STYLE },
    ])
    expect(mutants.tested).toEqual([])
  })

  it('still mutates a condition that chooses a label', async () => {
    const mutants = await mutantsOf(
      "export const bar = <nav aria-label={collapsed ? 'Déplier' : 'Replier'} />",
    )

    expect(mutants.tested).toEqual(["'Déplier'", "'Replier'"])
    expect(mutants.ignored).toEqual([])
  })

  it('still mutates a condition that renders an element', async () => {
    const mutants = await mutantsOf('export const bar = <nav>{count > 0 && <span>{count}</span>}</nav>')

    expect(mutants.tested).toEqual([
      'count > 0 && <span>{count}</span>',
      'count > 0 && <span>{count}</span>',
      'count > 0 && <span>{count}</span>',
      'count > 0',
      'count > 0',
      'count > 0',
    ])
    expect(mutants.ignored).toEqual([])
  })

  it("still mutates another function's arguments", async () => {
    const mutants = await mutantsOf("export const label = t('Déplier', { count: 2 })")

    expect(mutants.tested).toEqual(["'Déplier'", '{ count: 2 }'])
    expect(mutants.ignored).toEqual([])
  })
})

const SILENT: Logger = {
  isTraceEnabled: () => false,
  isDebugEnabled: () => false,
  isInfoEnabled: () => false,
  isWarnEnabled: () => false,
  isErrorEnabled: () => false,
  isFatalEnabled: () => false,
  trace: () => {},
  debug: () => {},
  info: () => {},
  warn: () => {},
  error: () => {},
  fatal: () => {},
}

const STRYKER_DEFAULT_MUTATOR: MutatorDescriptor = {
  plugins: null,
  excludedMutations: [],
  legacyDecorators: true,
}

/** The code each mutant of a one-line source replaces, and why the ignorer leaves out those it leaves out. */
async function mutantsOf(
  source: string,
): Promise<{ tested: string[]; ignored: { code: string; reason: string | undefined }[] }> {
  const { mutants } = await new Instrumenter(SILENT).instrument(
    [{ name: 'component.tsx', content: source, mutate: true }],
    { ...STRYKER_DEFAULT_MUTATOR, ignorers: [styleIgnorer] },
  )
  const codeOf = ({ location }: (typeof mutants)[number]) =>
    source.slice(location.start.column, location.end.column)

  return {
    tested: mutants.filter(({ status }) => status !== 'Ignored').map(codeOf),
    ignored: mutants
      .filter(({ status }) => status === 'Ignored')
      .map((mutant) => ({ code: codeOf(mutant), reason: mutant.statusReason })),
  }
}
