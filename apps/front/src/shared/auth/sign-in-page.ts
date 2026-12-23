export const signInPage = (returnTo: string) => `/auth/sign-in?returnTo=${encodeURIComponent(returnTo)}`

/** Only a path in the SPA, never another site. */
export const safeReturnTo = (returnTo: unknown) =>
  typeof returnTo === 'string' && returnTo.startsWith('/') && !returnTo.startsWith('//') ? returnTo : '/'
