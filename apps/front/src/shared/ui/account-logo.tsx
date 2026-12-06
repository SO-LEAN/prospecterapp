import { initials } from '@/shared/lib/format'
import { tileOf } from '@/shared/lib/tile'
import { cn } from '@/shared/lib/utils'

type Props = { name: string; logoUrl?: string | null; className?: string }

/**
 * An account at a glance: mine in the app shell, the host's on the public booking page. Its logo sits on a white tile,
 * which keeps a dark logo readable on the ink and in the dark theme. A wide logo fits a frame of fixed height and capped
 * width. Without a logo, its initials show on a tile of its own.
 */
export function AccountLogo({ name, logoUrl, className }: Props) {
  if (!logoUrl) {
    return (
      <span
        className={cn(
          'grid size-8 shrink-0 place-items-center rounded-lg font-semibold text-xs',
          tileOf(name),
          className,
        )}
      >
        {initials(name)}
      </span>
    )
  }

  return (
    <span className={cn('flex h-8 max-w-28 shrink-0 items-center rounded-lg bg-white p-1', className)}>
      <img src={logoUrl} alt="" className="h-full w-auto max-w-full object-contain" />
    </span>
  )
}
