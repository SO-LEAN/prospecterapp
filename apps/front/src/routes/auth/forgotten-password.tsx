import { createFileRoute, Link, useNavigate } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { CardPage } from '@/app/layout/card-page'
import { CodeRequestForm } from '@/features/sign-in/components/code-request-form'
import { NewPasswordForm } from '@/features/sign-in/components/new-password-form'
import { SignInCodeForm } from '@/features/sign-in/components/sign-in-code-form'
import { useRequestPasswordReset, useResetPassword, useSignInWithCode } from '@/features/sign-in/mutations'
import type { CodeRequestValues, NewPasswordValues, SignInCodeValues } from '@/features/sign-in/schema'
import { safeReturnTo } from '@/shared/auth/sign-in-page'
import { isCodeRequired, isSignInExpired } from '@/shared/auth/user-pool-refusal'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'

/**
 * Where a member who forgot their password gets a code by email, then chooses a new password and is signed in with
 * it. Once signed in, they go to the page they asked for before signing in.
 */
export const Route = createFileRoute('/auth/forgotten-password')({
  validateSearch: (search: Record<string, unknown>) => ({ returnTo: safeReturnTo(search.returnTo) }),
  component: ForgottenPasswordPage,
})

function ForgottenPasswordPage() {
  const { t } = useTranslation()
  const requestPasswordReset = useRequestPasswordReset()
  const [sentTo, setSentTo] = useState<string | null>(null)
  const { returnTo } = Route.useSearch()

  const requestACode = async (values: CodeRequestValues) => {
    await requestPasswordReset.mutateAsync(values)
    setSentTo(values.email)
  }

  return (
    <CardPage title={t('passwordReset.title')} description={t('passwordReset.subtitle')}>
      {sentTo === null ? (
        <CodeRequestForm onSubmit={requestACode} />
      ) : (
        <CodeSent email={sentTo} onAnotherCode={() => requestACode({ email: sentTo })} />
      )}
      <Button asChild variant="link" className="mt-2 w-full">
        <Link to="/auth/sign-in" search={{ returnTo }}>
          {t('passwordReset.backToSignIn')}
        </Link>
      </Button>
    </CardPage>
  )
}

/** Shows where the code went, and the form to choose the new password with it. */
function CodeSent({ email, onAnotherCode }: { email: string; onAnotherCode: () => Promise<unknown> }) {
  const { t } = useTranslation()
  const resetPassword = useResetPassword(email)
  const signInWithCode = useSignInWithCode()
  const [codeAsked, setCodeAsked] = useState(false)
  const { returnTo } = Route.useSearch()
  const navigate = useNavigate()

  const goOn = () => navigate({ href: returnTo, replace: true })

  const resetThenGoOn = async (values: NewPasswordValues) => {
    try {
      await resetPassword.mutateAsync(values)
    } catch (error) {
      if (!isCodeRequired(error)) {
        throw error
      }
      setCodeAsked(true)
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
      await navigate({ to: '/auth/sign-in', search: { returnTo }, replace: true })
      return
    }
    await goOn()
  }

  if (codeAsked) {
    return <SignInCodeForm onSubmit={signInWithCodeThenGoOn} />
  }

  return (
    <div className="grid gap-4">
      <Alert role="status">
        <AlertDescription>{t('passwordReset.sent', { email })}</AlertDescription>
      </Alert>
      <NewPasswordForm onSubmit={resetThenGoOn} onAnotherCode={onAnotherCode} />
    </div>
  )
}
