import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { isProblem, messageOf } from '@/shared/api/problem'
import { isTooManyAttempts, isUserPoolRefusal } from '@/shared/auth/user-pool-refusal'
import { FormField } from '@/shared/forms/form-field'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import { type SignInCodeValues, signInCodeSchema } from '../schema'
import { Refusal } from './refusal'

const isWrongCode = (error: unknown) => isUserPoolRefusal(error) && error.code === 'CodeMismatchException'

type Props = {
  /** Ends the sign-in with the authenticator app's code. */
  onSubmit: (values: SignInCodeValues) => Promise<unknown>
}

/** Asks a member who turned their authenticator app on for its code, once their password is checked. */
export function SignInCodeForm({ onSubmit }: Props) {
  const { t } = useTranslation()
  const [refusal, setRefusal] = useState<string | null>(null)
  const form = useForm<SignInCodeValues>({
    resolver: zodResolver(signInCodeSchema),
    defaultValues: { code: '' },
  })

  const submit = form.handleSubmit(async (values) => {
    try {
      await onSubmit(values)
    } catch (error) {
      if (isProblem(error)) {
        setRefusal(messageOf(error))
        return
      }
      if (!isWrongCode(error)) {
        setRefusal(isTooManyAttempts(error) ? t('signIn.tooManyAttempts') : t('signIn.failed'))
        return
      }
      setRefusal(t('signIn.wrongCode'))
      form.resetField('code')
      form.setFocus('code')
    }
  })

  return (
    <form onSubmit={submit} noValidate className="grid gap-4">
      <FormField form={form} name="code" label={t('signIn.code')} hint={t('signIn.codeHint')}>
        <Input inputMode="numeric" autoComplete="one-time-code" autoFocus {...form.register('code')} />
      </FormField>
      <Button type="submit" className="w-full" disabled={form.formState.isSubmitting}>
        {form.formState.isSubmitting ? t('signIn.confirmingCode') : t('signIn.confirmCode')}
      </Button>
      {refusal && <Refusal>{refusal}</Refusal>}
    </form>
  )
}
