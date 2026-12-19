import { readdirSync, readFileSync } from 'node:fs'
import { join, relative } from 'node:path'
import { describe, expect, it } from 'vitest'

/**
 * No file or declared name of the front holds a false friend of the writing style's table
 * (`docs/architecture/clean-code.md`, section 14). The API's and the core's `NoFalseFriendTest` hold the same patterns.
 */
const FALSE_FRIENDS =
  /Consult|Civilit|Note(Organization|Campaign)?Exchange|NoteImportedEmail|Ma(k|d)eConform/i
const DECLARED_NAME = /\b(?:function|const|let|var|class|type|interface|enum)\s+(\w+)/g
const FRONT = join(import.meta.dirname, '..')
const SOURCES = join(FRONT, 'src')
const CODE = /\.(ts|tsx)$/
/** Hyphens split a file's words, underscores a constant's: either would hide a false friend. */
const WORD_SEPARATOR = /[-_]/g

function holdsAFalseFriend(name: string): boolean {
  return FALSE_FRIENDS.test(name.replace(WORD_SEPARATOR, ''))
}

function codeFiles(): string[] {
  return readdirSync(SOURCES, { recursive: true, encoding: 'utf8' })
    .filter((path) => CODE.test(path))
    .map((path) => relative(FRONT, join(SOURCES, path)))
}

function misnamedIn(path: string): string[] {
  return [...readFileSync(join(FRONT, path), 'utf8').matchAll(DECLARED_NAME)]
    .map(([, name]) => name ?? '')
    .filter(holdsAFalseFriend)
    .map((name) => `${path}: ${name}`)
}

describe('the false friends', () => {
  it('name no file of the front', () => {
    expect(codeFiles().filter(holdsAFalseFriend)).toEqual([])
  })

  it('name nothing the front declares', () => {
    expect(codeFiles().flatMap(misnamedIn)).toEqual([])
  })
})
