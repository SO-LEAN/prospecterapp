import { useRouter } from '@tanstack/react-router'
import { useEffect, useRef, useState } from 'react'
import { useDebouncedValue } from './use-debounced-value'

/**
 * The page stays rendered while the next one loads, and a search would bring it back. The hook ignores the queries
 * it sent itself as they reach `searched`, so that a slow search never overwrites what the member typed since.
 */
export function useSearchAsYouType(searched: string, search: (query: string) => void) {
  const [query, setQuery] = useState(searched)
  const debouncedQuery = useDebouncedValue(query)
  const router = useRouter()
  const [thisPage] = useState(() => router.latestLocation.pathname)
  const sentAndNotYetSearched = useRef<string[]>([])

  useEffect(() => {
    const sentAt = sentAndNotYetSearched.current.indexOf(searched)
    if (sentAt >= 0) {
      sentAndNotYetSearched.current.splice(0, sentAt + 1)
    } else {
      setQuery(searched)
    }
  }, [searched])

  useEffect(() => {
    const stillOnThisPage = router.latestLocation.pathname === thisPage
    if (debouncedQuery !== searched && stillOnThisPage) {
      sentAndNotYetSearched.current.push(debouncedQuery)
      search(debouncedQuery)
    }
  }, [debouncedQuery])

  return [query, setQuery] as const
}
