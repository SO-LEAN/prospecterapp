import { Building2 } from 'lucide-react'
import { initials } from '@/shared/lib/format'
import { tileOf } from '@/shared/lib/tile'
import { cn } from '@/shared/lib/utils'

/** An organization not chosen yet has no id: its icon takes the accent. */
type Props = { id?: string; name: string | null | undefined; logoUrl?: string | null; className?: string }

/** An organization at a glance: its logo, or else its initials on its own tile. */
export function OrganizationAvatar({ id, name, logoUrl, className }: Props) {
  const tile = !logoUrl && name && id ? tileOf(id) : 'bg-accent text-accent-foreground'

  return (
    <div
      className={cn(
        'grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl border',
        tile,
        className,
      )}
    >
      {logoUrl ? (
        <img src={logoUrl} alt="" loading="lazy" className="size-full object-cover" />
      ) : name ? (
        <span className="font-semibold text-sm">{initials(name)}</span>
      ) : (
        <Building2 className="size-5" aria-hidden />
      )}
    </div>
  )
}
