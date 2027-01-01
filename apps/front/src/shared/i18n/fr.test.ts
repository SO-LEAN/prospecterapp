import { describe, expect, it } from 'vitest'
import { en } from './en'
import { fr } from './fr'

const NO_BREAK_SPACE = ' '
const NARROW_NO_BREAK_SPACE = ' '

const INTERPOLATED_NAME = /(?<={{\s*)\w+/g

type Dictionary = { readonly [key: string]: string | Dictionary }

function labelsOf(dictionary: Dictionary, prefix = ''): [string, string][] {
  return Object.entries(dictionary).flatMap(([key, value]) =>
    typeof value === 'string' ? [[`${prefix}${key}`, value]] : labelsOf(value, `${prefix}${key}.`),
  )
}

function keysOf(dictionary: Dictionary): string[] {
  return labelsOf(dictionary)
    .map(([key]) => key)
    .sort()
}

function interpolatedNamesOf(label: string): string[] {
  return [...new Set(label.match(INTERPOLATED_NAME))].sort()
}

function interpolatedNamesByKey(dictionary: Dictionary): Record<string, string[]> {
  return Object.fromEntries(labelsOf(dictionary).map(([key, label]) => [key, interpolatedNamesOf(label)]))
}

function labelsMatching(pattern: RegExp): string[] {
  return labelsOf(fr)
    .filter(([, label]) => pattern.test(label))
    .map(([key]) => key)
}

describe('the French labels', () => {
  it('translate every English key, and no other', () => {
    expect(keysOf(fr)).toEqual(keysOf(en))
  })

  it('interpolate the same values as their English label', () => {
    expect(interpolatedNamesByKey(fr)).toEqual(interpolatedNamesByKey(en))
  })

  it('keep a colon on the line of the word before it, after a no-break space', () => {
    expect(labelsMatching(new RegExp(`[^\\S${NO_BREAK_SPACE}]:`))).toEqual([])
  })

  it('keep a semicolon, a question mark or an exclamation mark on the line of the word before it, after a narrow no-break space', () => {
    expect(labelsMatching(new RegExp(`[^\\S${NARROW_NO_BREAK_SPACE}][;?!]`))).toEqual([])
  })

  it('keep the text inside French quotation marks on their lines, after and before a no-break space', () => {
    expect(labelsMatching(new RegExp(`«(?!${NO_BREAK_SPACE})|(?<!${NO_BREAK_SPACE})»`))).toEqual([])
  })
})
