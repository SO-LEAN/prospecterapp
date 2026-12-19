import { z } from 'zod'
import { i18n } from '@/shared/i18n'

export const memberLookupSchema = z.object({
  loginEmail: z.email({ error: () => i18n.t('validation.email') }),
})

export type MemberLookupValues = z.infer<typeof memberLookupSchema>
