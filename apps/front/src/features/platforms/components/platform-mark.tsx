import { Globe } from 'lucide-react'
import { LinkedInLogo } from '@/shared/ui/linkedin-logo'
import { knownPlatformOf } from '../known-platforms'

/**
 * A platform's mark, beside its name: a known platform's logo on a plain ground, its brand's colour or white (not one
 * of our tokens). A platform the application does not know shows the web.
 */
export function PlatformMark({ host }: { host: string }) {
  const mark = knownPlatformOf(host)?.mark

  if (!mark) return <Globe className="size-[18px] shrink-0" aria-hidden />
  if (mark === 'linkedIn') return <LinkedInLogo className="size-[18px] shrink-0" />

  return (
    <span
      className="size-[18px] shrink-0 overflow-hidden rounded-[4px]"
      style={{ backgroundColor: mark.ground }}
      aria-hidden
    >
      <img src={mark.logo} alt="" className="size-full object-contain" />
    </span>
  )
}
