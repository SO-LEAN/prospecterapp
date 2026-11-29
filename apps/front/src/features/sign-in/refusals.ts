import { isTooManyRequests } from '@/shared/auth/user-pool-refusal'

/** Gives the text key that says why a code could not be sent. */
export const codeRequestRefusal = (error: unknown) =>
  isTooManyRequests(error) ? 'passwordReset.tooManyRequests' : 'passwordReset.requestFailed'
