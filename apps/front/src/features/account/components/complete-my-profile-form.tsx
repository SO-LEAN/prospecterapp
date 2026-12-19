import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { applyViolations } from '@/shared/api/problem'
import { FormField } from '@/shared/forms/form-field'
import { useGuardedForm } from '@/shared/forms/guarded-form'
import { text } from '@/shared/forms/text'
import { i18n } from '@/shared/i18n'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Input } from '@/shared/ui/input'
import { type Account, useCompleteMyProfile } from '../mutations'

const required = (max: number) => text(max).min(1, { error: () => i18n.t('validation.required') })

const myProfileSchema = z.object({
  firstName: required(100),
  lastName: required(100),
})

type MyProfileValues = z.infer<typeof myProfileSchema>

const myProfileFields = ['firstName', 'lastName'] as const

type Props = {
  account: Account
  onCompleted: () => void
}

/** The name of a member who signs in for the first time. Their profile already has the email they sign in with. */
export function CompleteMyProfileForm({ account, onCompleted }: Props) {
  const { t } = useTranslation()
  const complete = useCompleteMyProfile()
  const [globalErrors, setGlobalErrors] = useState<string[]>([])
  const form = useGuardedForm<MyProfileValues>({
    resolver: zodResolver(myProfileSchema),
    defaultValues: { firstName: '', lastName: '' },
  })
  const { isSubmitting } = form.formState

  const submit = form.handleSubmit(async (name) => {
    setGlobalErrors([])
    try {
      await complete.mutateAsync({ account, name })
      onCompleted()
    } catch (error) {
      setGlobalErrors(applyViolations(error, form.setError, myProfileFields))
    }
  })

  return (
    <form onSubmit={submit} noValidate className="grid gap-4">
      {globalErrors.length > 0 && (
        <Alert variant="destructive">
          <AlertDescription>{globalErrors.join(' ')}</AlertDescription>
        </Alert>
      )}
      <FormField form={form} name="firstName" label={t('fields.firstName')}>
        <Input autoComplete="given-name" autoFocus {...form.register('firstName')} />
      </FormField>
      <FormField form={form} name="lastName" label={t('fields.lastName')}>
        <Input autoComplete="family-name" {...form.register('lastName')} />
      </FormField>
      <Button type="submit" className="w-full" disabled={isSubmitting}>
        {isSubmitting ? t('completeMyProfile.submitting') : t('completeMyProfile.submit')}
      </Button>
    </form>
  )
}
