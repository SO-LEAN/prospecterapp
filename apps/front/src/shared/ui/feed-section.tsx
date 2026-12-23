import { type ReactNode, useId } from 'react'
import { cn } from '@/shared/lib/utils'

/** After the line's padding, its 26 px tile and the gap beside it. */
export const ON_THE_RULE = 'ps-11.5'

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
  action?: ReactNode
  className?: string
  children: ReactNode
}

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
