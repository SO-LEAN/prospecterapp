/**
 * An installation sets it in /config.js, which index.html loads before the app (ADR 0066). Without it, the build's
 * `VITE_*` variables apply.
 */
declare global {
  interface Window {
    prospecter?: { apiUrl?: string }
  }
}

export const env = {
  apiUrl: window.prospecter?.apiUrl ?? (import.meta.env.VITE_API_URL as string),
} as const
