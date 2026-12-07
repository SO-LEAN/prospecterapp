import { cn } from '@/shared/lib/utils'

type Props = { logoUrl: string; className?: string }

/**
 * An account's logo: mine in the app shell, the host's on the public booking page and its confirmation. It keeps its own
 * shape, outlined by a thin white contour that keeps a dark logo readable on the ink and in the dark theme. A wide logo
 * fits a frame of fixed height and capped width.
 */
export function AccountLogo({ logoUrl, className }: Props) {
  return (
    <span className={cn('flex h-8 max-w-28 shrink-0 items-center', className)}>
      <img src={logoUrl} alt="" className="h-full w-auto max-w-full object-contain white-contour" />
    </span>
  )
}
