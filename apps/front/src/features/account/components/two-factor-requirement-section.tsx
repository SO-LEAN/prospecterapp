import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { type Account, useRequireTwoFactor, useStopRequiringTwoFactor } from '../mutations'

type Props = { account: Account }

/**
 * Whether my account requires every member to sign in with a second factor. Its administrators require it, or stop
 * requiring it.
 */
export function TwoFactorRequirementSection({ account }: Props) {
  const { t } = useTranslation()
  const required = account.twoFactorRequired

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('settings.team.twoFactor.title')}</CardTitle>
        <CardDescription>{t('settings.team.twoFactor.description')}</CardDescription>
        <CardAction>
          {required ? (
            <StopRequiringButton link={account._links.stopRequiringTwoFactor} />
          ) : (
            <RequireButton link={account._links.requireTwoFactor} />
          )}
        </CardAction>
      </CardHeader>
      <CardContent className="text-sm">
        <p>{required ? t('settings.team.twoFactor.required') : t('settings.team.twoFactor.notRequired')}</p>
      </CardContent>
    </Card>
  )
}

function RequireButton({ link }: { link: Link | undefined }) {
  const { t } = useTranslation()
  const require = useRequireTwoFactor()

  return (
    link && (
      <Button
        variant="outline"
        size="sm"
        disabled={require.isPending}
        onClick={() => require.mutate({ link })}
      >
        {t('settings.team.twoFactor.require')}
      </Button>
    )
  )
}

function StopRequiringButton({ link }: { link: Link | undefined }) {
  const { t } = useTranslation()
  const stop = useStopRequiringTwoFactor()

  return (
    link && (
      <Button variant="outline" size="sm" disabled={stop.isPending} onClick={() => stop.mutate({ link })}>
        {t('settings.team.twoFactor.lift')}
      </Button>
    )
  )
}
