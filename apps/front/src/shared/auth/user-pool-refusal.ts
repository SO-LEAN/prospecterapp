export type UserPoolRefusal = { code: string; message: string }

export const isUserPoolRefusal = (error: unknown): error is UserPoolRefusal =>
  typeof error === 'object' && error !== null && 'code' in error && typeof error.code === 'string'

const TOO_MANY_REQUESTS = ['TooManyRequestsException', 'LimitExceededException']
const ATTEMPTS_EXCEEDED = /attempts exceeded/i

export const isTooManyRequests = (error: unknown) =>
  isUserPoolRefusal(error) && TOO_MANY_REQUESTS.includes(error.code)

/** The user pool refuses too many requests, or too many wrong passwords in a row. */
export const isTooManyAttempts = (error: unknown) =>
  isTooManyRequests(error) || (isUserPoolRefusal(error) && ATTEMPTS_EXCEEDED.test(error.message))

export const isPasswordRefused = (error: unknown) =>
  isUserPoolRefusal(error) && error.code === 'InvalidPasswordException'

export const isCodeRequired = (error: unknown) => isUserPoolRefusal(error) && error.code === 'CodeRequired'

/** The sign-in waited too long for the code, or its session was used up: the member gives their password again. */
export const isSignInExpired = (error: unknown) =>
  isUserPoolRefusal(error) && error.code === 'NotAuthorizedException'

/** The person's user stays disabled until their account opens. */
export const isAccountNotOpen = (error: unknown) =>
  isUserPoolRefusal(error) && error.code === 'NotAuthorizedException' && error.message === 'User is disabled.'
