import type { ComponentProps } from 'react'
import { initials } from '@/shared/lib/format'
import { tileOf } from '@/shared/lib/tile'
import { cn } from '@/shared/lib/utils'
import { Avatar, AvatarFallback } from '@/shared/ui/avatar'

type Props = {
  id: string
  name: string
  pictureUrl?: string | null
  size?: ComponentProps<typeof Avatar>['size']
  className?: string
}

/**
 * A contact at a glance: their picture, or else their initials on their own tile, the same palette as the
 * organizations'. The name always stands beside it, so the picture says nothing more to a screen reader.
 */
export function ContactAvatar({ id, name, pictureUrl, size, className }: Props) {
  return (
    <Avatar size={size} className={className}>
      {pictureUrl ? (
        <img src={pictureUrl} alt="" loading="lazy" className="aspect-square size-full object-cover" />
      ) : (
        <AvatarFallback className={cn('font-medium group-data-[size=default]/avatar:text-xs', tileOf(id))}>
          {initials(name)}
        </AvatarFallback>
      )}
    </Avatar>
  )
}
