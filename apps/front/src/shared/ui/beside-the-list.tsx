import type { ReactNode } from 'react'
import { cn } from '@/shared/lib/utils'

type Props = { children: ReactNode; preview?: ReactNode }

/**
 * A list and, once given, its preview: beside it on a wide screen, where the list keeps the whole width without a
 * preview; floating over the bottom of the list on a narrow screen, above the tab bar of a phone.
 */
export function BesideTheList({ children, preview }: Props) {
  return (
    <div
      className={cn('grid grid-cols-1 items-start gap-4', preview && 'lg:grid-cols-[minmax(0,1fr)_26rem]')}
    >
      {children}
      {preview && (
        <div className="max-lg:fixed max-lg:inset-x-4 max-lg:bottom-[calc(var(--tab-bar,0px)+--spacing(4))] max-lg:z-40 max-lg:max-h-[70dvh] max-lg:overflow-y-auto max-lg:rounded-card max-lg:shadow-lift lg:sticky lg:top-17">
          {preview}
        </div>
      )}
    </div>
  )
}
