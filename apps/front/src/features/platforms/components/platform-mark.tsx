import { Globe } from 'lucide-react'
import { LinkedInLogo } from '@/shared/ui/linkedin-logo'
import { knownPlatformOf } from '../known-platforms'

/**
 * A platform's mark, beside its name: LinkedIn's logo, a known platform's initials in its colour (not one of our
 * tokens), or the web for a platform the application does not know.
 */
export function PlatformMark({ host }: { host: string }) {
  const known = knownPlatformOf(host)

  if (!known) return <Globe className="size-[18px] shrink-0" aria-hidden />
  if (known.linkedIn) return <LinkedInLogo className="size-[18px] shrink-0" />

  return (
    <svg viewBox="0 0 24 24" className="size-[18px] shrink-0" aria-hidden>
      <rect width="24" height="24" rx="4" fill={known.color} />
      <text x="12" y="16.5" textAnchor="middle" fontSize="11" fontWeight="700" fill="#FFFFFF">
        {known.initials}
      </text>
    </svg>
  )
}
