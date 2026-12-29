import { execFileSync } from 'node:child_process'
import { describe, expect, it } from 'vitest'

/**
 * The script the dev apply asks, through make changed-documents, whether the documents generated from the code must be
 * written again (ADR 0238). The Makefile gives it what the documents read, as shell patterns.
 */
const CHANGED_DOCUMENTS = '../../make/changed-documents.sh'

/** Patterns of the test's own, so that the script matches what it is given, never a list of its own. */
const WHAT_THE_DOCUMENTS_READ = ['sources/*', 'generator/package.json']

function documentsChangedBy(...changedFiles: string[]): string {
  return execFileSync('sh', [CHANGED_DOCUMENTS, ...WHAT_THE_DOCUMENTS_READ], {
    input: changedFiles.map((file) => `${file}\n`).join(''),
    encoding: 'utf8',
  }).trim()
}

describe('the documents generated from the code are written again when what they read changed', () => {
  it('writes them again for a file of a folder they read', () => {
    expect(documentsChangedBy('sources/Booking/OpenBooking.php')).toBe('true')
  })

  it('writes them again for a file they read', () => {
    expect(documentsChangedBy('generator/package.json')).toBe('true')
  })

  it('writes them again when any of the changed files is one they read', () => {
    expect(documentsChangedBy('packages/core/src/Kernel.php', 'sources/composer.json')).toBe('true')
  })
})

describe('the documents generated from the code stay as they are when nothing they read changed', () => {
  it('leaves them for files they do not read', () => {
    expect(documentsChangedBy('packages/core/src/Kernel.php', 'generator/package-lock.json')).toBe('false')
  })
})
