import { describe, expect, it } from 'vitest'
import { en } from './en'

type Dictionary = { readonly [key: string]: string | Dictionary }

function labelsOf(dictionary: Dictionary, prefix = ''): [string, string][] {
  return Object.entries(dictionary).flatMap(([key, value]) =>
    typeof value === 'string' ? [[`${prefix}${key}`, value]] : labelsOf(value, `${prefix}${key}.`),
  )
}

describe('the English labels', () => {
  it('all have a text', () => {
    expect(labelsOf(en).filter(([, label]) => label.trim() === '')).toEqual([])
  })

  it('never apply the French preposition', () => {
    expect(labelsOf(en).filter(([, label]) => /{{[^}]*,\s*de\s*}}/.test(label))).toEqual([])
  })
})
