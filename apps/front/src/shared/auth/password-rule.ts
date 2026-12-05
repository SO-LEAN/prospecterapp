import { z } from 'zod'
import { i18n } from '@/shared/i18n'

/** The user pool's password policy: 8 characters, nothing else (`apps/api/src/SignIn/UserPool.php`, `cognito.tf`). */
export const PASSWORD_MINIMUM_LENGTH = 8

/** Accepts a new password that meets the user pool's policy, and recalls the rule otherwise. */
export const newPassword = () =>
  z.string().min(PASSWORD_MINIMUM_LENGTH, {
    error: () => i18n.t('passwordRule', { min: PASSWORD_MINIMUM_LENGTH }),
  })

type ChosenPassword = { password: string; passwordConfirmation: string }

const typedTwiceAlike = ({ password, passwordConfirmation }: ChosenPassword) =>
  password === passwordConfirmation

/** Refuses a new password whose confirmation differs, on the confirmation's field, so a typo cannot lock a member out. */
export const confirmedTwice = <Values extends ChosenPassword>(schema: z.ZodType<Values, Values>) =>
  schema.refine(typedTwiceAlike, {
    path: ['passwordConfirmation'],
    error: () => i18n.t('passwordConfirmationDiffers'),
  })
