import { Globe } from 'lucide-react'
import { knownPlatformOf } from '../known-platforms'

export function PlatformMark({ host }: { host: string }) {
  const mark = knownPlatformOf(host)?.mark

  if (!mark) return <Globe className="size-[18px] shrink-0" aria-hidden />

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
