import { isTooManyRequests } from '@/shared/auth/user-pool-refusal'

export const codeRequestRefusal = (error: unknown) =>
  isTooManyRequests(error) ? 'passwordReset.tooManyRequests' : 'passwordReset.requestFailed'
