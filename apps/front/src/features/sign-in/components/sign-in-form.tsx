import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { isProblem, messageOf } from '@/shared/api/problem'
import { isAccountNotOpen, isTooManyAttempts, isUserPoolRefusal } from '@/shared/auth/user-pool-refusal'
import { FormField } from '@/shared/forms/form-field'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import { type SignInValues, signInSchema } from '../schema'
import { Refusal } from './refusal'

const WRONG_CREDENTIALS = ['NotAuthorizedException', 'UserNotFoundException']

type Props = {
  /** Signs in. The form shows the user pool's refusals here (wrong credentials, too many attempts). */
  onSubmit: (values: SignInValues) => Promise<unknown>
  /** Why the member signs in again, shown until they try (an expired sign-in). */
  refused?: string
}

export function SignInForm({ onSubmit, refused }: Props) {
  const { t } = useTranslation()
  const [refusal, setRefusal] = useState<string | null>(refused ?? null)
  const form = useForm<SignInValues>({
    resolver: zodResolver(signInSchema),
    defaultValues: { email: '', password: '' },
  })

  const refusalOf = (error: unknown) => {
    if (isProblem(error)) {
      return messageOf(error)
    }
    if (!isUserPoolRefusal(error)) {
      return t('signIn.failed')
    }
    if (isTooManyAttempts(error)) {
      return t('signIn.tooManyAttempts')
    }
    if (isAccountNotOpen(error)) {
      return t('signIn.accountNotOpen')
    }
    return WRONG_CREDENTIALS.includes(error.code) ? t('signIn.wrongCredentials') : t('signIn.failed')
  }

  const submit = form.handleSubmit(async (values) => {
    setRefusal(null)
    try {
      await onSubmit(values)
    } catch (error) {
      setRefusal(refusalOf(error))
    }
  })

  return (
    <form onSubmit={submit} noValidate className="grid gap-4">
      <FormField form={form} name="email" label={t('signIn.email')}>
        <Input type="email" autoComplete="username" autoFocus {...form.register('email')} />
      </FormField>
      <FormField form={form} name="password" label={t('signIn.password')}>
        <Input type="password" autoComplete="current-password" {...form.register('password')} />
      </FormField>
      <Button type="submit" className="w-full" disabled={form.formState.isSubmitting}>
        {form.formState.isSubmitting ? t('signIn.submitting') : t('signIn.submit')}
      </Button>
      {refusal && <Refusal>{refusal}</Refusal>}
    </form>
  )
}
