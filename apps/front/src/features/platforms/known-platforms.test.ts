import { describe, expect, it } from 'vitest'
import { platformNameOf } from './known-platforms'

describe('platformNameOf', () => {
  it('names a known platform', () => {
    expect(platformNameOf('free-work.com')).toBe('Free-Work')
  })

  it('names a known platform on one of its subdomains', () => {
    expect(platformNameOf('fr.linkedin.com')).toBe('LinkedIn')
  })

  it('names another domain that ends like a known one by itself', () => {
    expect(platformNameOf('notmalt.fr')).toBe('notmalt.fr')
  })
})
