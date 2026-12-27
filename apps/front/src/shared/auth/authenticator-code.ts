import { z } from 'zod'
import { i18n } from '@/shared/i18n'

/** RFC 6238. */
const SIX_DIGITS = /^\d{6}$/

export const authenticatorCode = () =>
  z
    .string()
    .trim()
    .regex(SIX_DIGITS, { error: () => i18n.t('validation.sixDigits') })
