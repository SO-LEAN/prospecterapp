import { render } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import linkedInLogo from '@/assets/platforms/linkedin.svg'
import maltLogo from '@/assets/platforms/malt.png'
import { PlatformMark } from './platform-mark'

const theMarkOf = (host: string) => render(<PlatformMark host={host} />).container.firstElementChild

/** A small logo is inlined in the bundle as a `data:` address, which the browser reads without asking anyone. */
const originAskedFor = (source: string) =>
  source.startsWith('data:') ? window.location.origin : new URL(source, window.location.origin).origin

const DOMAINS_WITH_A_FAVICON = [
  'malt.fr',
  'malt.com',
  'collective.work',
  'free-work.com',
  'welcometothejungle.com',
]

describe('PlatformMark', () => {
  it('shows LinkedIn’s logo', () => {
    expect(render(<PlatformMark host="fr.linkedin.com" />).container.querySelector('img')).toHaveAttribute(
      'src',
      linkedInLogo,
    )
  })

  it('shows a known platform’s logo', () => {
    expect(theMarkOf('malt.fr')?.querySelector('img')).toHaveAttribute('src', maltLogo)
  })

  it('lays a known platform’s logo on its brand’s plain ground', () => {
    expect(theMarkOf('malt.fr')).toHaveStyle({ backgroundColor: '#FF5C57' })
  })

  it.each(DOMAINS_WITH_A_FAVICON)(
    'asks no other domain than the application’s for the logo of %s',
    (domain) => {
      const logo = theMarkOf(domain)?.querySelector('img')?.getAttribute('src') ?? 'https://nowhere.test'

      expect(originAskedFor(logo)).toBe(window.location.origin)
    },
  )

  it('shows the web for a platform it does not know', () => {
    expect(theMarkOf('annuaire-xyz.com')).toHaveClass('lucide-globe')
  })

  it('hides the mark from screen readers: the platform’s name follows it', () => {
    expect(theMarkOf('malt.fr')).toHaveAttribute('aria-hidden')
  })
})
