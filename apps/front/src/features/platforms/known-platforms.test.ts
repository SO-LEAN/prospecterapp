import { describe, expect, it } from 'vitest'
import collectiveWorkLogo from '@/assets/platforms/collective-work.png'
import freeWorkLogo from '@/assets/platforms/free-work.svg'
import linkedInLogo from '@/assets/platforms/linkedin.svg'
import maltLogo from '@/assets/platforms/malt.png'
import welcomeToTheJungleLogo from '@/assets/platforms/welcome-to-the-jungle.png'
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
    ['linkedin.com', { name: 'LinkedIn', mark: { logo: linkedInLogo, ground: '#0A66C2' } }],
    ['malt.fr', { name: 'Malt', mark: { logo: maltLogo, ground: '#FF5C57' } }],
    ['malt.com', { name: 'Malt', mark: { logo: maltLogo, ground: '#FF5C57' } }],
    ['collective.work', { name: 'Collective.work', mark: { logo: collectiveWorkLogo, ground: '#FFFFFF' } }],
    ['free-work.com', { name: 'Free-Work', mark: { logo: freeWorkLogo, ground: '#FFFFFF' } }],
    [
      'welcometothejungle.com',
      { name: 'Welcome to the Jungle', mark: { logo: welcomeToTheJungleLogo, ground: '#FFCD00' } },
    ],
  ])('knows %s by its name and its mark', (domain, platform) => {
    expect(knownPlatformOf(domain)).toEqual(platform)
  })
})
