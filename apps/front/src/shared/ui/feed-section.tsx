import { type ReactNode, useId } from 'react'
import { cn } from '@/shared/lib/utils'

/**
 * Where a feed's line starts its day: after its padding, its 26 px tile and the gap beside it. A part's title, a note
 * saying a part is empty and the status of a part that loads start there too, set on the rule that links the tiles.
 */
export const ON_THE_RULE = 'ps-11.5'

/**
 * An activity feed read as a timeline: one vertical rule runs through the centre of its lines' tiles, from its first
 * part to its last. The tiles are drawn over it, and nothing separates the lines.
 */
export function Timeline({ children }: { children: ReactNode }) {
  return (
    <div
      data-timeline
      className="relative space-y-2 before:absolute before:inset-y-0 before:left-5 before:w-0.5 before:bg-border"
    >
      {children}
    </div>
  )
}

type Props = {
  title: string
  /** The gesture that adds to the section, beside its title. */
  action?: ReactNode
  className?: string
  children: ReactNode
}

/**
 * One part of an activity feed, titled in capitals on the timeline's rule, where its lines' days start: what is to
 * come, what is to do, what is past.
 */
export function FeedSection({ title, action, className, children }: Props) {
  const id = useId()

  return (
    <section aria-labelledby={id} className={className}>
      <div className="flex min-h-8 items-center justify-between gap-2">
        <h3 id={id} className={cn('text-label text-muted-foreground uppercase', ON_THE_RULE)}>
          {title}
        </h3>
        {action}
      </div>
      {children}
    </section>
  )
}
