import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { useImpersonation } from '@/shared/auth/impersonation'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { Confirmation } from '@/shared/ui/confirmation'
import { type Account, useRequireTwoFactor, useStopRequiringTwoFactor } from '../mutations'
import { authenticatorAppQuery } from '../queries'

type Props = { account: Account }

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

/** The members without a second factor are stopped until they turn it on, so the requirement asks to confirm. */
function RequireButton({ link }: { link: Link | undefined }) {
  const { t } = useTranslation()
  const require = useRequireTwoFactor()
  const [confirming, setConfirming] = useState(false)

  return (
    link && (
      <>
        <Button variant="outline" size="sm" disabled={require.isPending} onClick={() => setConfirming(true)}>
          {t('settings.team.twoFactor.require')}
        </Button>
        <Confirmation
          open={confirming}
          onOpenChange={setConfirming}
          title={t('settings.team.twoFactor.requirement.title')}
          description={t('settings.team.twoFactor.requirement.description')}
          keep={t('settings.team.twoFactor.requirement.keep')}
          confirm={t('settings.team.twoFactor.requirement.confirm')}
          onConfirm={() => require.mutate({ link })}
        >
          <MyOwnSecondFactorToTurnOn />
        </Confirmation>
      </>
    )
  )
}

/** A super administrator acting as a member is not stopped, so the section tells them nothing. */
function MyOwnSecondFactorToTurnOn() {
  const { t } = useTranslation()
  const impersonating = useImpersonation((state) => state.member !== null)
  const { data: isOn } = useQuery({ ...authenticatorAppQuery(), enabled: !impersonating })

  return isOn === false && <p className="text-sm">{t('settings.team.twoFactor.requirement.mine')}</p>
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
