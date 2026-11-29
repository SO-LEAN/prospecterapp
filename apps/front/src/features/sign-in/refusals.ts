import { isUserPoolRefusal } from '@/shared/auth/user-pool-refusal'

const TOO_MANY_REQUESTS = ['TooManyRequestsException', 'LimitExceededException']

/** The user pool refuses because the member tried too often: they wait before trying again. */
export const isTooManyRequests = (error: unknown) =>
  isUserPoolRefusal(error) && TOO_MANY_REQUESTS.includes(error.code)

/** The user pool refuses a new password that breaks its policy. */
export const isPasswordRefused = (error: unknown) =>
  isUserPoolRefusal(error) && error.code === 'InvalidPasswordException'

/** Gives the text key that says why a code could not be sent. */
export const codeRequestRefusal = (error: unknown) =>
  isTooManyRequests(error) ? 'passwordReset.tooManyRequests' : 'passwordReset.requestFailed'
