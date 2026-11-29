import { type ReactNode, useId } from 'react'
import { cn } from '@/shared/lib/utils'

type Props = {
  title: string
  /** The gesture that adds to the section, beside its title. */
  action?: ReactNode
  className?: string
  children: ReactNode
}

/** One part of an activity feed, titled in capitals: what is to come, what is to do, what is past. */
export function FeedSection({ title, action, className, children }: Props) {
  const id = useId()

  return (
    <section aria-labelledby={id} className={cn('space-y-1', className)}>
      <div className="flex min-h-8 items-center justify-between gap-2">
        <h3 id={id} className="text-label text-muted-foreground uppercase">
          {title}
        </h3>
        {action}
      </div>
      {children}
    </section>
  )
}
