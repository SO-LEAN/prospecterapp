import { describe, expect, it } from 'vitest'
import { knownPlatformOf, platformNameOf } from './known-platforms'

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

describe('knownPlatformOf', () => {
  it.each([
    ['linkedin.com', { name: 'LinkedIn', mark: 'linkedIn' }],
    ['malt.fr', { name: 'Malt', mark: { initials: 'M', color: '#FC5757' } }],
    ['malt.com', { name: 'Malt', mark: { initials: 'M', color: '#FC5757' } }],
    ['collective.work', { name: 'Collective.work', mark: { initials: 'C', color: '#2B2B2B' } }],
    ['free-work.com', { name: 'Free-Work', mark: { initials: 'F', color: '#1F6FEB' } }],
    ['welcometothejungle.com', { name: 'Welcome to the Jungle', mark: { initials: 'W', color: '#1C1C1C' } }],
  ])('knows %s by its name and its mark', (domain, platform) => {
    expect(knownPlatformOf(domain)).toEqual(platform)
  })
})
