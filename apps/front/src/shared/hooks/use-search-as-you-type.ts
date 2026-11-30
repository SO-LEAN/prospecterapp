import { useRouter } from '@tanstack/react-router'
import { useEffect, useRef, useState } from 'react'
import { useDebouncedValue } from './use-debounced-value'

/**
 * The typed query, and the function that changes it. Once the query stops changing, it goes to `search`, unless the
 * member left the page meanwhile. The page stays rendered while the next one loads, and a search would bring it back.
 * The query follows `searched` when something else changes it, such as the navigation or the back button. It ignores
 * the queries it sent itself as they reach `searched`, so a slow search never overwrites what the member typed since.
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
