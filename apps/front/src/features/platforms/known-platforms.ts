/** A known platform's mark: LinkedIn's logo, or initials in the platform's colour. */
export type Mark = 'linkedIn' | { initials: string; color: string }

/** A platform the application recognizes by its domain: its name and its mark. */
export type KnownPlatform = { name: string; mark: Mark }

const MALT: KnownPlatform = { name: 'Malt', mark: { initials: 'M', color: '#FC5757' } }

const KNOWN: Record<string, KnownPlatform> = {
  'linkedin.com': { name: 'LinkedIn', mark: 'linkedIn' },
  'malt.fr': MALT,
  'malt.com': MALT,
  'collective.work': { name: 'Collective.work', mark: { initials: 'C', color: '#2B2B2B' } },
  'free-work.com': { name: 'Free-Work', mark: { initials: 'F', color: '#1F6FEB' } },
  'welcometothejungle.com': { name: 'Welcome to the Jungle', mark: { initials: 'W', color: '#1C1C1C' } },
}

/** The platform a domain belongs to, its subdomains included (`fr.linkedin.com`), or none. */
export function knownPlatformOf(host: string): KnownPlatform | undefined {
  const domain = Object.keys(KNOWN).find((known) => host === known || host.endsWith(`.${known}`))

  return domain === undefined ? undefined : KNOWN[domain]
}

/** What the member reads for a platform: its name when it is known, its domain otherwise. */
export const platformNameOf = (host: string) => knownPlatformOf(host)?.name ?? host
