import type { ReactNode } from 'react'
import { EmptyValue } from './empty-value'

type Props = {
  label: string
  children: ReactNode
  /** What invites the member to give the value while it is empty, when its section offers to edit it. */
  invitation?: string
  /** The editor's field that the invitation puts the cursor in. */
  field?: string
}

/** One labelled value of a section. */
export function Detail({ label, children, invitation, field }: Props) {
  return (
    <div className="grid grid-cols-[8rem_1fr] gap-3 py-1">
      <span className="text-muted-foreground">{label}</span>
      <span className="min-w-0 break-words">
        {children || <EmptyValue invitation={invitation} field={field} />}
      </span>
    </div>
  )
}
