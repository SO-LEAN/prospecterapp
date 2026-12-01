/** A platform the application recognizes by its domain: its name, and its mark's initials and colour. */
export type KnownPlatform = { name: string; initials: string; color: string; linkedIn?: true }

const KNOWN: Record<string, KnownPlatform> = {
  'linkedin.com': { name: 'LinkedIn', initials: 'in', color: '#0A66C2', linkedIn: true },
  'malt.fr': { name: 'Malt', initials: 'M', color: '#FC5757' },
  'malt.com': { name: 'Malt', initials: 'M', color: '#FC5757' },
  'collective.work': { name: 'Collective.work', initials: 'C', color: '#2B2B2B' },
  'free-work.com': { name: 'Free-Work', initials: 'F', color: '#1F6FEB' },
  'welcometothejungle.com': { name: 'Welcome to the Jungle', initials: 'W', color: '#1C1C1C' },
}

/** The platform a domain belongs to, its subdomains included (`fr.linkedin.com`), or none. */
export function knownPlatformOf(host: string): KnownPlatform | undefined {
  const domain = Object.keys(KNOWN).find((known) => host === known || host.endsWith(`.${known}`))

  return domain === undefined ? undefined : KNOWN[domain]
}

/** What the member reads for a platform: its name when it is known, its domain otherwise. */
export const platformNameOf = (host: string) => knownPlatformOf(host)?.name ?? host
