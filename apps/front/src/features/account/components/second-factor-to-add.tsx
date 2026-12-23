import { type ReactNode, Suspense } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { AuthenticatorAppSection } from './authenticator-app-section'

type Props = { children: ReactNode }

export function SecondFactorToAdd({ children }: Props) {
  const { t } = useTranslation()

  return (
    <main className="mx-auto grid min-h-dvh w-full max-w-xl content-center gap-6 p-6">
      <Alert>
        <AlertDescription>{t('account.authenticatorApp.requiredByTheAccount')}</AlertDescription>
      </Alert>
      <Suspense>
        <AuthenticatorAppSection />
      </Suspense>
      <div className="flex justify-center">{children}</div>
    </main>
  )
}
