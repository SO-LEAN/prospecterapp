import { z } from 'zod'
import { i18n } from '@/shared/i18n'

export const TEAM_ROLES = ['prospector', 'personalData', 'administrator'] as const

export type TeamRole = (typeof TEAM_ROLES)[number]

/** At least one role, as the API asks. */
const workingRoles = z.array(z.enum(TEAM_ROLES)).min(1, { error: () => i18n.t('refusals.memberWithoutRole') })

export const invitationSchema = z.object({
  email: z.email({ error: () => i18n.t('validation.email') }),
  roles: workingRoles,
})

export const rolesSchema = z.object({ roles: workingRoles })

export type RolesValues = z.infer<typeof rolesSchema>

export type InvitationValues = z.infer<typeof invitationSchema>
