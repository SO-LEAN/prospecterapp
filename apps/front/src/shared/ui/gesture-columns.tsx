import { Ellipsis } from 'lucide-react'
import type { ReactNode } from 'react'
import { A_PHONE, useMatchesMedia } from '@/shared/hooks/use-matches-media'
import { cn } from '@/shared/lib/utils'
import { Button } from './button'
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from './dropdown-menu'

export type Gesture = { button: ReactNode; item: ReactNode }

type Props = {
  label: string
  done?: ReactNode
  move?: Gesture
  missed?: Gesture
  last?: Gesture
}

/**
 * One column per intention, so that each gesture sits in the same place from one line to the next. A phone keeps
 * « Fait » at hand and puts the other gestures in the line's menu.
 */
export function GestureColumns({ label, done, move, missed, last }: Props) {
  const onAPhone = useMatchesMedia(A_PHONE)
  const offersOthers = [move, missed, last].some((gesture) => gesture !== undefined)

  if (onAPhone)
    return (
      <div className="flex items-center gap-2">
        <Column name="done">{done}</Column>
        <Column name="menu">
          {offersOthers && (
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon-sm" aria-label={label}>
                  <Ellipsis aria-hidden />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                {move?.item}
                {missed?.item}
                {last?.item}
              </DropdownMenuContent>
            </DropdownMenu>
          )}
        </Column>
      </div>
    )

  return (
    <div className="flex items-center gap-2">
      <Column name="done">{done}</Column>
      <Column name="move">{move?.button}</Column>
      <Column name="missed">{missed?.button}</Column>
      <Column name="last">{last?.button}</Column>
    </div>
  )
}

/** A gesture shows its key in its tooltip, not in the button. */
const WIDTHS = {
  done: 'w-20',
  move: 'w-28',
  missed: 'w-26',
  last: 'w-30',
  menu: 'size-8',
} as const

function Column({ name, children }: { name: keyof typeof WIDTHS; children: ReactNode }) {
  return (
    <div data-column={name} className={cn('flex shrink-0', WIDTHS[name])}>
      {children}
    </div>
  )
}
