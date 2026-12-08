import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Refusal } from '@/features/sign-in/components/refusal'
import { applyViolations, isProblem } from '@/shared/api/problem'
import { FormField } from '@/shared/forms/form-field'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import { PasswordInput } from '@/shared/ui/password-input'
import { useSignUp } from '../mutations'
import { type SignUpValues, signUpFields, signUpSchema } from '../schema'

type Props = {
  /** Called with the sign-up's id and the email that the code went to. */
  onSignedUp: (id: string, email: string) => void
}

/** The organization's name, the email the person signs in with, and their password typed twice. */
export function SignUpForm({ onSignedUp }: Props) {
  const { t } = useTranslation()
  const signUp = useSignUp()
  const [refusals, setRefusals] = useState<string[]>([])
  const form = useForm<SignUpValues>({
    resolver: zodResolver(signUpSchema),
    defaultValues: { corporateName: '', email: '', password: '', passwordConfirmation: '' },
  })

  const submit = form.handleSubmit(async ({ corporateName, email, password }) => {
    setRefusals([])
    try {
      const { id } = await signUp.mutateAsync({ body: { corporateName, form: null, email, password } })
      onSignedUp(id, email)
    } catch (error) {
      setRefusals(
        isProblem(error)
          ? applyViolations(error, form.setError, signUpFields, t('signUp.failed'))
          : [t('signUp.failed')],
      )
    }
  })

  return (
    <form onSubmit={submit} noValidate className="grid gap-4">
      <FormField form={form} name="corporateName" label={t('signUp.corporateName')}>
        <Input autoComplete="organization" autoFocus {...form.register('corporateName')} />
      </FormField>
      <FormField form={form} name="email" label={t('signUp.email')}>
        <Input type="email" autoComplete="username" {...form.register('email')} />
      </FormField>
      <FormField form={form} name="password" label={t('signUp.password')}>
        <PasswordInput
          label={t('signUp.password')}
          autoComplete="new-password"
          {...form.register('password')}
        />
      </FormField>
      <FormField form={form} name="passwordConfirmation" label={t('signUp.passwordConfirmation')}>
        <PasswordInput
          label={t('signUp.passwordConfirmation')}
          autoComplete="new-password"
          {...form.register('passwordConfirmation')}
        />
      </FormField>
      <Button type="submit" className="w-full" disabled={form.formState.isSubmitting}>
        {form.formState.isSubmitting ? t('signUp.submitting') : t('signUp.submit')}
      </Button>
      {refusals.map((refusal) => (
        <Refusal key={refusal}>{refusal}</Refusal>
      ))}
    </form>
  )
}
