import { i18n } from '@/shared/i18n'

/** Both names may be empty. */
export type ShownMember = {
  name: { firstName?: string | null; lastName?: string | null }
  email?: string | null
}

/** "Ada Lovelace", or else the profile's email, or else "Membre sans nom". */
export function memberName({ name, email }: ShownMember): string {
  return [name.firstName, name.lastName].filter(Boolean).join(' ') || email || i18n.t('members.unnamed')
}

export function memberFirstName(member: ShownMember): string {
  return member.name.firstName || memberName(member)
}
