import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { PASSWORD_MINIMUM_LENGTH } from '@/shared/auth/password-rule'
import { isPasswordRefused, isTooManyRequests, isUserPoolRefusal } from '@/shared/auth/user-pool-refusal'
import { FormField } from '@/shared/forms/form-field'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import { PasswordInput } from '@/shared/ui/password-input'
import { codeRequestRefusal } from '../refusals'
import { type NewPasswordValues, newPasswordSchema } from '../schema'
import { Refusal } from './refusal'

const WRONG_CODE = ['CodeMismatchException', 'ExpiredCodeException']

const isWrongCode = (error: unknown) => isUserPoolRefusal(error) && WRONG_CODE.includes(error.code)

type Refused = { message: string; offersAnotherCode: boolean }

type Props = {
  /** Sets the new password with the code the member received. The form shows the user pool's refusals. */
  onSubmit: (values: NewPasswordValues) => Promise<unknown>
  /** Asks the user pool for another code, when the one entered is wrong or expired. */
  onAnotherCode: () => Promise<unknown>
}

export function NewPasswordForm({ onSubmit, onAnotherCode }: Props) {
  const { t } = useTranslation()
  const form = useForm<NewPasswordValues>({
    resolver: zodResolver(newPasswordSchema),
    defaultValues: { code: '', password: '', passwordConfirmation: '' },
  })
  const [refusal, setRefusal] = useState<Refused | null>(null)

  const refusalOf = (error: unknown): Refused => {
    if (isWrongCode(error)) {
      return { message: t('passwordReset.wrongCode'), offersAnotherCode: true }
    }
    const message = isTooManyRequests(error)
      ? t('passwordReset.tooManyRequests')
      : t('passwordReset.resetFailed')
    return { message, offersAnotherCode: false }
  }

  const submit = form.handleSubmit(async (values) => {
    setRefusal(null)
    try {
      await onSubmit(values)
    } catch (error) {
      if (isPasswordRefused(error)) {
        form.setError('password', { message: t('passwordRule', { min: PASSWORD_MINIMUM_LENGTH }) })
        return
      }
      setRefusal(refusalOf(error))
    }
  })

  const askForAnotherCode = async () => {
    try {
      await onAnotherCode()
    } catch (error) {
      setRefusal({ message: t(codeRequestRefusal(error)), offersAnotherCode: true })
      return
    }
    setRefusal(null)
    form.resetField('code')
  }

  return (
    <form onSubmit={submit} noValidate className="grid gap-4">
      <FormField form={form} name="code" label={t('passwordReset.code')}>
        <Input inputMode="numeric" autoComplete="one-time-code" autoFocus {...form.register('code')} />
      </FormField>
      <FormField form={form} name="password" label={t('passwordReset.newPassword')}>
        <PasswordInput
          label={t('passwordReset.newPassword')}
          autoComplete="new-password"
          {...form.register('password')}
        />
      </FormField>
      <FormField form={form} name="passwordConfirmation" label={t('passwordReset.passwordConfirmation')}>
        <PasswordInput
          label={t('passwordReset.passwordConfirmation')}
          autoComplete="new-password"
          {...form.register('passwordConfirmation')}
        />
      </FormField>
      <Button type="submit" className="w-full" disabled={form.formState.isSubmitting}>
        {form.formState.isSubmitting ? t('passwordReset.resetting') : t('passwordReset.reset')}
      </Button>
      {refusal && <Refusal>{refusal.message}</Refusal>}
      {refusal?.offersAnotherCode && (
        <Button type="button" variant="outline" className="w-full" onClick={askForAnotherCode}>
          {t('passwordReset.anotherCode')}
        </Button>
      )}
    </form>
  )
}
