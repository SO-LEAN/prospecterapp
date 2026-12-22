import { keepPreviousData, useInfiniteQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { searchOfTags, taggedContactSlicesQuery } from '@/shared/api/tagged-contacts'
import { waitsToBeAttached } from './components/to-attach'
import type { Channel, TargetedContact } from './queries'
import { MAX_TARGETED_TAGS, targetedTagsOf } from './schema'

export type NoTarget = 'noTag' | 'tooManyTags'

export type LiveTarget = {
  follow: (tags: string[], channel: Channel) => void
  noTarget: NoTarget | null
  contacts: TargetedContact[]
  /** Leaves out the contacts to attach, which no campaign keeps (ADR 0146). */
  found: number
  toAttach: number
  loadMore?: () => void
}

export function useLiveTarget(tags: string[], channel: Channel): LiveTarget {
  const [targeting, setTargeting] = useState({ tags, channel })
  const targeted = targetedTagsOf(targeting.tags, targeting.channel)
  const noTarget = noTargetFor(targeting.tags, targeted)
  const search = searchOfTags(targeted)
  const target = useInfiniteQuery({
    ...taggedContactSlicesQuery(search),
    placeholderData: keepPreviousData,
    enabled: noTarget === null,
  })

  const contacts = target.data?.pages.flatMap((slice) => slice.items) ?? []
  const toAttach = contacts.filter(waitsToBeAttached).length

  return {
    follow: (followed, followedChannel) => {
      if (followed.join() !== targeting.tags.join() || followedChannel !== targeting.channel) {
        setTargeting({ tags: followed, channel: followedChannel })
      }
    },
    noTarget,
    contacts,
    found: (target.data?.pages[0]?.found ?? 0) - toAttach,
    toAttach,
    loadMore: target.hasNextPage ? () => void target.fetchNextPage() : undefined,
  }
}

function noTargetFor(tags: string[], targeted: string[]): NoTarget | null {
  if (tags.length === 0) {
    return 'noTag'
  }
  return targeted.length > MAX_TARGETED_TAGS ? 'tooManyTags' : null
}
