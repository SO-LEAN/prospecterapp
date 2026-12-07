import collectiveWorkLogo from '@/assets/platforms/collective-work.png'
import freeWorkLogo from '@/assets/platforms/free-work.svg'
import linkedInLogo from '@/assets/platforms/linkedin.svg'
import maltLogo from '@/assets/platforms/malt.png'
import welcomeToTheJungleLogo from '@/assets/platforms/welcome-to-the-jungle.png'

/**
 * A known platform's mark: its logo on a plain ground. The ground is the brand's colour or white, so that nothing shows
 * through the logo.
 */
export type Mark = { logo: string; ground: string }

/** A platform the application recognizes by its domain: its name and its mark. */
export type KnownPlatform = { name: string; mark: Mark }

const WHITE = '#FFFFFF'

const MALT: KnownPlatform = { name: 'Malt', mark: { logo: maltLogo, ground: '#FF5C57' } }

const KNOWN: Record<string, KnownPlatform> = {
  'linkedin.com': { name: 'LinkedIn', mark: { logo: linkedInLogo, ground: '#0A66C2' } },
  'malt.fr': MALT,
  'malt.com': MALT,
  'collective.work': { name: 'Collective.work', mark: { logo: collectiveWorkLogo, ground: WHITE } },
  'free-work.com': { name: 'Free-Work', mark: { logo: freeWorkLogo, ground: WHITE } },
  'welcometothejungle.com': {
    name: 'Welcome to the Jungle',
    mark: { logo: welcomeToTheJungleLogo, ground: '#FFCD00' },
  },
}

/** The platform a domain belongs to, its subdomains included (`fr.linkedin.com`), or none. */
export function knownPlatformOf(host: string): KnownPlatform | undefined {
  const domain = Object.keys(KNOWN).find((known) => host === known || host.endsWith(`.${known}`))

  return domain === undefined ? undefined : KNOWN[domain]
}

/** What the member reads for a platform: its name when it is known, its domain otherwise. */
export const platformNameOf = (host: string) => knownPlatformOf(host)?.name ?? host
