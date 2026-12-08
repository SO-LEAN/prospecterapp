import { createFileRoute, Link, useNavigate } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { CardPage } from '@/app/layout/card-page'
import { SignInCodeForm } from '@/features/sign-in/components/sign-in-code-form'
import { SignInForm } from '@/features/sign-in/components/sign-in-form'
import { useSignIn, useSignInWithCode } from '@/features/sign-in/mutations'
import type { SignInCodeValues, SignInValues } from '@/features/sign-in/schema'
import { safeReturnTo } from '@/shared/auth/sign-in-page'
import { isCodeRequired, isSignInExpired } from '@/shared/auth/user-pool-refusal'
import { Button } from '@/shared/ui/button'

/**
 * The SPA's sign-in screen (ADR 0037, 0052). An anonymous visitor lands here with the page they requested.
 * A member who turned their authenticator app on is then asked for its code. Once signed in, they go back to that page.
 */
export const Route = createFileRoute('/auth/sign-in')({
  validateSearch: (search: Record<string, unknown>) => ({ returnTo: safeReturnTo(search.returnTo) }),
  component: SignInPage,
})

/** The password first, then the authenticator app's code when the member turned it on. An expired sign-in starts again. */
type Step = 'password' | 'code' | 'expired'

function SignInPage() {
  const { t } = useTranslation()
  const signIn = useSignIn()
  const signInWithCode = useSignInWithCode()
  const [step, setStep] = useState<Step>('password')
  const { returnTo } = Route.useSearch()
  const navigate = useNavigate()

  const goOn = () => navigate({ href: returnTo, replace: true })

  const signInThenGoOn = async (values: SignInValues) => {
    try {
      await signIn.mutateAsync(values)
    } catch (error) {
      if (!isCodeRequired(error)) {
        throw error
      }
      setStep('code')
      return
    }
    await goOn()
  }

  const signInWithCodeThenGoOn = async (values: SignInCodeValues) => {
    try {
      await signInWithCode.mutateAsync(values)
    } catch (error) {
      if (!isSignInExpired(error)) {
        throw error
      }
      setStep('expired')
      return
    }
    await goOn()
  }

  return (
    <CardPage title={t('signIn.title')} description={t('signIn.subtitle')}>
      {step === 'code' ? (
        <SignInCodeForm onSubmit={signInWithCodeThenGoOn} />
      ) : (
        <SignInForm
          onSubmit={signInThenGoOn}
          refused={step === 'expired' ? t('signIn.expired') : undefined}
        />
      )}
      <Button asChild variant="link" className="mt-2 w-full">
        <Link to="/auth/forgotten-password" search={{ returnTo }}>
          {t('signIn.forgottenPassword')}
        </Link>
      </Button>
      <Button asChild variant="link" className="w-full">
        <Link to="/auth/sign-up">{t('signIn.signUp')}</Link>
      </Button>
    </CardPage>
  )
}
