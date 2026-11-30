import type { ReactNode } from 'react'

/**
 * The body of a card: its feed in the middle, and its rail on the right from 1280 px up. On a narrower screen, the
 * rail comes under the feed.
 */
export function FeedAndRail({ feed, rail }: { feed: ReactNode; rail: ReactNode }) {
  return (
    <div className="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
      <div className="min-w-0 space-y-6">{feed}</div>
      {rail}
    </div>
  )
}

/** The rail of a card: what it holds beside the feed, the cards that join and describe it. */
export function Rail({ label, children }: { label: string; children: ReactNode }) {
  return (
    <aside aria-label={label} className="min-w-0 space-y-6">
      {children}
    </aside>
  )
}
