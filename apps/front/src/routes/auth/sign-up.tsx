import { createFileRoute, Link } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { CardPage } from '@/app/layout/card-page'
import { SignUpCodeForm } from '@/features/sign-up/components/sign-up-code-form'
import { SignUpForm } from '@/features/sign-up/components/sign-up-form'
import { Button } from '@/shared/ui/button'

/**
 * Where a person signs their organization up alone, then confirms their email with the code Cognito sent. The sign-up
 * then awaits a super administrator's validation: no account is open yet, and the person cannot sign in.
 */
export const Route = createFileRoute('/auth/sign-up')({
  component: SignUpPage,
})

type Step = { name: 'form' } | { name: 'code'; id: string; email: string } | { name: 'awaitingValidation' }

function SignUpPage() {
  const { t } = useTranslation()
  const [step, setStep] = useState<Step>({ name: 'form' })

  return (
    <CardPage title={t('signUp.title')} description={t('signUp.subtitle')}>
      {step.name === 'form' && (
        <SignUpForm onSignedUp={(id, email) => setStep({ name: 'code', id, email })} />
      )}
      {step.name === 'code' && (
        <SignUpCodeForm
          id={step.id}
          email={step.email}
          onConfirmed={() => setStep({ name: 'awaitingValidation' })}
        />
      )}
      {step.name === 'awaitingValidation' && <AwaitingValidation />}
      <Button asChild variant="link" className="mt-2 w-full">
        <Link to="/auth/sign-in" search={{ returnTo: '/' }}>
          {t('signUp.backToSignIn')}
        </Link>
      </Button>
    </CardPage>
  )
}

function AwaitingValidation() {
  const { t } = useTranslation()

  return (
    <section className="grid gap-2">
      <h2 className="font-semibold">{t('signUp.awaitingValidation')}</h2>
      <p className="text-muted-foreground text-sm">{t('signUp.awaitingValidationHint')}</p>
    </section>
  )
}
