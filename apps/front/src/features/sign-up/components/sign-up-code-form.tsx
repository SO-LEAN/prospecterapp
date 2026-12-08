import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Refusal } from '@/features/sign-in/components/refusal'
import { applyViolations, isProblem } from '@/shared/api/problem'
import { FormField } from '@/shared/forms/form-field'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import { useConfirmSignUp } from '../mutations'
import { type SignUpCodeValues, signUpCodeSchema } from '../schema'

type Props = {
  id: string
  email: string
  onConfirmed: () => void
}

/** Asks for the code Cognito emailed. A wrong or expired one is told on its field, which keeps it. */
export function SignUpCodeForm({ id, email, onConfirmed }: Props) {
  const { t } = useTranslation()
  const confirm = useConfirmSignUp()
  const [refusals, setRefusals] = useState<string[]>([])
  const form = useForm<SignUpCodeValues>({
    resolver: zodResolver(signUpCodeSchema),
    defaultValues: { code: '' },
  })

  const submit = form.handleSubmit(async ({ code }) => {
    setRefusals([])
    try {
      await confirm.mutateAsync({ params: { path: { id } }, body: { code } })
      onConfirmed()
    } catch (error) {
      setRefusals(
        isProblem(error)
          ? applyViolations(error, form.setError, ['code'], t('signUp.failed'))
          : [t('signUp.failed')],
      )
    }
  })

  return (
    <form onSubmit={submit} noValidate className="grid gap-4">
      <Alert role="status">
        <AlertDescription>{t('signUp.codeSent', { email })}</AlertDescription>
      </Alert>
      <FormField form={form} name="code" label={t('signUp.code')}>
        <Input inputMode="numeric" autoComplete="one-time-code" autoFocus {...form.register('code')} />
      </FormField>
      <Button type="submit" className="w-full" disabled={form.formState.isSubmitting}>
        {form.formState.isSubmitting ? t('signUp.confirming') : t('signUp.confirm')}
      </Button>
      {refusals.map((refusal) => (
        <Refusal key={refusal}>{refusal}</Refusal>
      ))}
    </form>
  )
}
