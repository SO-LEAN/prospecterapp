import type { ReactNode } from 'react'
import { cn } from '@/shared/lib/utils'
import { A_ROW_OF_THE_TABLE } from '@/shared/ui/line-columns'

/**
 * A to-do's line folds away once it is ticked off, until the lists read again leave it out. Under reduced motion, it
 * only fades out. A to-do already done stays unfolded.
 */
export function FoldsOnceTicked({ folded, children }: { folded: boolean; children: ReactNode }) {
  return (
    <div
      data-fold
      className={cn(
        A_ROW_OF_THE_TABLE,
        'grid grid-rows-[1fr] transition-[grid-template-rows,opacity] duration-[260ms] ease-[cubic-bezier(0.34,1.56,0.64,1)] motion-reduce:transition-opacity',
        folded && 'grid-rows-[0fr] opacity-0 motion-reduce:grid-rows-[1fr]',
      )}
    >
      <div className={cn(A_ROW_OF_THE_TABLE, 'min-h-0 overflow-hidden')}>{children}</div>
    </div>
  )
}
