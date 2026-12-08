import { z } from 'zod'
import { confirmedTwice, newPassword } from '@/shared/auth/password-rule'
import { i18n } from '@/shared/i18n'

export const signInSchema = z.object({
  email: z.email({ error: () => i18n.t('validation.email') }),
  password: z.string().min(1, { error: () => i18n.t('validation.required') }),
})

export type SignInValues = z.infer<typeof signInSchema>

/** An authenticator app's code: six digits (RFC 6238). */
const SIX_DIGITS = /^\d{6}$/

export const signInCodeSchema = z.object({
  code: z
    .string()
    .trim()
    .regex(SIX_DIGITS, { error: () => i18n.t('validation.sixDigits') }),
})

export type SignInCodeValues = z.infer<typeof signInCodeSchema>

export const codeRequestSchema = z.object({
  email: z.email({ error: () => i18n.t('validation.email') }),
})

export type CodeRequestValues = z.infer<typeof codeRequestSchema>

export const newPasswordSchema = confirmedTwice(
  z.object({
    code: z
      .string()
      .trim()
      .min(1, { error: () => i18n.t('validation.required') }),
    password: newPassword(),
    passwordConfirmation: z.string(),
  }),
)

export type NewPasswordValues = z.infer<typeof newPasswordSchema>
