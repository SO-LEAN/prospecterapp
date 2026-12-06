import { Ellipsis } from 'lucide-react'
import type { ReactNode } from 'react'
import { useMatchesMedia } from '@/shared/hooks/use-matches-media'
import { cn } from '@/shared/lib/utils'
import { Button } from './button'
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from './dropdown-menu'

/** A phone's screen, too narrow for a column per gesture. */
const A_PHONE = '(max-width: 767px)'

/** A gesture as a button in its column, and as an item of the line's menu on a phone. */
export type Gesture = { button: ReactNode; item: ReactNode }

type Props = {
  /** The name of the menu that holds the gestures on a phone. */
  label: string
  done?: ReactNode
  move?: Gesture
  missed?: Gesture
  last?: Gesture
}

/**
 * A line's gestures, one column per intention, so that each gesture sits in the same place from one line to the next:
 * « Fait », then « Reporter » or « Déplacer », then « Manqué », then « Annulé » or the bin. A gesture the line does not
 * offer leaves its column empty. A phone keeps « Fait » at hand, and puts the other gestures in the line's menu « ⋯ ».
 */
export function GestureColumns({ label, done, move, missed, last }: Props) {
  const onAPhone = useMatchesMedia(A_PHONE)
  const offersOthers = [move, missed, last].some((gesture) => gesture !== undefined)

  if (onAPhone)
    return (
      <div className="flex items-center gap-2">
        <Column name="done">{done}</Column>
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

/** Each column is as wide as its widest gesture with its key: « Fait F », « Déplacer R », « Manqué M », « Annulé ». */
const WIDTHS = {
  done: 'w-26',
  move: 'w-34',
  missed: 'w-32',
  last: 'w-24',
} as const

function Column({ name, children }: { name: keyof typeof WIDTHS; children: ReactNode }) {
  return (
    <div data-column={name} className={cn('flex shrink-0', WIDTHS[name])}>
      {children}
    </div>
  )
}
