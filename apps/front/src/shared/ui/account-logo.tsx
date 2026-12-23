import { cn } from '@/shared/lib/utils'

type Props = { logoUrl: string; className?: string }

/** The thin white contour keeps a dark logo readable on the ink and in the dark theme. */
export function AccountLogo({ logoUrl, className }: Props) {
  return (
    <span className={cn('flex h-8 max-w-28 shrink-0 items-center', className)}>
      <img src={logoUrl} alt="" className="h-full w-auto max-w-full object-contain white-contour" />
    </span>
  )
}
