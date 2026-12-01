import type { ComponentProps } from 'react'
import { initials } from '@/shared/lib/format'
import { tileOf } from '@/shared/lib/tile'
import { cn } from '@/shared/lib/utils'
import { Avatar, AvatarFallback } from '@/shared/ui/avatar'

type Props = { id: string; name: string; size?: ComponentProps<typeof Avatar>['size'] }

/** A contact at a glance: their initials on their own tile, the same palette as the organizations'. */
export function ContactAvatar({ id, name, size }: Props) {
  return (
    <Avatar size={size}>
      <AvatarFallback className={cn('font-medium group-data-[size=default]/avatar:text-xs', tileOf(id))}>
        {initials(name)}
      </AvatarFallback>
    </Avatar>
  )
}
