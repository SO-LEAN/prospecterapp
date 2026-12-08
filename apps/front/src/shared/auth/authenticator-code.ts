import { z } from 'zod'
import { i18n } from '@/shared/i18n'

/** An authenticator app's code: six digits (RFC 6238). */
const SIX_DIGITS = /^\d{6}$/

/** The code a member reads in their authenticator app, checked before the user pool is called. */
export const authenticatorCode = () =>
  z
    .string()
    .trim()
    .regex(SIX_DIGITS, { error: () => i18n.t('validation.sixDigits') })
