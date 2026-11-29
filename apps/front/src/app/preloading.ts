/** Hovering a link loads its route ahead, and following the link loads it again. The tests' SPA preloads the same way. */
export const PRELOADING = { defaultPreload: 'intent', defaultPreloadStaleTime: 0 } as const

/** The router puts each page back where it was scrolled, and scrolls a new one to its top. The tests' SPA does the same. */
export const SCROLL_RESTORATION = { scrollRestoration: true } as const
