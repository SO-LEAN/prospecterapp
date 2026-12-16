import { z } from 'zod'
import { i18n } from '@/shared/i18n'

export const TEAM_ROLES = ['prospector', 'personalData', 'administrator'] as const

export const invitationSchema = z.object({
  email: z.email({ error: () => i18n.t('validation.email') }),
  roles: z.array(z.enum(TEAM_ROLES)).min(1, { error: () => i18n.t('refusals.memberWithoutRole') }),
})

export type InvitationValues = z.infer<typeof invitationSchema>
