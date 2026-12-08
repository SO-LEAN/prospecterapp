import { z } from 'zod'
import { confirmedTwice, newPassword } from '@/shared/auth/password-rule'
import { i18n } from '@/shared/i18n'

const required = () =>
  z
    .string()
    .trim()
    .min(1, { error: () => i18n.t('validation.required') })

export const signUpSchema = confirmedTwice(
  z.object({
    corporateName: required(),
    email: z.email({ error: () => i18n.t('validation.email') }),
    password: newPassword(),
    passwordConfirmation: z.string(),
  }),
)

export type SignUpValues = z.infer<typeof signUpSchema>

/** The fields where the API's violations of a sign-up go. */
export const signUpFields = ['corporateName', 'email', 'password'] as const

export const signUpCodeSchema = z.object({ code: required() })

export type SignUpCodeValues = z.infer<typeof signUpCodeSchema>
