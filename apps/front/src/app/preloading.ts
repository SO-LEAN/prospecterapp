/** Hovering a link loads its route ahead, and following the link loads it again. */
export const PRELOADING = { defaultPreload: 'intent', defaultPreloadStaleTime: 0 } as const

/** The router puts each page back where it was scrolled, and scrolls a new one to its top. */
export const SCROLL_RESTORATION = { scrollRestoration: true } as const
