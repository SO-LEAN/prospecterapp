import { useSyncExternalStore } from 'react'

/** Whether the screen matches a media query, kept up to date as the screen changes. */
export function useMatchesMedia(query: string): boolean {
  return useSyncExternalStore(
    (onChange) => {
      const media = window.matchMedia(query)
      media.addEventListener('change', onChange)
      return () => media.removeEventListener('change', onChange)
    },
    () => window.matchMedia(query).matches,
  )
}
