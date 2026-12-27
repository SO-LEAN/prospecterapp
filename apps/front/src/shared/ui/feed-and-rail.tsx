import type { ReactNode } from 'react'

export function FeedAndRail({ feed, rail }: { feed: ReactNode; rail: ReactNode }) {
  return (
    <div className="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
      <div className="min-w-0 space-y-6">{feed}</div>
      {rail}
    </div>
  )
}

export function Rail({ label, children }: { label: string; children: ReactNode }) {
  return (
    <aside aria-label={label} className="min-w-0 space-y-6">
      {children}
    </aside>
  )
}
