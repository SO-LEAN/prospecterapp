import { useTranslation } from 'react-i18next'
import type { Account } from '@/features/account/mutations'
import { useRequireTwoFactor } from '@/features/account/mutations'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'

type Props = { account: Account }

/**
 * Whether my account requires every member to sign in with a second factor. Its administrators require it, or no
 * longer.
 */
export function TwoFactorRequirementSection({ account }: Props) {
  const { t } = useTranslation()
  const { requireTwoFactor } = account._links
  const require = useRequireTwoFactor()
  const required = account.twoFactorRequired

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('settings.team.twoFactor.title')}</CardTitle>
        <CardDescription>{t('settings.team.twoFactor.description')}</CardDescription>
        {requireTwoFactor && (
          <CardAction>
            <Button
              variant="outline"
              size="sm"
              disabled={require.isPending}
              onClick={() => require.mutate({ link: requireTwoFactor, body: { required: !required } })}
            >
              {required ? t('settings.team.twoFactor.lift') : t('settings.team.twoFactor.require')}
            </Button>
          </CardAction>
        )}
      </CardHeader>
      <CardContent className="text-sm">
        <p>{required ? t('settings.team.twoFactor.required') : t('settings.team.twoFactor.notRequired')}</p>
      </CardContent>
    </Card>
  )
}
