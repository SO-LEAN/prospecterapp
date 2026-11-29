import { z } from 'zod'
import { i18n } from '@/shared/i18n'

/** The user pool's password policy: 8 characters, nothing else (`apps/api/src/SignIn/UserPool.php`, `cognito.tf`). */
export const PASSWORD_MINIMUM_LENGTH = 8

/** Accepts a new password that meets the user pool's policy, and recalls the rule otherwise. */
export const newPassword = () =>
  z.string().min(PASSWORD_MINIMUM_LENGTH, {
    error: () => i18n.t('passwordRule', { min: PASSWORD_MINIMUM_LENGTH }),
  })
