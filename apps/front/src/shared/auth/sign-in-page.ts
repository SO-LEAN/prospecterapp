export const signInPage = (returnTo: string) => `/auth/sign-in?returnTo=${encodeURIComponent(returnTo)}`

/** The member only returns to a path in the SPA, never to another site. */
export const safeReturnTo = (returnTo: unknown) =>
  typeof returnTo === 'string' && returnTo.startsWith('/') && !returnTo.startsWith('//') ? returnTo : '/'
