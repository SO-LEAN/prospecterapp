import { describe, expect, it } from 'vitest'
import { en } from './en'
import { fr } from './fr'

type Dictionary = { readonly [key: string]: string | Dictionary }

const INTERPOLATED_NAME = /(?<={{\s*)\w+/g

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

describe('the English labels', () => {
  it('translate every French key, and no other', () => {
    expect(keysOf(en)).toEqual(keysOf(fr))
  })

  it('interpolate the same values as their French label', () => {
    expect(interpolatedNamesByKey(en)).toEqual(interpolatedNamesByKey(fr))
  })

  it('all have a text', () => {
    expect(labelsOf(en).filter(([, label]) => label.trim() === '')).toEqual([])
  })

  it('never apply the French preposition', () => {
    expect(labelsOf(en).filter(([, label]) => /{{[^}]*,\s*de\s*}}/.test(label))).toEqual([])
  })
})
