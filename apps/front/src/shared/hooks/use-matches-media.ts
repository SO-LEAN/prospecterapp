import { useSyncExternalStore } from 'react'

export const A_PHONE = '(max-width: 767px)'

/** `lg` */
export const A_WIDE_SCREEN = '(min-width: 64rem)'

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
