import { useSyncExternalStore } from 'react'

/** A phone's screen, below 768 px. */
export const A_PHONE = '(max-width: 767px)'

/** A screen wide enough for a list's preview beside it (`lg`). */
export const A_WIDE_SCREEN = '(min-width: 64rem)'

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
