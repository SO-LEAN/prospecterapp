/** A Cognito refusal. Its code gives the reason (`NotAuthorizedException`, `CodeMismatchException`, and so on). */
export type UserPoolRefusal = { code: string; message: string }

export const isUserPoolRefusal = (error: unknown): error is UserPoolRefusal =>
  typeof error === 'object' && error !== null && 'code' in error && typeof error.code === 'string'
