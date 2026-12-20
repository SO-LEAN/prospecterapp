import { KeyRound, Pencil, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { ContactAvatar } from '@/shared/ui/contact-avatar'
import type { Team, Teammate } from '../queries'
import { InvitationDialog } from './invitation-dialog'
import { RemovalConfirmation } from './removal-confirmation'
import { RolesDialog } from './roles-dialog'
import { SecondFactorResetConfirmation } from './second-factor-reset-confirmation'

type Props = { team: Team }

/** A member's name as their profile gives it, or nothing while they have not completed it. */
const nameOf = (member: Teammate) => [member.name.firstName, member.name.lastName].filter(Boolean).join(' ')

/**
 * The members of my account in « Réglages », in the order they joined: their name, their e-mail and their roles, as I
 * may read them.
 */
export function TeamSection({ team }: Props) {
  const { t } = useTranslation()
  const [inviting, setInviting] = useState(false)
  const { registerMember } = team._links

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('settings.team.title')}</CardTitle>
        <CardDescription>{t('settings.team.description')}</CardDescription>
        {registerMember && (
          <CardAction>
            <Button variant="outline" size="sm" onClick={() => setInviting(true)}>
              {t('settings.team.invite')}
            </Button>
            <InvitationDialog link={registerMember} open={inviting} onClose={() => setInviting(false)} />
          </CardAction>
        )}
      </CardHeader>
      <CardContent className="text-sm">
        <ul aria-label={t('settings.team.list')} className="divide-y rounded-lg border">
          {team.members.map((member) => (
            <TeammateRow key={member.id} member={member} />
          ))}
        </ul>
      </CardContent>
    </Card>
  )
}

function TeammateRow({ member }: { member: Teammate }) {
  const { t } = useTranslation()
  const [changingRoles, setChangingRoles] = useState(false)
  const [removing, setRemoving] = useState(false)
  const [resetting, setResetting] = useState(false)
  const name = nameOf(member) || t('settings.team.profileToComplete')
  const { changeRoles, remove, resetSecondFactor } = member._links

  return (
    <li className="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2">
      <ContactAvatar id={member.email ?? name} name={name} pictureUrl={member.picture?.smallUrl} size="sm" />
      <div className="min-w-0 flex-1 basis-40">
        <p className="truncate font-medium">{name}</p>
        {member.email && <p className="truncate text-muted-foreground">{member.email}</p>}
      </div>
      <div className="ml-auto flex items-center gap-2">
        <div className="flex flex-wrap justify-end gap-1">
          {member.roles.map((role) => (
            <Badge key={role} variant="secondary" data-testid="role">
              {t(`settings.team.roles.${role}`)}
            </Badge>
          ))}
        </div>
        {changeRoles && (
          <Button
            variant="ghost"
            size="icon-sm"
            aria-label={t('settings.team.changeRolesOf', { name })}
            title={t('settings.team.changeRolesOf', { name })}
            onClick={() => setChangingRoles(true)}
          >
            <Pencil aria-hidden />
          </Button>
        )}
        {resetSecondFactor && (
          <Button
            variant="ghost"
            size="icon-sm"
            aria-label={t('settings.team.resetSecondFactorOf', { name })}
            title={t('settings.team.resetSecondFactorOf', { name })}
            onClick={() => setResetting(true)}
          >
            <KeyRound aria-hidden />
          </Button>
        )}
        {remove && (
          <Button
            variant="ghost"
            size="icon-sm"
            aria-label={t('settings.team.removeMember', { name })}
            title={t('settings.team.removeMember', { name })}
            onClick={() => setRemoving(true)}
          >
            <Trash2 aria-hidden />
          </Button>
        )}
      </div>
      {changeRoles && (
        <RolesDialog
          link={changeRoles}
          name={name}
          roles={member.roles}
          open={changingRoles}
          onClose={() => setChangingRoles(false)}
        />
      )}
      {resetSecondFactor && (
        <SecondFactorResetConfirmation
          link={resetSecondFactor}
          name={name}
          open={resetting}
          onClose={() => setResetting(false)}
        />
      )}
      {remove && (
        <RemovalConfirmation
          member={member.id}
          link={remove}
          name={name}
          open={removing}
          onClose={() => setRemoving(false)}
        />
      )}
    </li>
  )
}
