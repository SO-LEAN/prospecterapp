/** A Cognito refusal. Its code gives the reason (`NotAuthorizedException`, `CodeMismatchException`, and so on). */
export type UserPoolRefusal = { code: string; message: string }

export const isUserPoolRefusal = (error: unknown): error is UserPoolRefusal =>
  typeof error === 'object' && error !== null && 'code' in error && typeof error.code === 'string'

const TOO_MANY_REQUESTS = ['TooManyRequestsException', 'LimitExceededException']
const ATTEMPTS_EXCEEDED = /attempts exceeded/i

/** The user pool refuses because the member tried too often: they wait before trying again. */
export const isTooManyRequests = (error: unknown) =>
  isUserPoolRefusal(error) && TOO_MANY_REQUESTS.includes(error.code)

/** The user pool refuses too many requests, or too many wrong passwords in a row. */
export const isTooManyAttempts = (error: unknown) =>
  isTooManyRequests(error) || (isUserPoolRefusal(error) && ATTEMPTS_EXCEEDED.test(error.message))

/** The user pool refuses a new password that breaks its policy. */
export const isPasswordRefused = (error: unknown) =>
  isUserPoolRefusal(error) && error.code === 'InvalidPasswordException'

/** The member turned their authenticator app on: the user pool asks for its code before signing them in. */
export const isCodeRequired = (error: unknown) => isUserPoolRefusal(error) && error.code === 'CodeRequired'

/** The sign-in waited too long for the code, or its session was used up: the member gives their password again. */
export const isSignInExpired = (error: unknown) =>
  isUserPoolRefusal(error) && error.code === 'NotAuthorizedException'

/** The person's sign-up awaits its validation: their user stays disabled until their account opens. */
export const isAccountNotOpen = (error: unknown) =>
  isUserPoolRefusal(error) && error.code === 'NotAuthorizedException' && error.message === 'User is disabled.'
