import { useTranslation } from 'react-i18next'
import { Badge } from '@/shared/ui/badge'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { ContactAvatar } from '@/shared/ui/contact-avatar'
import type { Team, Teammate } from '../queries'

type Props = { team: Team }

/** A member's name as their profile gives it, or nothing while they have not completed it. */
const nameOf = (member: Teammate) => [member.name.firstName, member.name.lastName].filter(Boolean).join(' ')

/**
 * The members of my account in « Réglages », in the order they joined: their name, their e-mail and their roles, as I
 * may read them.
 */
export function TeamSection({ team }: Props) {
  const { t } = useTranslation()

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('settings.team.title')}</CardTitle>
        <CardDescription>{t('settings.team.description')}</CardDescription>
      </CardHeader>
      <CardContent className="text-sm">
        <ul aria-label={t('settings.team.list')} className="divide-y rounded-lg border">
          {team.members.map((member, index) => (
            <TeammateRow key={member.email ?? index} member={member} />
          ))}
        </ul>
      </CardContent>
    </Card>
  )
}

function TeammateRow({ member }: { member: Teammate }) {
  const { t } = useTranslation()
  const name = nameOf(member) || t('settings.team.profileToComplete')

  return (
    <li className="flex items-center gap-3 px-3 py-2">
      <ContactAvatar id={member.email ?? name} name={name} pictureUrl={member.picture?.smallUrl} size="sm" />
      <div className="min-w-0 flex-1">
        <p className="truncate font-medium">{name}</p>
        {member.email && <p className="truncate text-muted-foreground">{member.email}</p>}
      </div>
      <div className="flex flex-wrap justify-end gap-1">
        {member.roles.map((role) => (
          <Badge key={role} variant="secondary" data-testid="role">
            {t(`settings.team.roles.${role}`)}
          </Badge>
        ))}
      </div>
    </li>
  )
}
